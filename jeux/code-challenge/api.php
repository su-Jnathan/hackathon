<?php
/**
 * api.php — serveur du jeu « Code Challenge Evolution ».
 * Actions (en POST) : demarrer | question | repondre | evenement
 *
 * Principe : le navigateur ne connaît ni les bonnes réponses ni l'heure de référence.
 * Le serveur envoie une question à la fois, chronomètre, corrige et enregistre.
 */
require __DIR__ . '/config.php';
ini_set('display_errors', '0'); // un avertissement PHP corromprait la réponse JSON

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondre_json(['erreur' => 'Méthode non autorisée'], 405);
}
if (!securite_meme_origine()) {
    securite_journal('origine refusée', ['api' => 'code-challenge']);
    repondre_json(['erreur' => 'Requête refusée'], 403);
}
$etudiant = exiger_etudiant();
$id       = (int)$etudiant['id_etudiant'];
$entree   = json_decode(file_get_contents('php://input'), true) ?: [];

try {
    switch ($_GET['action'] ?? '') {
        case 'demarrer':  avec_reprise('action_demarrer', $id);            break;
        case 'question':  avec_reprise('action_question', $id);            break;
        case 'repondre':  avec_reprise('action_repondre', $id, $entree);   break;
        case 'evenement': avec_reprise('action_evenement', $id, $entree);  break;
        default: repondre_json(['erreur' => 'Action inconnue'], 400);
    }
} catch (Throwable $e) {
    if (pdo()->inTransaction()) {
        pdo()->rollBack();
    }
    if ($e instanceof PDOException && $e->getCode() === '23000') { // doublon (déjà répondu / déjà démarré)
        repondre_json(['erreur' => 'Action déjà enregistrée'], 409);
    }
    error_log('[code_challenge] ' . $e->getMessage());
    repondre_json(['erreur' => 'Erreur serveur'], 500);
}

/* ===================== ACTIONS ===================== */

/** Crée la tentative de l'étudiant, ou la reprend si elle est en cours. */
function action_demarrer(int $id)
{
    $pdo = pdo();
    $t = lire_tentative($pdo, $id);
    if ($t) {
        if ($t['statut'] !== 'en_cours') {
            repondre_json(['erreur' => 'Vous avez déjà passé cette épreuve'], 409);
        }
        // Reprise après coupure : le retour est noté et compte comme une sortie de page
        $pdo->beginTransaction();
        $t = lire_tentative($pdo, $id, true);
        journaliser($pdo, $t, 'reprise', null);
        if (compter_sorties($pdo, (int)$t['id_tentative']) >= SORTIES_MAX) {
            finaliser($pdo, $t);
        }
        $pdo->commit();
        repondre_json(['ok' => true, 'reprise' => true]);
    }
    verifier_fenetre($pdo); // ouverture / fermeture, seulement pour une nouvelle tentative
    $pdo->prepare('INSERT INTO cc_tentatives (id_etudiant) VALUES (?)')->execute([$id]); // UNIQUE : un seul départ
    repondre_json(['ok' => true, 'reprise' => false]);
}

/** Envoie la question en cours (sans les réponses) et lance le chrono serveur. */
function action_question(int $id)
{
    $pdo = pdo();
    $pdo->beginTransaction();
    $t = lire_tentative($pdo, $id, true); // verrouille la ligne pendant le traitement
    if (!$t) {
        repondre_json(['erreur' => "Aucune tentative : démarrez d'abord"], 404);
    }
    while ($t['statut'] === 'en_cours') {
        if ((int)$t['question_courante'] > NB_QUESTIONS) {
            finaliser($pdo, $t);
            break;
        }
        $q = lire_question($pdo, (int)$t['question_courante']);
        if ($t['debut_question'] === null) { // 1re fois : le chrono démarre maintenant, côté serveur
            $pdo->prepare('UPDATE cc_tentatives SET debut_question = NOW(3) WHERE id_tentative = ?')->execute([$t['id_tentative']]);
            $reste = (int)$q['temps_s'];
        } else {                             // reprise : on tient compte du temps déjà écoulé
            $reste = (int)ceil($q['temps_s'] - secondes_ecoulees($pdo, $t));
        }
        if ($reste > 0) {
            $pdo->commit();
            repondre_json([
                'fini' => false, 'numero' => (int)$q['rang'], 'total' => NB_QUESTIONS,
                'consigne' => $q['consigne'], 'code' => explode("\n", $q['code']),
                'nb_trous' => (int)$q['nb_trous'], 'temps' => $reste,
            ]);
        }
        // Temps écoulé pendant l'absence : réponse vide = 0 point, question suivante
        enregistrer_reponse($pdo, $t, $q, false, (float)$q['temps_s'], '');
        avancer($pdo, $t);
        $t = lire_tentative($pdo, $id, true);
    }
    $pdo->commit();
    repondre_json(['fini' => true, 'resultat' => resultat_final($pdo, lire_tentative($pdo, $id))]);
}

/** Reçoit les saisies, vérifie le délai côté serveur, corrige et enregistre. */
function action_repondre(int $id, array $entree)
{
    $pdo = pdo();
    $saisies = array_map('strval', array_slice((array)($entree['saisies'] ?? []), 0, 10));
    $pdo->beginTransaction();
    $t = lire_tentative($pdo, $id, true);
    if (!$t || $t['statut'] !== 'en_cours' || $t['debut_question'] === null) {
        repondre_json(['erreur' => 'Aucune question en cours'], 409);
    }
    $q = lire_question($pdo, (int)$t['question_courante']);
    $ecoule = secondes_ecoulees($pdo, $t);
    if ($ecoule > $q['temps_s'] + TOLERANCE_S) { // hors délai : 0 point
        $correcte = false;
        $temps = (float)$q['temps_s'];
        $saisies = [];
    } else {
        $correcte = verifier_reponse($q, $saisies);
        $temps = min($ecoule, (float)$q['temps_s']);
    }
    enregistrer_reponse($pdo, $t, $q, $correcte, $temps, implode('|', $saisies));
    avancer($pdo, $t);

    $sortie = ['ok' => true, 'fini' => false];
    if (RETOUR_IMMEDIAT) {
        $sortie['correcte'] = $correcte;
    }
    $t = lire_tentative($pdo, $id, true);
    if ((int)$t['question_courante'] > NB_QUESTIONS) { // c'était la dernière question
        $sortie['fini'] = true;
        $sortie['resultat'] = finaliser($pdo, $t);
    }
    $pdo->commit();
    repondre_json($sortie);
}

/** Note une sortie de page ; à la 3e, la tentative est terminée et marquée « à vérifier ». */
function action_evenement(int $id, array $entree)
{
    $pdo = pdo();
    $pdo->beginTransaction();
    $t = lire_tentative($pdo, $id, true);
    if (!$t) {
        repondre_json(['erreur' => 'Aucune tentative'], 404);
    }
    if ($t['statut'] !== 'en_cours') { // déjà terminée : on renvoie simplement le résultat
        $pdo->commit();
        repondre_json(['fini' => true, 'sorties' => compter_sorties($pdo, (int)$t['id_tentative']), 'resultat' => resultat_final($pdo, $t)]);
    }
    $absence = max(0.0, min(3600.0, (float)($entree['absence_s'] ?? 0)));
    journaliser($pdo, $t, 'sortie_page', $absence);
    $sorties = compter_sorties($pdo, (int)$t['id_tentative']);
    $sortie = ['fini' => false, 'sorties' => $sorties];
    if ($sorties >= SORTIES_MAX) {
        $sortie['fini'] = true;
        $sortie['resultat'] = finaliser($pdo, $t);
    }
    $pdo->commit();
    repondre_json($sortie);
}

/* ===================== OUTILS ===================== */

/** Tentative de l'étudiant ; $verrou = true verrouille la ligne (FOR UPDATE) dans une transaction. */
function lire_tentative(PDO $pdo, int $idEtudiant, bool $verrou = false)
{
    $req = $pdo->prepare('SELECT * FROM cc_tentatives WHERE id_etudiant = ?' . ($verrou ? ' FOR UPDATE' : ''));
    $req->execute([$idEtudiant]);
    return $req->fetch() ?: null;
}

/** Question validée de la position donnée. */
function lire_question(PDO $pdo, int $rang): array
{
    $req = $pdo->prepare("SELECT * FROM cc_questions WHERE rang = ? AND statut = 'valide' ORDER BY id_question LIMIT 1");
    $req->execute([$rang]);
    $q = $req->fetch();
    if (!$q) {
        throw new RuntimeException("Question $rang introuvable ou non validée");
    }
    return $q;
}

/** Secondes écoulées depuis l'envoi de la question (horloge de la base, donc fiable). */
function secondes_ecoulees(PDO $pdo, array $t): float
{
    $req = $pdo->prepare('SELECT TIMESTAMPDIFF(MICROSECOND, debut_question, NOW(3)) / 1000000 FROM cc_tentatives WHERE id_tentative = ?');
    $req->execute([$t['id_tentative']]);
    return (float)$req->fetchColumn();
}

/** Vrai si chaque trou contient une des réponses acceptées (casse et espaces ignorés). */
function verifier_reponse(array $q, array $saisies): bool
{
    foreach (json_decode($q['reponses'], true) as $k => $acceptees) {
        if (!in_array(normaliser($saisies[$k] ?? ''), array_map('normaliser', $acceptees), true)) {
            return false; // tout ou rien : un seul trou faux = 0 point
        }
    }
    return true;
}

/** Enregistre la réponse (UNIQUE sur tentative + question : pas de double envoi). */
function enregistrer_reponse(PDO $pdo, array $t, array $q, bool $correcte, float $temps, string $saisies)
{
    $pdo->prepare('INSERT INTO cc_reponses (id_tentative, id_question, saisies, correcte, temps_s) VALUES (?, ?, ?, ?, ?)')
        ->execute([$t['id_tentative'], $q['id_question'], (preg_match('/^.{0,255}/su', $saisies, $m) ? $m[0] : ''), (int)$correcte, round($temps, 2)]);
}

/** Passe à la question suivante (le chrono sera relancé à son envoi). */
function avancer(PDO $pdo, array $t)
{
    $pdo->prepare('UPDATE cc_tentatives SET question_courante = question_courante + 1, debut_question = NULL WHERE id_tentative = ?')
        ->execute([$t['id_tentative']]);
}

/** Ajoute une ligne au journal anti-triche. */
function journaliser(PDO $pdo, array $t, string $type, $absence)
{
    $rang = compter_sorties($pdo, (int)$t['id_tentative']) + 1;
    $pdo->prepare('INSERT INTO cc_evenements (id_tentative, type_evenement, question, rang, absence_s) VALUES (?, ?, ?, ?, ?)')
        ->execute([$t['id_tentative'], $type, $t['question_courante'], $rang, $absence]);
}

/** Nombre de sorties de page (les reprises comptent comme des sorties). */
function compter_sorties(PDO $pdo, int $idTentative): int
{
    $req = $pdo->prepare("SELECT COUNT(*) FROM cc_evenements WHERE id_tentative = ? AND type_evenement IN ('sortie_page', 'reprise')");
    $req->execute([$idTentative]);
    return (int)$req->fetchColumn();
}

/** Refuse un nouveau départ hors de la fenêtre définie dans cc_config. */
function verifier_fenetre(PDO $pdo)
{
    if (MODE_DEV) {
        return;
    }
    $c = $pdo->query('SELECT ouverture, fermeture, NOW() AS maintenant FROM cc_config WHERE id = 1')->fetch();
    if (!$c) {
        repondre_json(['erreur' => "L'épreuve n'est pas configurée"], 403);
    }
    if ($c['maintenant'] < $c['ouverture']) {
        repondre_json(['erreur' => "L'épreuve n'est pas encore ouverte"], 403);
    }
    if ($c['maintenant'] > $c['fermeture']) {
        repondre_json(['erreur' => "L'épreuve est terminée"], 403);
    }
}

/** Calcule score et départage, ferme la tentative et écrit le score dans scores_jeux. */
function finaliser(PDO $pdo, array $t): array
{
    $idT = (int)$t['id_tentative'];
    $req = $pdo->prepare('SELECT COALESCE(SUM(r.correcte), 0) AS score,
                                 COALESCE(SUM(r.correcte AND q.rang >= 8), 0) AS bonnes_8_10,
                                 COALESCE(SUM(CASE WHEN r.correcte = 1 THEN r.temps_s END), 0) AS temps_bonnes,
                                 COALESCE(SUM(r.temps_s), 0) AS temps_total
                          FROM cc_reponses r JOIN cc_questions q ON q.id_question = r.id_question
                          WHERE r.id_tentative = ?');
    $req->execute([$idT]);
    $s = $req->fetch();

    $sorties = compter_sorties($pdo, $idT);
    $statut = $sorties >= SORTIES_MAX ? 'a_verifier' : ($sorties >= 2 ? 'suspect' : 'termine');

    $pdo->prepare('UPDATE cc_tentatives SET fin = NOW(), score = ?, bonnes_8_10 = ?, temps_bonnes = ?, temps_total = ?, statut = ? WHERE id_tentative = ?')
        ->execute([$s['score'], $s['bonnes_8_10'], $s['temps_bonnes'], $s['temps_total'], $statut, $idT]);

    // Score officiel sur 10 (le déclencheur de la base refuse un 2e score pour ce jeu)
    $idJeu = $pdo->prepare('SELECT id_jeu FROM jeux WHERE nom_jeu = ?');
    $idJeu->execute([NOM_JEU]);
    $idJeu = $idJeu->fetchColumn();
    if ($idJeu === false) {
        throw new RuntimeException('Jeu « ' . NOM_JEU . ' » introuvable dans la table jeux');
    }
    $pdo->prepare('INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus) VALUES (?, ?, ?)')
        ->execute([$t['id_etudiant'], $idJeu, $s['score']]);

    return resultat_final($pdo, lire_tentative($pdo, (int)$t['id_etudiant']));
}

/** Résultat envoyé au navigateur une fois l'épreuve terminée. */
function resultat_final(PDO $pdo, array $t): array
{
    $req = $pdo->prepare('SELECT q.rang AS n, r.correcte, r.temps_s FROM cc_reponses r
                          JOIN cc_questions q ON q.id_question = r.id_question WHERE r.id_tentative = ? ORDER BY q.rang');
    $req->execute([$t['id_tentative']]);
    $details = array_map(fn($x) => ['n' => (int)$x['n'], 'correcte' => (bool)$x['correcte'], 'temps' => (float)$x['temps_s']], $req->fetchAll());
    return [
        'score' => (int)$t['score'], 'scoreMax' => NB_QUESTIONS, 'tempsTotal' => (float)$t['temps_total'],
        'statut' => $t['statut'], 'sorties' => compter_sorties($pdo, (int)$t['id_tentative']), 'details' => $details,
    ];
}
