<?php
/**
 * POST /api/start.php
 * { }
 *
 * Crée le joueur anonyme (table `etudiants`), tire 15 questions, ouvre une partie
 * et renvoie la première question SANS sa réponse ni son explication.
 * Aucun pseudo n'est demandé : un identifiant lisible est généré côté serveur.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

quiz_handle(static function (): void {
    quiz_require_post();
    $body = quiz_json_body();

    $pseudo = quiz_anonymous_pseudo();
    $filiere = quiz_clean_filiere($body['filiere'] ?? null);

    $pdo = quiz_pdo();
    $jeu = quiz_game($pdo);
    $questions = quiz_pick_questions($pdo, (int) $jeu['id_jeu']);

    $token = bin2hex(random_bytes(32));
    $debutMs = quiz_now_ms();
    $ordre = array_map(static fn(array $q): int => (int) $q['id_question'], $questions);

    $pdo->beginTransaction();
    try {
        // Le schéma existant exige un email unique : on génère une adresse
        // technique interne, le pseudo reste le nom affiché au classement.
        $email = 'quiz.' . bin2hex(random_bytes(8)) . '@hackathon.local';

        $stmt = $pdo->prepare(
            'INSERT INTO etudiants (nom, prenoms, email, filiere) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$pseudo, '', $email, $filiere]);
        $idEtudiant = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            "INSERT INTO quiz_parties
               (token, id_etudiant, id_jeu, ordre_questions, index_courant, question_debut_ms, statut, date_debut)
             VALUES (?, ?, ?, ?, 0, ?, 'en_cours', ?)"
        );
        $stmt->execute([
            $token,
            $idEtudiant,
            (int) $jeu['id_jeu'],
            json_encode($ordre, JSON_THROW_ON_ERROR),
            $debutMs,
            quiz_utc_now(),
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    quiz_json([
        'ok' => true,
        'token' => $token,
        'pseudo' => $pseudo,
        'filiere' => $filiere,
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
