<?php
/**
 * POST /api/answer.php
 * { "token": "...", "id_question": 12, "reponse": true | false | null }
 *
 * Vérifie la réponse CÔTÉ SERVEUR. Le navigateur ne connaît jamais la bonne
 * réponse avant cet appel. `null` signifie « temps écoulé ».
 * L'endpoint est idempotent : rejouer la même requête ne crée pas de doublon.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

quiz_handle(static function (): void {
    quiz_require_post();
    $body = quiz_json_body();
    $token = quiz_token_from($body);

    $idQuestion = filter_var($body['id_question'] ?? null, FILTER_VALIDATE_INT);
    if ($idQuestion === false || $idQuestion <= 0) {
        quiz_fail('Question invalide.', 400);
    }

    if (!array_key_exists('reponse', $body)) {
        quiz_fail('Réponse manquante.', 400);
    }
    $reponse = $body['reponse'];
    if ($reponse !== null && !is_bool($reponse)) {
        quiz_fail('Réponse invalide.', 400);
    }

    $pdo = quiz_pdo();
    $pdo->beginTransaction();

    try {
        $partie = quiz_partie_by_token($pdo, $token, true);
        $idPartie = (int) $partie['id_partie'];
        $ordre = quiz_partie_order($partie);
        $total = count($ordre);

        // --- Réponse déjà enregistrée : on renvoie le même verdict (retry réseau) ---
        $stmt = $pdo->prepare(
            'SELECT reponse_joueur, est_correcte, temps_reponse_ms
             FROM quiz_reponses WHERE id_partie = ? AND id_question = ? LIMIT 1'
        );
        $stmt->execute([$idPartie, $idQuestion]);
        $existante = $stmt->fetch();

        if ($existante) {
            $question = quiz_question_by_id($pdo, $idQuestion);
            $stats = quiz_partie_stats($pdo, $idPartie);
            $serie = quiz_partie_serie($pdo, $idPartie);
            $termine = $partie['statut'] === 'terminee';

            $pdo->commit();

            quiz_json([
                'ok' => true,
                'correct' => (int) $existante['est_correcte'] === 1,
                'bonne_reponse' => (int) $question['reponse'] === 1,
                'explication' => (string) $question['explication'],
                'timeout' => $existante['reponse_joueur'] === null,
                'deja_repondu' => true,
                'temps_reponse_ms' => (int) $existante['temps_reponse_ms'],
                'bonnes_reponses' => $stats['bonnes'],
                'serie' => $serie,
                'score_dix' => quiz_score_dix($stats['bonnes']),
                'termine' => $termine,
                'total' => $total,
            ]);
        }

        if ($partie['statut'] === 'terminee') {
            quiz_fail('Cette partie est déjà terminée.', 409);
        }

        $index = (int) $partie['index_courant'];
        if ($index >= $total) {
            quiz_fail('La partie est terminée.', 409);
        }

        // Impossible de répondre à une autre question que celle en cours :
        // cela bloque le saut de question et le rejeu d'une question passée.
        if ((int) $ordre[$index] !== (int) $idQuestion) {
            quiz_fail('Ce n’est pas la question en cours.', 409);
        }

        $debutMs = (int) $partie['question_debut_ms'];
        if ($debutMs <= 0) {
            quiz_fail('La question n’a pas encore démarré.', 409);
        }

        $question = quiz_question_by_id($pdo, (int) $idQuestion);
        $limiteMs = QUIZ_DUREE_SECONDES * 1000;
        $ecouleMs = max(0, quiz_now_ms() - $debutMs);
        $tempsEcoule = $reponse === null || $ecouleMs > ($limiteMs + QUIZ_GRACE_MS);

        $bonneReponse = (int) $question['reponse'] === 1;
        $correcte = !$tempsEcoule && $reponse === $bonneReponse;

        // Un temps écoulé compte la totalité du chrono ; une réponse rapide
        // garde son temps réel (utile pour départager les ex æquo).
        $tempsReponse = ($reponse === null || $tempsEcoule) ? $limiteMs : min($ecouleMs, $limiteMs);
        $reponseJoueur = $reponse === null ? null : ($reponse ? 1 : 0);

        $stmt = $pdo->prepare(
            'INSERT INTO quiz_reponses
               (id_partie, id_question, reponse_joueur, est_correcte, temps_reponse_ms, date_reponse)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bindValue(1, $idPartie, PDO::PARAM_INT);
        $stmt->bindValue(2, (int) $idQuestion, PDO::PARAM_INT);
        $stmt->bindValue(
            3,
            $reponseJoueur,
            $reponseJoueur === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $stmt->bindValue(4, $correcte ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(5, $tempsReponse, PDO::PARAM_INT);
        $stmt->bindValue(6, quiz_utc_now(), PDO::PARAM_STR);
        $stmt->execute();

        $stmt = $pdo->prepare(
            'UPDATE quiz_parties SET index_courant = ?, question_debut_ms = 0 WHERE id_partie = ?'
        );
        $stmt->execute([$index + 1, $idPartie]);

        $termine = ($index + 1) >= $total;
        if ($termine) {
            // Enregistre le score immédiatement : même si le joueur ferme
            // l'onglet, sa partie est déjà comptabilisée.
            quiz_finalize($pdo, $partie);
        }

        $stats = quiz_partie_stats($pdo, $idPartie);
        $serie = quiz_partie_serie($pdo, $idPartie);

        $pdo->commit();

        quiz_json([
            'ok' => true,
            'correct' => $correcte,
            'bonne_reponse' => $bonneReponse,
            'explication' => (string) $question['explication'],
            'timeout' => $reponse === null || $tempsEcoule,
            'deja_repondu' => false,
            'temps_reponse_ms' => $tempsReponse,
            'bonnes_reponses' => $stats['bonnes'],
            'serie' => $serie,
            'score_dix' => quiz_score_dix($stats['bonnes']),
            'termine' => $termine,
            'total' => $total,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
});
