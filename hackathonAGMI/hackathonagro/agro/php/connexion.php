<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Adapte l'utilisateur / mot de passe à ton installation.
const DB_HOST = 'localhost';
const DB_NAME = 'hackathon_uiya_l1';
const DB_USER = 'root';
const DB_PASS = '';

// Clé du jeu (paramètre ?jeu=) => nom dans la table `jeux` (voir jeux_agro.sql).
const JEUX_AGRO = [
    'quiz'     => 'Quiz Agro',
    'memory'   => 'Memory Cultures',
    'cycle'    => 'Cycle de culture',
    'parcelle' => 'Parcelle saine',
    'fouille'  => 'Récolte au champ',
];
const DUREE_MIN_SECONDES = 1;   // un score > 0 ne peut pas arriver avant ce délai
const DUREE_MAX_SECONDES = 15;  // le jeu dure 7 s : au-delà (marge réseau comprise), le score est refusé

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function jsonResponse(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Retourne ['id_jeu' => int, 'points_max' => int] pour le jeu demandé dans ?jeu=. */
function getJeu(): array
{
    static $jeu = null;
    if ($jeu !== null) {
        return $jeu;
    }
    $cle = (string) ($_GET['jeu'] ?? '');
    if (!isset(JEUX_AGRO[$cle])) {
        jsonResponse(400, ['success' => false, 'message' => 'Jeu inconnu.']);
    }
    $stmt = getPDO()->prepare('SELECT id_jeu, points_max FROM jeux WHERE nom_jeu = :nom LIMIT 1');
    $stmt->execute(['nom' => JEUX_AGRO[$cle]]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonResponse(500, ['success' => false, 'message' => 'Jeu « ' . JEUX_AGRO[$cle] . ' » introuvable dans la table jeux. Exécute jeux_agro.sql.']);
    }
    $jeu = ['id_jeu' => (int) $row['id_jeu'], 'points_max' => (int) $row['points_max']];
    return $jeu;
}

function requireEtudiant(): int
{
    $id = filter_var($_SESSION['id_etudiant'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        jsonResponse(401, ['success' => false, 'message' => 'Connecte-toi avec ton compte étudiant avant de jouer.']);
    }
    return $id;
}
