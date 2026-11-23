<?php
declare(strict_types=1);

require_once __DIR__ . '/connexion.php';

header('Cache-Control: no-store');

$idEtudiant = requireEtudiant();

try {
    $pdo = getPDO();
    $jeu = getJeu();
    $idJeu = $jeu['id_jeu'];

    // L'étudiant doit exister et ne pas être éliminé.
    $etu = $pdo->prepare('SELECT statut_competition FROM etudiants WHERE id_etudiant = :id');
    $etu->execute(['id' => $idEtudiant]);
    $etudiant = $etu->fetch();
    if (!$etudiant) {
        jsonResponse(404, ['success' => false, 'message' => 'Compte étudiant introuvable.']);
    }
    if ($etudiant['statut_competition'] === 'Elimine') {
        jsonResponse(403, ['success' => false, 'message' => 'Tu es éliminé de la compétition.']);
    }

    // A-t-il déjà joué ?
    $check = $pdo->prepare(
        'SELECT points_obtenus FROM scores_jeux WHERE id_etudiant = :e AND id_jeu = :j LIMIT 1'
    );
    $check->execute(['e' => $idEtudiant, 'j' => $idJeu]);
    $existing = $check->fetch();

    // GET : la page demande seulement si l'étudiant a déjà joué.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        jsonResponse(200, [
            'success'   => true,
            'deja_joue' => $existing !== false,
            'points'    => $existing !== false ? (int) $existing['points_obtenus'] : null,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
    }

    // POST : démarrer la partie.
    $dejaJoue = static function (?array $row): void {
        jsonResponse(409, [
            'success'   => false,
            'deja_joue' => true,
            'points'    => $row ? (int) $row['points_obtenus'] : null,
            'message'   => 'Tu as déjà joué : une seule partie par étudiant.',
        ]);
    };

    if ($existing !== false) {
        $dejaJoue($existing);
    }

    try {
        // La tentative est consommée tout de suite, avec 0 point.
        $insert = $pdo->prepare(
            'INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus) VALUES (:e, :j, 0)'
        );
        $insert->execute(['e' => $idEtudiant, 'j' => $idJeu]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000' && strpos($e->getMessage(), 'uq_etudiant_jeu') !== false) {
            $dejaJoue(null); // deux onglets en même temps
        }
        throw $e;
    }

    $_SESSION['partie_en_cours'] = $idJeu;
    $_SESSION['partie_debut'] = time();

    jsonResponse(200, ['success' => true]);
} catch (PDOException $e) {
    error_log('Début de partie : ' . $e->getMessage());
    jsonResponse(500, ['success' => false, 'message' => 'Erreur du serveur.']);
}
