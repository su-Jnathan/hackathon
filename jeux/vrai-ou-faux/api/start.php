<?php
/**
 * POST /api/start.php
 * { }
 *
 * Ouvre une partie pour le candidat CONNECTÉ (session du site) :
 *   - refuse si le jeu a déjà été joué : une seule tentative par étudiant ;
 *   - reprend la partie en cours s'il y en a une (page rechargée, coupure) ;
 *   - sinon tire 15 questions et renvoie la première, SANS sa réponse.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

quiz_handle(static function (): void {
    quiz_require_post();
    quiz_json_body(); // valide le corps de la requête (JSON attendu)

    $etudiant = quiz_etudiant();
    $idEtudiant = (int) $etudiant['id_etudiant'];
    $pseudo = trim($etudiant['prenoms'] . ' ' . $etudiant['nom']);
    $filiere = (string) ($etudiant['filiere'] ?? QUIZ_FILIERE_DEFAUT);

    $pdo = quiz_pdo();
    $jeu = quiz_game($pdo);
    $idJeu = (int) $jeu['id_jeu'];

    // Un seul départ à la fois par candidat : deux sessions simultanées ne peuvent
    // pas ouvrir deux parties (l'une servirait à découvrir les réponses de l'autre).
    $pdo->beginTransaction();
    $pdo->prepare('SELECT id_etudiant FROM etudiants WHERE id_etudiant = ? FOR UPDATE')->execute([$idEtudiant]);

    // --- Épreuve déjà passée : le score est définitif ---
    $stmt = $pdo->prepare(
        'SELECT score_dix, bonnes_reponses FROM scores_jeux
         WHERE id_etudiant = ? AND id_jeu = ? LIMIT 1'
    );
    $stmt->execute([$idEtudiant, $idJeu]);
    $score = $stmt->fetch();
    if ($score) {
        quiz_fail(
            'Tu as déjà joué à cette épreuve : ' . number_format((float) $score['score_dix'], 1, ',', ' ')
            . ' / ' . QUIZ_SCORE_MAX . '. Une seule tentative est autorisée.',
            409
        );
    }

    // --- Partie déjà ouverte : on la reprend là où elle s'est arrêtée ---
    $stmt = $pdo->prepare(
        "SELECT * FROM quiz_parties
         WHERE id_etudiant = ? AND id_jeu = ? AND statut = 'en_cours'
         ORDER BY id_partie DESC LIMIT 1"
    );
    $stmt->execute([$idEtudiant, $idJeu]);
    $partie = $stmt->fetch();

    if ($partie) {
        $ordre = quiz_partie_order($partie);
        $index = min((int) $partie['index_courant'], count($ordre) - 1);
        $debutMs = (int) $partie['question_debut_ms'];

        // Le chrono ne repart pas de zéro si la question a déjà été servie.
        if ($debutMs <= 0) {
            $debutMs = quiz_now_ms();
            $maj = $pdo->prepare('UPDATE quiz_parties SET question_debut_ms = ? WHERE id_partie = ?');
            $maj->execute([$debutMs, (int) $partie['id_partie']]);
        }

        $pdo->commit();

        $stats = quiz_partie_stats($pdo, (int) $partie['id_partie']);
        $question = quiz_question_by_id($pdo, $ordre[$index]);

        quiz_json([
            'ok' => true,
            'token' => (string) $partie['token'],
            'pseudo' => $pseudo,
            'filiere' => $filiere,
            'reprise' => true,
            'total' => QUIZ_NB_QUESTIONS,
            'duree' => QUIZ_DUREE_SECONDES,
            'score_max' => QUIZ_SCORE_MAX,
            'termine' => false,
            'bonnes_reponses' => $stats['bonnes'],
            'serie' => quiz_partie_serie($pdo, (int) $partie['id_partie']),
            'score_dix' => quiz_score_dix($stats['bonnes']),
            'question' => quiz_question_payload($question, $index, QUIZ_NB_QUESTIONS, $debutMs),
        ]);
    }

    // --- Nouvelle partie ---
    $questions = quiz_pick_questions($pdo, $idJeu);
    $token = bin2hex(random_bytes(32));
    $debutMs = quiz_now_ms();
    $ordre = array_map(static fn(array $q): int => (int) $q['id_question'], $questions);

    $stmt = $pdo->prepare(
        "INSERT INTO quiz_parties
           (token, id_etudiant, id_jeu, ordre_questions, index_courant, question_debut_ms, statut, date_debut)
         VALUES (?, ?, ?, ?, 0, ?, 'en_cours', ?)"
    );
    $stmt->execute([
        $token,
        $idEtudiant,
        $idJeu,
        json_encode($ordre, JSON_THROW_ON_ERROR),
        $debutMs,
        quiz_utc_now(),
    ]);
    $pdo->commit();

    quiz_json([
        'ok' => true,
        'token' => $token,
        'pseudo' => $pseudo,
        'filiere' => $filiere,
        'reprise' => false,
        'total' => QUIZ_NB_QUESTIONS,
        'duree' => QUIZ_DUREE_SECONDES,
        'score_max' => QUIZ_SCORE_MAX,
        'termine' => false,
        'bonnes_reponses' => 0,
        'serie' => 0,
        'score_dix' => 0.0,
        'question' => quiz_question_payload($questions[0], 0, QUIZ_NB_QUESTIONS, $debutMs),
    ]);
});
