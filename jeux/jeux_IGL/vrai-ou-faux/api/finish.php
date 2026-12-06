<?php
/**
 * POST /api/finish.php
 * { "token": "..." }
 *
 * Clôture la partie (ou récupère une partie déjà clôturée), calcule le score
 * à partir des réponses enregistrées et renvoie le récapitulatif complet.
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

        if ($total !== QUIZ_NB_QUESTIONS) {
            throw new RuntimeException('Nombre de questions incohérent.');
        }

        $score = quiz_finalize($pdo, $partie);

        $stmt = $pdo->prepare('SELECT nom, filiere FROM etudiants WHERE id_etudiant = ? LIMIT 1');
        $stmt->execute([(int) $partie['id_etudiant']]);
        $joueur = $stmt->fetch() ?: ['nom' => 'Joueur', 'filiere' => QUIZ_FILIERE_DEFAUT];

        // Toutes les questions de la partie, dans l'ordre exact.
        $placeholders = implode(',', array_fill(0, count($ordre), '?'));
        $stmt = $pdo->prepare(
            "SELECT id_question, enonce, reponse, explication, difficulte, theme
             FROM quiz_questions WHERE id_question IN ($placeholders)"
        );
        $stmt->execute($ordre);
        $questions = [];
        foreach ($stmt->fetchAll() as $row) {
            $questions[(int) $row['id_question']] = $row;
        }

        $stmt = $pdo->prepare(
            'SELECT id_question, reponse_joueur, est_correcte, temps_reponse_ms
             FROM quiz_reponses WHERE id_partie = ?'
        );
        $stmt->execute([$idPartie]);
        $reponses = [];
        foreach ($stmt->fetchAll() as $row) {
            $reponses[(int) $row['id_question']] = $row;
        }

        $recap = [];
        foreach ($ordre as $position => $idQuestion) {
            if (!isset($questions[$idQuestion], $reponses[$idQuestion])) {
                throw new RuntimeException('Récapitulatif incomplet.');
            }
            $q = $questions[$idQuestion];
            $r = $reponses[$idQuestion];
            $reponseJoueur = $r['reponse_joueur'] === null ? null : ((int) $r['reponse_joueur'] === 1);

            $recap[] = [
                'numero' => $position + 1,
                'id' => $idQuestion,
                'enonce' => (string) $q['enonce'],
                'theme' => (string) $q['theme'],
                'difficulte' => (string) $q['difficulte'],
                'reponse_joueur' => $reponseJoueur,
                'bonne_reponse' => (int) $q['reponse'] === 1,
                'correct' => (int) $r['est_correcte'] === 1,
                'timeout' => $reponseJoueur === null,
                'temps_reponse_ms' => (int) $r['temps_reponse_ms'],
                'explication' => (string) $q['explication'],
            ];
        }

        $pdo->commit();

        quiz_json([
            'ok' => true,
            'pseudo' => (string) $joueur['nom'],
            'filiere' => (string) $joueur['filiere'],
            'score_dix' => $score['score'],
            'bonnes_reponses' => $score['bonnes'],
            'total' => $total,
            'score_max' => QUIZ_SCORE_MAX,
            'temps_total_ms' => $score['temps'],
            'recap' => $recap,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
});
