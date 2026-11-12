<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host = 'localhost';
$dbname = 'hackathon_uiya_l1';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['succes' => false, 'message' => 'Erreur de connexion à la base de données.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id_etudiant = isset($_GET['id_etudiant']) ? (int)$_GET['id_etudiant'] : 0;
    $id_jeu = isset($_GET['id_jeu']) ? (int)$_GET['id_jeu'] : 0;

    if ($id_etudiant > 0 && $id_jeu > 0) {
        $stmt = $pdo->prepare("SELECT points_obtenus, date_enregistrement FROM scores_jeux WHERE id_etudiant = :id_etudiant AND id_jeu = :id_jeu");
        $stmt->execute([':id_etudiant' => $id_etudiant, ':id_jeu' => $id_jeu]);
        $resultat = $stmt->fetch();

        if ($resultat) {
            echo json_encode(['deja_joue' => true, 'score' => $resultat['points_obtenus']]);
        } else {
            echo json_encode(['deja_joue' => false]);
        }
        exit;
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donnees = json_decode(file_get_contents('php://input'), true);

    $id_etudiant = isset($donnees['id_etudiant']) ? (int)$donnees['id_etudiant'] : 0;
    $id_jeu = isset($donnees['id_jeu']) ? (int)$donnees['id_jeu'] : 0;
    $points_obtenus = isset($donnees['points_obtenus']) ? (int)$donnees['points_obtenus'] : -1;

    if ($id_etudiant <= 0 || $id_jeu <= 0 || $points_obtenus < 0) {
        http_response_code(400);
        echo json_encode(['succes' => false, 'message' => 'Paramètres invalides.']);
        exit;
    }

    try {

        $stmtCheck = $pdo->prepare("SELECT id_score FROM scores_jeux WHERE id_etudiant = :id_etudiant AND id_jeu = :id_jeu");
        $stmtCheck->execute([':id_etudiant' => $id_etudiant, ':id_jeu' => $id_jeu]);

        if ($stmtCheck->fetch()) {
            echo json_encode([
                'succes' => false,
                'deja_joue' => true,
                'message' => 'Action interdite : vous avez déjà joué à ce jeu. Tentative unique autorisée.'
            ]);
            exit;
        }
        $stmtInsert = $pdo->prepare("INSERT INTO scores_jeux (id_etudiant, id_jeu, points_obtenus) VALUES (:id_etudiant, :id_jeu, :points)");
        $stmtInsert->execute([
            ':id_etudiant' => $id_etudiant,
            ':id_jeu' => $id_jeu,
            ':points' => $points_obtenus
        ]);

        echo json_encode([
            'succes' => true,
            'message' => 'Score enregistré avec succès. Épreuve verrouillée.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['succes' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
    }
}
