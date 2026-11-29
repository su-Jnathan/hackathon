<?php
/**
 * GET /api/leaderboard.php
 *
 * Top 10 des parties du quiz : score décroissant, puis temps total croissant.
 * Une seule ligne par pseudo (son meilleur essai) pour éviter qu'un joueur
 * occupe tout le classement avec plusieurs tentatives.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

quiz_handle(static function (): void {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
    if ($method !== 'GET') {
        header('Allow: GET');
        quiz_fail('Méthode non autorisée.', 405);
    }

    $pdo = quiz_pdo();
    $jeu = quiz_game($pdo);

    try {
        $stmt = $pdo->prepare(
            'SELECT e.nom AS pseudo, e.filiere, s.score_dix, s.bonnes_reponses, s.temps_total_ms
             FROM scores_jeux s
             INNER JOIN etudiants e ON e.id_etudiant = s.id_etudiant
             WHERE s.id_jeu = ? AND s.id_partie IS NOT NULL
             ORDER BY s.score_dix DESC, s.temps_total_ms ASC, s.id_score ASC
             LIMIT 200'
        );
        $stmt->execute([(int) $jeu['id_jeu']]);
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('[quiz] Classement : ' . $e->getMessage());
        quiz_fail('Le classement n’est pas encore configuré. Importe le script SQL du quiz.', 503);
    }

    $top = [];
    $dejaVu = [];
    foreach ($rows as $row) {
        $cle = mb_strtolower((string) $row['pseudo']);
        if (isset($dejaVu[$cle])) {
            continue;
        }
        $dejaVu[$cle] = true;
        $top[] = [
            'rang' => count($top) + 1,
            'pseudo' => (string) $row['pseudo'],
            'filiere' => (string) $row['filiere'],
            'score_dix' => (float) $row['score_dix'],
            'bonnes_reponses' => (int) $row['bonnes_reponses'],
            'temps_total_ms' => (int) $row['temps_total_ms'],
        ];
        if (count($top) >= 10) {
            break;
        }
    }

    quiz_json([
        'ok' => true,
        'jeu' => (string) $jeu['nom_jeu'],
        'score_max' => QUIZ_SCORE_MAX,
        'total' => QUIZ_NB_QUESTIONS,
        'top' => $top,
    ]);
});
