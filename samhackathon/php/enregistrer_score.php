<?php
declare(strict_types=1);

require_once __DIR__ . '/connexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
}

// L'identifiant doit être défini par le PHP de connexion de l'étudiant.
$idEtudiant = filter_var($_SESSION['id_etudiant'] ?? null, FILTER_VALIDATE_INT);
if (!$idEtudiant || $idEtudiant < 1) {
    jsonResponse(401, ['success' => false, 'message' => 'Connecte-toi avec ton compte étudiant avant de jouer.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$points = filter_var($input['points_obtenus'] ?? null, FILTER_VALIDATE_INT);
if ($points === false || $points < 0 || $points > 100) {
    jsonResponse(422, ['success' => false, 'message' => 'Le score doit être un nombre entier compris entre 0 et 100.']);
}

try {
    $pdo = getPDO();

    // Vérifie que l'étudiant et le jeu existent déjà, sans modifier la base.
    $checkStudent = $pdo->prepare('SELECT id_etudiant FROM etudiants WHERE id_etudiant = :id');
    $checkStudent->execute(['id' => $idEtudiant]);
    if (!$checkStudent->fetch()) {
        jsonResponse(404, ['success' => false, 'message' => 'Compte étudiant introuvable.']);
    }

    $checkGame = $pdo->prepare('SELECT id_jeu FROM jeux WHERE id_jeu = :id');
    $checkGame->execute(['id' => ID_JEU]);
    if (!$checkGame->fetch()) {
        jsonResponse(404, ['success' => false, 'message' => 'Jeu introuvable : vérifie la valeur ID_JEU dans php/config.php.']);
    }

    // Seule opération sur la base : ajout d'une ligne dans la table existante.
    $insert = $pdo->prepare(
        'INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus)
         VALUES (:id_etudiant, :id_jeu, :points)'
    );
    $insert->execute([
        'id_etudiant' => $idEtudiant,
        'id_jeu' => ID_JEU,
        'points' => $points,
    ]);

    jsonResponse(200, ['success' => true, 'message' => 'Score enregistré dans la base de données.', 'points' => $points]);
} catch (PDOException $e) {
    error_log('Enregistrement score : ' . $e->getMessage());
    jsonResponse(500, ['success' => false, 'message' => 'Erreur du serveur lors de l’enregistrement du score.']);
}
