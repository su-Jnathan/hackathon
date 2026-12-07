<?php
/**
 * includes/demandes.php — demandes « mot de passe oublié ».
 *
 * Parcours : demande (mot-de-passe-oublie.php) → décision d'un administrateur
 * (admin-demandes.php) → lien à usage unique (reinitialisation.php).
 *
 * Le lien n'est jamais enregistré : seule son empreinte SHA-256 est en base.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Durée de validité d'un lien de réinitialisation. */
const LIEN_MINUTES = 30;

/** Demandes acceptées par adresse IP, par heure (un campus partage souvent une IP). */
const DEMANDES_MAX_PAR_IP = 10;

/** Nombre de demandes en attente (0 si la table n'est pas encore installée). */
function demandes_en_attente(): int
{
    try {
        return (int) db()->query(
            "SELECT COUNT(*) FROM demandes_mot_de_passe WHERE statut = 'en_attente'"
        )->fetchColumn();
    } catch (PDOException $e) {
        error_log('[demandes] ' . $e->getMessage());

        return 0;
    }
}

/**
 * Crée une demande si le compte existe et n'en a pas déjà une en attente.
 * Ne renvoie rien : la page affiche le même message dans tous les cas.
 */
function demande_creer(string $identifiant): void
{
    // Un pseudo ne peut pas contenir « @ » : pas d'ambiguïté avec un e-mail.
    $stmt = db()->prepare('SELECT id_etudiant FROM etudiants WHERE email = ? OR pseudo = ? LIMIT 1');
    $stmt->execute([mb_strtolower($identifiant), $identifiant]);
    $id = $stmt->fetchColumn();
    if ($id === false) {
        return;
    }

    try {
        db()->prepare(
            'INSERT INTO demandes_mot_de_passe (id_etudiant, cree_le) VALUES (?, UTC_TIMESTAMP())'
        )->execute([(int) $id]);
        securite_journal('demande de mot de passe', ['compte' => (int) $id]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') { // 23000 : une demande est déjà en attente
            throw $e;
        }
    }
}

/** Demandes à traiter (les plus anciennes d'abord) ou historique récent. */
function demandes_liste(bool $enAttente): array
{
    $sql = 'SELECT d.id_demande, d.id_etudiant, d.statut, d.cree_le, d.traitee_le, d.utilise_le,
                   (d.expire_le > UTC_TIMESTAMP()) AS actif,
                   e.nom, e.prenoms, e.email, e.role, e.banni,
                   a.nom AS admin_nom, a.prenoms AS admin_prenoms
            FROM demandes_mot_de_passe d
            JOIN etudiants e ON e.id_etudiant = d.id_etudiant
            LEFT JOIN etudiants a ON a.id_etudiant = d.id_admin
            WHERE d.statut ';

    return db()->query($sql . ($enAttente
        ? "= 'en_attente' ORDER BY d.cree_le ASC, d.id_demande ASC"
        : "<> 'en_attente' ORDER BY d.traitee_le DESC, d.id_demande DESC LIMIT 50"))->fetchAll();
}

/**
 * Approuve ou refuse une demande.
 *
 * @return array{erreur: string, jeton: string} Jeton en clair si approuvée :
 *         à afficher une seule fois, il ne peut pas être retrouvé ensuite.
 */
function demande_traiter(int $idDemande, int $idAdmin, bool $approuver): array
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'SELECT id_etudiant, statut FROM demandes_mot_de_passe WHERE id_demande = ? FOR UPDATE'
        );
        $stmt->execute([$idDemande]);
        $demande = $stmt->fetch();

        $erreur = '';
        if (!$demande) {
            $erreur = 'Cette demande n’existe plus.';
        } elseif ($demande['statut'] !== 'en_attente') {
            $erreur = 'Cette demande a déjà été traitée.';
        } elseif ($approuver) {
            $stmt = $pdo->prepare('SELECT id_etudiant FROM etudiants WHERE id_etudiant = ? FOR UPDATE');
            $stmt->execute([(int) $demande['id_etudiant']]);
            if ($stmt->fetchColumn() === false) {
                $erreur = 'Ce compte n’existe plus.';
            } elseif ((int) $demande['id_etudiant'] === $idAdmin) {
                $erreur = 'Vous ne pouvez pas approuver votre propre demande.';
            }
        }

        if ($erreur !== '') {
            $pdo->rollBack();

            return ['erreur' => $erreur, 'jeton' => ''];
        }

        $jeton = '';
        if ($approuver) {
            liens_annuler((int) $demande['id_etudiant']); // un seul lien actif par compte
            $jeton = bin2hex(random_bytes(32));
        }

        $pdo->prepare(
            'UPDATE demandes_mot_de_passe
             SET statut = :statut, hash_lien = :hash, expire_le = :expire,
                 id_admin = :admin, traitee_le = UTC_TIMESTAMP()
             WHERE id_demande = :id'
        )->execute([
            ':statut' => $approuver ? 'approuvee' : 'refusee',
            ':hash'   => $approuver ? lien_hash($jeton) : null,
            ':expire' => $approuver ? gmdate('Y-m-d H:i:s', time() + LIEN_MINUTES * 60) : null,
            ':admin'  => $idAdmin,
            ':id'     => $idDemande,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    securite_journal($approuver ? 'demande approuvée' : 'demande refusée', [
        'admin' => $idAdmin, 'demande' => $idDemande, 'compte' => (int) $demande['id_etudiant'],
    ]);

    return ['erreur' => '', 'jeton' => $jeton];
}

function lien_hash(string $jeton): string
{
    return hash('sha256', $jeton);
}

/** Rend inutilisables tous les liens encore actifs d'un compte. */
function liens_annuler(int $idEtudiant): void
{
    db()->prepare(
        "UPDATE demandes_mot_de_passe SET expire_le = UTC_TIMESTAMP()
         WHERE id_etudiant = ? AND statut = 'approuvee' AND utilise_le IS NULL AND expire_le > UTC_TIMESTAMP()"
    )->execute([$idEtudiant]);
}

/** Adresse complète à transmettre à l'utilisateur. */
function lien_adresse(string $jeton, string $filiere = ''): string
{
    $base = SITE_URL;
    if ($base === '') {
        $dossier = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
        $base = (securite_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dossier;
    }

    // Dans l'espace de la filière du compte : la page prend ses couleurs.
    return rtrim($base, '/') . '/' . ($filiere !== '' ? $filiere . '/' : '') . 'reinitialisation.php?lien=' . $jeton;
}

/**
 * Recherche un lien.
 *
 * @return array{erreur: string, demande: ?array} erreur vide si le lien est utilisable
 */
function lien_verifier(string $jeton, bool $verrouiller = false): array
{
    $demande = false;
    if (preg_match('/^[0-9a-f]{64}$/D', $jeton)) {
        $stmt = db()->prepare(
            "SELECT d.id_demande, d.id_etudiant, d.utilise_le, (d.expire_le > UTC_TIMESTAMP()) AS actif,
                    e.nom, e.prenoms, e.email, e.filiere
             FROM demandes_mot_de_passe d
             JOIN etudiants e ON e.id_etudiant = d.id_etudiant
             WHERE d.hash_lien = ? AND d.statut = 'approuvee'" . ($verrouiller ? ' FOR UPDATE' : '')
        );
        $stmt->execute([lien_hash($jeton)]);
        $demande = $stmt->fetch();
    }

    if (!$demande) {
        return ['erreur' => 'Ce lien n’est pas valide.', 'demande' => null];
    }
    if ($demande['utilise_le'] !== null) {
        return ['erreur' => 'Ce lien a déjà été utilisé.', 'demande' => null];
    }
    if ((int) $demande['actif'] !== 1) {
        return ['erreur' => 'Ce lien a expiré.', 'demande' => null];
    }

    return ['erreur' => '', 'demande' => $demande];
}

/**
 * Consomme le lien et change le mot de passe, dans une seule transaction.
 * Les sessions ouvertes se ferment d'elles-mêmes : leur empreinte
 * (auth_empreinte) ne correspond plus au nouveau mot de passe.
 *
 * @return string Raison de l'échec, ou '' si le mot de passe est changé
 */
function lien_consommer(string $jeton, string $motDePasse): string
{
    // Calculé avant la transaction : c'est l'étape lente.
    $hachage = password_hash($motDePasse, PASSWORD_DEFAULT);
    $pdo = db();
    $pdo->beginTransaction();

    try {
        ['erreur' => $erreur, 'demande' => $demande] = lien_verifier($jeton, true);
        if ($demande === null) {
            $pdo->rollBack();

            return $erreur;
        }

        $id = (int) $demande['id_etudiant'];
        $pdo->prepare('UPDATE etudiants SET mot_de_passe = ? WHERE id_etudiant = ?')->execute([$hachage, $id]);
        $pdo->prepare('UPDATE demandes_mot_de_passe SET utilise_le = UTC_TIMESTAMP() WHERE id_demande = ?')
            ->execute([(int) $demande['id_demande']]);
        liens_annuler($id);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    securite_journal('mot de passe réinitialisé', ['compte' => $id]);

    return '';
}
