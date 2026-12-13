<?php
/**
 * includes/auth.php — session et compte étudiant.
 *
 * La session pose la clé `id_etudiant`, utilisée telle quelle par les
 * quatre jeux. Un étudiant connecté ici est donc connecté partout.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/formulaire.php';
require_once __DIR__ . '/espace.php';
require_once __DIR__ . '/chargement.php';
require_once __DIR__ . '/surveillance.php';

/** Au-delà de ce délai sans requête, un joueur n'est plus « en ligne ». */
const AUTH_PRESENCE_MINUTES = 5;

/** Une session sans aucune requête pendant ce délai est fermée. */
const AUTH_INACTIVITE_MAX = 2 * 3600;

/** Démarre la session (une seule fois par requête, cookie valable sur tout le site). */
function auth_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) AUTH_INACTIVITE_MAX);
    session_set_cookie_params([
        'path'     => '/',
        'secure'   => securite_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('HACKUIYA');
    session_start();

    $vu = (int) ($_SESSION['vu'] ?? time());
    if (time() - $vu > AUTH_INACTIVITE_MAX) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['vu'] = time();
}

/** Empreinte liée au mot de passe : le changer ferme les autres sessions. */
function auth_empreinte(string $hachage): string
{
    return hash('sha256', 'session|' . $hachage);
}

/** Étudiant connecté (ligne complète de la table `etudiants`) ou null. */
function auth_etudiant(): ?array
{
    static $etudiant = null;
    static $charge = false;

    if ($charge) {
        return $etudiant;
    }
    $charge = true;

    auth_session();
    $id = filter_var($_SESSION['id_etudiant'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        return null;
    }

    try {
        $colonnes = 'id_etudiant, nom, prenoms, pseudo, avatar, email, filiere, role,
                     statut_competition, banni, derniere_activite, mot_de_passe';
        try {
            $stmt = db()->prepare("SELECT $colonnes, en_pause, reglement_accepte_le FROM etudiants WHERE id_etudiant = ? LIMIT 1");
            $stmt->execute([$id]);
            $etudiant = $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            // Base pas encore mise à niveau (colonnes de la surveillance absentes) :
            // le site reste ouvert, sans pause ni règlement à accepter.
            if ($e->getCode() !== '42S22') {
                throw $e;
            }
            $stmt = db()->prepare("SELECT $colonnes FROM etudiants WHERE id_etudiant = ? LIMIT 1");
            $stmt->execute([$id]);
            $etudiant = $stmt->fetch() ?: null;
            if ($etudiant !== null) {
                $etudiant += ['en_pause' => 0, 'reglement_accepte_le' => 'non surveillé'];
            }
        }
        if ($etudiant !== null) {
            $etudiant['filiere'] = strtolower((string) $etudiant['filiere']);
        }

        // Compte suspendu : la session ne vaut plus rien, même ouverte avant.
        if ($etudiant !== null && (int) $etudiant['banni'] === 1) {
            $etudiant = null;
        }

        // Mot de passe changé depuis l'ouverture : session périmée.
        if ($etudiant !== null) {
            $valide = hash_equals(
                auth_empreinte((string) $etudiant['mot_de_passe']),
                (string) ($_SESSION['empreinte'] ?? '')
            );
            unset($etudiant['mot_de_passe']); // ne sort jamais de cette fonction
            if (!$valide) {
                $etudiant = null;
            }
        }

        // Présence : chaque requête du joueur rafraîchit son horodatage.
        // C'est ce qui alimente la liste « en ligne » du tableau de bord.
        if ($etudiant !== null) {
            $maj = db()->prepare('UPDATE etudiants SET derniere_activite = UTC_TIMESTAMP() WHERE id_etudiant = ?');
            $maj->execute([$id]);
        }

        // Surveillance : IP, navigateur, sessions simultanées. Si le compte a
        // été ouvert sur un autre appareil depuis, CETTE session est fermée.
        if ($etudiant !== null && !surveillance_controler_session($etudiant)) {
            $etudiant = null;
            flash_poser('info', 'Votre compte a été ouvert sur un autre appareil : cette session a été fermée.');
        }
    } catch (PDOException $e) {
        error_log('[auth] ' . $e->getMessage());
        $etudiant = null;
    }

    // Compte supprimé entre-temps : on vide la session.
    if ($etudiant === null) {
        unset($_SESSION['id_etudiant'], $_SESSION['empreinte']);
    }

    if ($etudiant !== null) {
        auth_bloquer_partie($etudiant);
    }

    return $etudiant;
}

/**
 * Appel d'API d'un jeu (requête autre que GET dans le dossier jeux/) :
 * refusé si la session est en pause ou si le règlement de surveillance
 * n'a pas été accepté. Les pages des jeux, elles, sont gardées par
 * auth_exiger(). Les administrateurs (aperçu) ne sont pas concernés.
 */
function auth_bloquer_partie(array $etudiant): void
{
    // Jeu d'une autre filière : c'est le jeu lui-même qui refuse, avec son message.
    $filiereJeu = filiere_du_script();
    if (PHP_SAPI === 'cli' || ($etudiant['role'] ?? 'joueur') === 'admin' || $filiereJeu === null
        || $filiereJeu !== ($etudiant['filiere'] ?? null)
        || strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET') {
        return;
    }
    $message = (int) ($etudiant['en_pause'] ?? 0) === 1
        ? 'Votre session est en pause : l’organisation va vous contacter.'
        : (($etudiant['reglement_accepte_le'] ?? null) === null ? 'Acceptez d’abord le règlement de l’épreuve.' : '');
    if ($message === '') {
        return;
    }
    http_response_code(423);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => false, 'success' => false, 'message' => $message, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Identifiant de l'étudiant connecté, ou null. */
function auth_id(): ?int
{
    $etudiant = auth_etudiant();

    return $etudiant ? (int) $etudiant['id_etudiant'] : null;
}

/** Ouvre la session de l'étudiant (après inscription ou connexion réussie). */
function auth_connecter(int $idEtudiant): void
{
    auth_session();
    $stmt = db()->prepare('SELECT mot_de_passe FROM etudiants WHERE id_etudiant = ? LIMIT 1');
    $stmt->execute([$idEtudiant]);
    $hachage = (string) $stmt->fetchColumn();

    session_regenerate_id(true); // empêche la fixation de session
    $_SESSION = ['vu' => time(), 'id_etudiant' => $idEtudiant, 'empreinte' => auth_empreinte($hachage)];
}

/** Ferme la session en cours. */
function auth_deconnecter(): void
{
    auth_session();
    surveillance_fin_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }

    session_destroy();
}

/**
 * Exige un étudiant connecté ; sinon, renvoie vers la page de connexion.
 * $racine : chemin vers la racine du site depuis la page appelante
 *           ('' à la racine, '../../' depuis un dossier de jeu).
 */
function auth_exiger(string $racine = ''): array
{
    // D'abord le bon espace : /igl/dashboard tapé par un étudiant MINE → /mine/dashboard.
    espace_exiger();

    $etudiant = auth_etudiant();
    if ($etudiant !== null) {
        // Jeu d'une autre filière : retour au tableau de bord.
        if (!auth_filiere_autorisee($etudiant, true)) {
            header('Location: ' . $racine . 'dashboard.php');
            exit;
        }

        // Page d'un jeu : session en pause → tableau de bord ; règlement de
        // surveillance pas encore accepté → page du règlement d'abord.
        if (filiere_du_script() !== null && ($etudiant['role'] ?? 'joueur') !== 'admin') {
            if ((int) ($etudiant['en_pause'] ?? 0) === 1) {
                flash_poser('erreur', 'Votre session est en pause : l’organisation va vous contacter.');
                header('Location: ' . $racine . 'dashboard.php');
                exit;
            }
            if (($etudiant['reglement_accepte_le'] ?? null) === null) {
                header('Location: ' . $racine . 'reglement.php?suite=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '')));
                exit;
            }
        }

        return $etudiant;
    }

    $suite = (string) ($_SERVER['REQUEST_URI'] ?? '');
    header('Location: ' . $racine . 'connexion.php?suite=' . rawurlencode($suite));
    exit;
}

/**
 * Le joueur peut-il utiliser le jeu en cours ? Un jeu n'est ouvert qu'aux
 * étudiants de sa filière (dossier du jeu, voir filiere_du_script()).
 * Toujours vrai hors du dossier jeux/.
 *
 * $apercu : simple affichage de la page du jeu (pas une partie). Les
 * administrateurs peuvent alors voir les jeux de toutes les filières
 * (admin-jeux.php) ; les API, appelées sans $apercu, restent fermées.
 */
function auth_filiere_autorisee(array $etudiant, bool $apercu = false): bool
{
    $filiere = filiere_du_script();
    if ($filiere === null || $filiere === ($etudiant['filiere'] ?? null)) {
        return true;
    }
    if ($apercu && ($etudiant['role'] ?? 'joueur') === 'admin') {
        return true;
    }

    securite_journal('jeu d’une autre filière refusé', [
        'compte' => (int) $etudiant['id_etudiant'],
        'jeu' => $filiere,
    ]);

    return false;
}

/** Message des API quand un jeu d'une autre filière est refusé. */
function auth_message_filiere(array $etudiant): string
{
    return ($etudiant['role'] ?? 'joueur') === 'admin'
        ? 'Aperçu administrateur : les parties d’une autre filière ne sont pas enregistrées.'
        : 'Ce jeu est réservé à une autre filière.';
}

/** Le joueur connecté est-il administrateur ? */
function auth_est_admin(): bool
{
    $etudiant = auth_etudiant();

    return $etudiant !== null && ($etudiant['role'] ?? 'joueur') === 'admin';
}

/**
 * Exige un administrateur connecté.
 * Un simple joueur est renvoyé vers son tableau de bord, pas vers une page
 * d'erreur : rien n'indique qu'une page d'administration existe.
 */
function auth_exiger_admin(string $racine = ''): array
{
    $etudiant = auth_exiger($racine);

    if (($etudiant['role'] ?? 'joueur') !== 'admin') {
        header('Location: ' . $racine . 'dashboard.php');
        exit;
    }

    return $etudiant;
}

/* ============================================================
   PROFIL : nom affiché, photo, présence
   ============================================================ */

/** Nom affiché : le pseudo s'il est choisi, sinon prénoms + nom. */
function profil_nom(array $etudiant): string
{
    $pseudo = trim((string) ($etudiant['pseudo'] ?? ''));
    if ($pseudo !== '') {
        return $pseudo;
    }

    return trim(($etudiant['prenoms'] ?? '') . ' ' . ($etudiant['nom'] ?? ''));
}

/** Deux initiales, utilisées quand le joueur n'a pas de photo. */
function profil_initiales(array $etudiant): string
{
    $nom = profil_nom($etudiant);
    $mots = preg_split('/\s+/u', $nom, -1, PREG_SPLIT_NO_EMPTY) ?: [];

    if (count($mots) >= 2) {
        return mb_strtoupper(mb_substr($mots[0], 0, 1) . mb_substr($mots[1], 0, 1));
    }

    return mb_strtoupper(mb_substr($nom === '' ? '?' : $nom, 0, 2));
}

/**
 * Adresse de la photo de profil, ou null si le joueur n'en a pas.
 * $racine : chemin vers la racine du site depuis la page appelante.
 */
function profil_avatar(array $etudiant, string $racine = ''): ?string
{
    $avatar = trim((string) ($etudiant['avatar'] ?? ''));
    if ($avatar === '') {
        return null;
    }

    // Le fichier a pu être supprimé du disque : on ne casse pas l'affichage.
    if (!is_file(dirname(__DIR__) . '/' . $avatar)) {
        return null;
    }

    return $racine . $avatar;
}

/** Couleur stable déduite de l'identifiant, pour la pastille d'initiales. */
function profil_teinte(int $idEtudiant): int
{
    return ($idEtudiant * 47) % 360;
}

/** Le joueur a-t-il envoyé une requête dans les dernières minutes ? */
function profil_est_en_ligne($derniereActivite): bool
{
    if (!is_string($derniereActivite) || $derniereActivite === '') {
        return false;
    }

    try {
        $utc = new DateTimeZone('UTC');
        $vue = new DateTimeImmutable($derniereActivite, $utc);
        $limite = (new DateTimeImmutable('now', $utc))->modify('-' . AUTH_PRESENCE_MINUTES . ' minutes');
    } catch (Exception $e) {
        return false;
    }

    return $vue >= $limite;
}

/** Jeton anti-CSRF de la session (créé au premier appel). */
function auth_jeton(): string
{
    auth_session();
    if (empty($_SESSION['jeton_csrf'])) {
        $_SESSION['jeton_csrf'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['jeton_csrf'];
}

/** Vérifie le jeton envoyé par un formulaire. */
function auth_jeton_valide($jeton): bool
{
    auth_session();

    return is_string($jeton)
        && !empty($_SESSION['jeton_csrf'])
        && hash_equals((string) $_SESSION['jeton_csrf'], $jeton);
}
/**
 * Nettoie l'adresse de retour reçue en paramètre : on n'accepte qu'un
 * chemin interne (jamais une redirection vers un autre site).
 */
function auth_suite_sure(?string $suite, string $defaut = 'dashboard.php'): string
{
    if (!is_string($suite) || $suite === '') {
        return $defaut;
    }
    // « /\site » et les caractères de contrôle sont lus comme « //site » par les navigateurs.
    if (!preg_match('#^/(?!/)[^\\\\\x00-\x20\x7f]*$#D', $suite)) {
        return $defaut;
    }

    return $suite;
}
