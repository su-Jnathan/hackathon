<?php
/**
 * includes/epreuve.php — moteur serveur des quiz à choix multiples
 * (QCM Ultime, Chasseur de bugs C, Quiz Réseau & Linux).
 *
 * Le navigateur ne reçoit qu'une question à la fois, sans la bonne réponse.
 * Le serveur tire les questions, chronomètre, corrige et enregistre le score
 * après chaque réponse : le navigateur n'envoie jamais de score.
 *
 *   GET                                → déjà joué ? partie en cours ?
 *   POST { action: "demarrer" }        → consomme la tentative
 *   POST { action: "question" }        → question courante (lance son chrono)
 *   POST { action: "repondre", numero, choix }   choix null = temps écoulé
 *   POST { action: "terminer" }        → abandon, le score acquis est gardé
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Tolérance réseau ajoutée au temps de réflexion, en secondes. */
const EPREUVE_GRACE = 1.5;

function epreuve_json(array $donnees, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    echo json_encode(['ok' => (bool) ($donnees['succes'] ?? $code < 400)] + $donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function epreuve_refus(int $code, string $message, array $plus = []): void
{
    epreuve_json(['succes' => false, 'message' => $message] + $plus, $code);
}

/**
 * Tire les questions : [indice dans la banque, ordre des choix].
 * Avec plusieurs catégories et un tirage partiel, chacune est servie à tour de rôle.
 */
function epreuve_tirer(array $banque, int $nombre, bool $melanger): array
{
    $indices = array_keys($banque);

    if ($melanger) {
        shuffle($indices);
        if ($nombre < count($banque)) {
            $piles = [];
            foreach ($indices as $i) {
                $piles[$banque[$i]['categorie'] ?? ''][] = $i;
            }
            $piles = array_values($piles);
            $indices = [];
            while (count($indices) < $nombre && array_filter($piles) !== []) {
                foreach ($piles as &$pile) {
                    if ($pile !== [] && count($indices) < $nombre) {
                        $indices[] = array_pop($pile);
                    }
                }
                unset($pile);
            }
            shuffle($indices);
        }
    }

    $tirage = [];
    foreach (array_slice($indices, 0, $nombre) as $i) {
        $ordre = array_keys($banque[$i]['choix']);
        shuffle($ordre);
        $tirage[] = [$i, $ordre];
    }

    return $tirage;
}

/** Question courante, sans la bonne réponse. */
function epreuve_question(array $cfg, array $banque, array $partie): array
{
    [$indice, $ordre] = $partie['tirage'][$partie['index']];
    $question = $banque[$indice];

    return [
        'numero' => $partie['index'] + 1,
        'categorie' => (string) ($question['categorie'] ?? ''),
        'question' => (string) ($question['question'] ?? ''),
        'code' => (string) ($question['code'] ?? ''),
        'choix' => array_map(static fn (int $c): string => (string) $question['choix'][$c], $ordre),
        'reste_ms' => (int) round(1000 * max(0, min($cfg['duree'], $cfg['duree'] - (microtime(true) - $partie['debut'])))),
    ];
}

function epreuve_bilan(array $partie): array
{
    return [
        'score' => $partie['score'],
        'bonnes' => $partie['bonnes'],
        'vies' => $partie['vies'],
        'total' => count($partie['tirage']),
        'fini' => $partie['fini'],
    ];
}

/** Compte la réponse à la question courante et passe à la suivante. */
function epreuve_avancer(array $cfg, array &$partie, bool $correct): void
{
    if ($correct) {
        $partie['bonnes']++;
        $partie['score'] = min($cfg['points_max'], $partie['score'] + $cfg['points']);
    } elseif ($partie['vies'] !== null) {
        $partie['vies']--;
    }

    $partie['index']++;
    $partie['fini'] = $partie['index'] >= count($partie['tirage'])
        || ($partie['vies'] !== null && $partie['vies'] <= 0);
}

/**
 * Traite la requête.
 *
 * @param array $cfg nom, banque (fichier), nombre, duree et pause (secondes), points,
 *                   vies (ou null), melanger, reveler (donner la bonne réponse après
 *                   coup), reprise (reprendre après un rechargement de page)
 */
function epreuve_traiter(array $cfg): void
{
    try {
        epreuve_executer($cfg);
    } catch (Throwable $e) {
        error_log('[epreuve] ' . get_class($e) . ' : ' . $e->getMessage());
        epreuve_refus(500, 'Erreur du serveur. Réessaie dans un instant.');
    }
}

function epreuve_executer(array $cfg): void
{
    $methode = (string) ($_SERVER['REQUEST_METHOD'] ?? '');
    if ($methode !== 'GET' && $methode !== 'POST') {
        header('Allow: GET, POST');
        epreuve_refus(405, 'Méthode non autorisée.');
    }
    if ($methode === 'POST' && !securite_meme_origine()) {
        securite_journal('origine refusée', ['api' => $cfg['nom']]);
        epreuve_refus(403, 'Requête refusée.');
    }

    $etudiant = auth_etudiant();
    if ($etudiant === null) {
        epreuve_refus(401, 'Connecte-toi avec ton compte étudiant avant de jouer.');
    }
    if ($etudiant['statut_competition'] === 'Elimine') {
        epreuve_refus(403, 'Tu es éliminé de la compétition.');
    }
    if (!auth_filiere_autorisee($etudiant)) {
        epreuve_refus(403, auth_message_filiere($etudiant));
    }

    $jeu = jeu_par_nom($cfg['nom']);
    if ($jeu === null) {
        throw new RuntimeException('Jeu « ' . $cfg['nom'] . ' » absent de la table jeux.');
    }

    $idEtudiant = (int) $etudiant['id_etudiant'];
    $idJeu = (int) $jeu['id_jeu'];
    $cfg['points_max'] = (int) $jeu['points_max'];
    $banque = require $cfg['banque'];

    $stmt = db()->prepare('SELECT points_obtenus FROM scores_jeux WHERE id_etudiant = ? AND id_jeu = ? LIMIT 1');
    $stmt->execute([$idEtudiant, $idJeu]);
    $points = $stmt->fetchColumn();
    $points = $points === false ? null : (int) $points;

    // La partie vit dans la session (côté serveur). Sans ligne de score, elle ne vaut plus rien.
    $partie = $_SESSION['epreuves'][$idJeu] ?? null;
    if ($points === null || !is_array($partie) || $partie['id_etudiant'] !== $idEtudiant) {
        $partie = null;
    }
    $enCours = $partie !== null && !$partie['fini'];

    if ($methode === 'GET') {
        epreuve_json([
            'succes' => true,
            'deja_joue' => $points !== null && !($enCours && $cfg['reprise']),
            'en_cours' => $enCours && $cfg['reprise'],
            'points' => $points,
            'points_max' => $cfg['points_max'],
        ]);
    }

    $brut = file_get_contents('php://input', false, null, 0, 4096);
    $corps = json_decode((string) $brut, true);
    $action = is_array($corps) ? ($corps['action'] ?? '') : '';

    $sauver = static function () use (&$partie, $idJeu): void {
        $_SESSION['epreuves'][$idJeu] = $partie;
    };
    $enregistrer = static function () use (&$partie, $idEtudiant, $idJeu): void {
        db()->prepare('UPDATE scores_jeux SET points_obtenus = ? WHERE id_etudiant = ? AND id_jeu = ?')
            ->execute([$partie['score'], $idEtudiant, $idJeu]);
    };

    if ($action === 'demarrer') {
        if ($enCours && $cfg['reprise']) {
            epreuve_json(['succes' => true, 'reprise' => true] + epreuve_bilan($partie));
        }
        if ($points !== null) {
            epreuve_refus(409, 'Tu as déjà joué : une seule partie par étudiant.', ['deja_joue' => true, 'points' => $points]);
        }

        try {
            // La tentative est consommée tout de suite, avec 0 point.
            db()->prepare('INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus) VALUES (?, ?, 0)')
                ->execute([$idEtudiant, $idJeu]);
        } catch (PDOException $e) {
            if (in_array($e->getCode(), ['23000', '45000'], true)) { // deux onglets en même temps
                epreuve_refus(409, 'Tu as déjà joué : une seule partie par étudiant.', ['deja_joue' => true]);
            }
            throw $e;
        }

        $partie = [
            'id_etudiant' => $idEtudiant,
            'tirage' => epreuve_tirer($banque, $cfg['nombre'], $cfg['melanger']),
            'index' => 0,
            'score' => 0,
            'bonnes' => 0,
            'vies' => $cfg['vies'],
            'debut' => null,
            'fini' => false,
            'derniere' => null,
        ];
        $sauver();
        epreuve_json(['succes' => true, 'reprise' => false] + epreuve_bilan($partie));
    }

    if ($partie === null) {
        epreuve_refus(403, 'Aucune partie en cours.');
    }

    if ($action === 'terminer') {
        $partie['fini'] = true;
        $sauver();
        epreuve_json(['succes' => true] + epreuve_bilan($partie));
    }

    if ($action === 'question') {
        // Absence : chaque question dont le temps est écoulé est perdue.
        $limite = $cfg['duree'] + EPREUVE_GRACE;
        while (!$partie['fini'] && $partie['debut'] !== null && microtime(true) - $partie['debut'] > $limite) {
            $partie['debut'] += $limite;
            epreuve_avancer($cfg, $partie, false);
        }
        if (!$partie['fini'] && $partie['debut'] === null) {
            $partie['debut'] = microtime(true); // premier affichage : le chrono démarre ici
        }
        $sauver();
        epreuve_json(['succes' => true] + epreuve_bilan($partie)
            + ['question' => $partie['fini'] ? null : epreuve_question($cfg, $banque, $partie)]);
    }

    if ($action === 'repondre') {
        $numero = filter_var($corps['numero'] ?? null, FILTER_VALIDATE_INT);
        $choix = $corps['choix'] ?? null;

        // Même réponse renvoyée (réseau, double-clic) : même verdict, rien n'est recompté.
        if (is_array($partie['derniere']) && $partie['derniere']['numero'] === $numero) {
            epreuve_json($partie['derniere']);
        }
        if ($partie['fini'] || $partie['debut'] === null || $numero !== $partie['index'] + 1) {
            epreuve_refus(409, 'Ce n’est pas la question en cours.');
        }

        [$indice, $ordre] = $partie['tirage'][$partie['index']];
        if ($choix !== null && (!is_int($choix) || !isset($ordre[$choix]))) {
            epreuve_refus(422, 'Réponse invalide.');
        }

        $question = $banque[$indice];
        $bonne = array_search(array_search($question['bonneReponse'], $question['choix'], true), $ordre, true);
        $expire = microtime(true) - $partie['debut'] > $cfg['duree'] + EPREUVE_GRACE;
        $correct = !$expire && $choix === $bonne;

        epreuve_avancer($cfg, $partie, $correct);
        $partie['debut'] = microtime(true) + $cfg['pause']; // la suivante s'affiche après la correction

        $reponse = ['succes' => true, 'numero' => $numero, 'correct' => $correct, 'expire' => $expire || $choix === null]
            + epreuve_bilan($partie)
            + ['question' => $partie['fini'] ? null : epreuve_question($cfg, $banque, $partie)];
        if ($cfg['reveler']) {
            $reponse['bonne'] = $bonne;
        }

        $enregistrer();
        $partie['derniere'] = $reponse;
        $sauver();
        epreuve_json($reponse);
    }

    epreuve_refus(400, 'Action inconnue.');
}
