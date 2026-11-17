<?php
/**
 * POST /api/next.php
 * { "token": "..." }
 *
 * Renvoie la question en cours. Le serveur ne fait jamais avancer l'index :
 * seule une réponse validée par /api/answer.php passe à la question suivante.
 * Le chrono n'est pas réinitialisé si l'endpoint est rappelé.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

quiz_handle(static function (): void {
    quiz_require_post();
    $body = quiz_json_body();
    $token = quiz_token_from($body);

    $pdo = quiz_pdo();
    $pdo->beginTransaction();

    try {
        $partie = quiz_partie_by_token($pdo, $token, true);
        $idPartie = (int) $partie['id_partie'];
        $ordre = quiz_partie_order($partie);
        $total = count($ordre);

        if ($partie['statut'] === 'terminee') {
            $score = quiz_finalize($pdo, $partie);
            $pdo->commit();
            quiz_json([
                'ok' => true,
                'termine' => true,
                'total' => $total,
                'bonnes_reponses' => $score['bonnes'],
                'score_dix' => $score['score'],
                'serie' => 0,
            ]);
        }

        $index = (int) $partie['index_courant'];
        if ($index >= $total) {
            // Filet de sécurité : toutes les réponses existent mais le score
            // n'a pas encore été écrit (arrêt brutal, ancienne version...).
            $score = quiz_finalize($pdo, $partie);
            $pdo->commit();
            quiz_json([
                'ok' => true,
                'termine' => true,
                'total' => $total,
                'bonnes_reponses' => $score['bonnes'],
                'score_dix' => $score['score'],
                'serie' => 0,
            ]);
        }

        // Ne jamais redémarrer le chrono si la question a déjà été servie.
        $debutMs = (int) $partie['question_debut_ms'];
        if ($debutMs <= 0) {
            $debutMs = quiz_now_ms();
            $stmt = $pdo->prepare('UPDATE quiz_parties SET question_debut_ms = ? WHERE id_partie = ?');
            $stmt->execute([$debutMs, $idPartie]);
        }

        $question = quiz_question_by_id($pdo, (int) $ordre[$index]);
        $stats = quiz_partie_stats($pdo, $idPartie);

        $pdo->commit();

        quiz_json([
            'ok' => true,
            'termine' => false,
            'total' => $total,
            'bonnes_reponses' => $stats['bonnes'],
            'serie' => quiz_partie_serie($pdo, $idPartie),
            'score_dix' => quiz_score_dix($stats['bonnes']),
            'question' => quiz_question_payload($question, $index, $total, $debutMs),
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
});
