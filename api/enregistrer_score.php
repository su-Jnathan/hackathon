<?php
/**
 * api/enregistrer_score.php — enregistrement d'un score, commun aux jeux
 * qui n'ont pas leur propre API (actuellement « Chasseur de bugs C »).
 *
 *   GET  ?jeu=<nom du jeu>                  → l'étudiant a-t-il déjà joué ?
 *   POST { "jeu": "...", "points_obtenus": 7 } → enregistre le score, une seule fois
 *
 * Règles appliquées ici, jamais côté navigateur :
 *   - le candidat est celui de la session, il n'est PAS envoyé par le client ;
 *   - le score est borné par `jeux.points_max` ;
 *   - une seule tentative par jeu (contrainte uq_etudiant_jeu + déclencheur).
 */

declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

/** Réponse JSON puis fin du script. */
function repondre(array $donnees, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

$idEtudiant = auth_id();
if ($idEtudiant === null) {
    repondre([
        'succes'  => false,
        'message' => 'Connectez-vous avant de jouer : votre score doit être rattaché à un compte.',
    ], 401);
}

$methode = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));

// Le corps JSON n'est lu qu'en POST.
$corps = [];
if ($methode === 'POST') {
    $brut = file_get_contents('php://input');
    if (is_string($brut) && $brut !== '' && strlen($brut) <= 4096) {
        $corps = json_decode($brut, true) ?: [];
    }
}

$nomJeu = (string) ($_GET['jeu'] ?? $corps['jeu'] ?? '');
if ($nomJeu === '') {
    repondre(['succes' => false, 'message' => 'Jeu non précisé.'], 400);
}

try {
    $jeu = jeu_par_nom($nomJeu);
} catch (PDOException $e) {
    error_log('[score] ' . $e->getMessage());
    repondre(['succes' => false, 'message' => 'Base de données indisponible.'], 500);
}

if ($jeu === null) {
    repondre([
        'succes'  => false,
        'message' => 'Jeu inconnu. Vérifiez que db/schema.sql a bien été importé.',
    ], 404);
}

$idJeu = (int) $jeu['id_jeu'];
$pointsMax = (int) $jeu['points_max'];

try {
    $stmt = db()->prepare(
        'SELECT points_obtenus FROM scores_jeux WHERE id_etudiant = ? AND id_jeu = ? LIMIT 1'
    );
    $stmt->execute([$idEtudiant, $idJeu]);
    $existant = $stmt->fetch();

    /* ---------- Consultation ---------- */
    if ($methode === 'GET') {
        repondre([
            'succes'     => true,
            'deja_joue'  => $existant !== false,
            'score'      => $existant !== false ? (int) $existant['points_obtenus'] : null,
            'points_max' => $pointsMax,
        ]);
    }

    if ($methode !== 'POST') {
        header('Allow: GET, POST');
        repondre(['succes' => false, 'message' => 'Méthode non autorisée.'], 405);
    }

    /* ---------- Enregistrement ---------- */
    if ($existant !== false) {
        repondre([
            'succes'    => false,
            'deja_joue' => true,
            'score'     => (int) $existant['points_obtenus'],
            'message'   => 'Vous avez déjà joué à ce jeu : une seule tentative est autorisée.',
        ], 409);
    }

    $points = filter_var($corps['points_obtenus'] ?? null, FILTER_VALIDATE_INT);
    if ($points === false || $points === null || $points < 0 || $points > $pointsMax) {
        repondre([
            'succes'  => false,
            'message' => 'Le score doit être un entier compris entre 0 et ' . $pointsMax . '.',
        ], 422);
    }

    $stmt = db()->prepare(
        'INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus) VALUES (?, ?, ?)'
    );
    $stmt->execute([$idEtudiant, $idJeu, $points]);

    repondre([
        'succes'  => true,
        'score'   => $points,
        'message' => 'Score enregistré. Épreuve verrouillée.',
    ]);
} catch (PDOException $e) {
    // 23000 : contrainte d'unicité · 45000 : déclencheur « tentatives max »
    if (in_array($e->getCode(), ['23000', '45000'], true)) {
        repondre([
            'succes'    => false,
            'deja_joue' => true,
            'message'   => 'Vous avez déjà joué à ce jeu : une seule tentative est autorisée.',
        ], 409);
    }

    error_log('[score] ' . $e->getMessage());
    repondre(['succes' => false, 'message' => 'Erreur du serveur lors de l’enregistrement.'], 500);
}
