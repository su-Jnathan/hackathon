<?php
declare(strict_types=1);

// Session (cookie HACKUIYA) et base du site : le joueur connecté est reconnu ici.
require_once __DIR__ . '/../../../includes/auth.php';
auth_session();

// Clé du jeu (paramètre ?jeu=) => nom dans la table `jeux` (voir db/schema.sql).
const JEUX_MINE = [
    'quiz'    => 'Quiz Géologie',
    'memory'  => 'Memory Minéraux',
    'mohs'    => 'Échelle de Mohs',
    'grisou'  => 'Galerie Grisou',
    'fouille' => 'Fouille au filon',
];
const DUREE_MIN_SECONDES = 1; // un score > 0 ne peut pas arriver avant ce délai

function getPDO(): PDO
{
    return db();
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
    if (!isset(JEUX_MINE[$cle])) {
        jsonResponse(400, ['success' => false, 'message' => 'Jeu inconnu.']);
    }
    $stmt = getPDO()->prepare('SELECT id_jeu, points_max FROM jeux WHERE nom_jeu = :nom LIMIT 1');
    $stmt->execute(['nom' => JEUX_MINE[$cle]]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonResponse(500, ['success' => false, 'message' => 'Jeu « ' . JEUX_MINE[$cle] . ' » introuvable dans la table jeux. Importe db/schema.sql.']);
    }
    $jeu = ['id_jeu' => (int) $row['id_jeu'], 'points_max' => (int) $row['points_max']];
    return $jeu;
}

function requireEtudiant(): int
{
    $etudiant = auth_etudiant();
    if ($etudiant === null) {
        jsonResponse(401, ['success' => false, 'message' => 'Connecte-toi avec ton compte étudiant avant de jouer.']);
    }
    if (!auth_filiere_autorisee($etudiant)) {
        jsonResponse(403, ['success' => false, 'message' => auth_message_filiere($etudiant)]);
    }
    return (int) $etudiant['id_etudiant'];
}
