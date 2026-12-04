<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
app_start_session();

const DUREE_MIN_SECONDES = 1;
const MARGE_RESEAU_SECONDES = 15;

function getPDO(): PDO
{
    return app_db();
}

function jsonResponse(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Retourne les informations du jeu demandé dans ?jeu=. */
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

    $config = JEUX_AGRO[$cle];
    $stmt = getPDO()->prepare('SELECT id_jeu, points_max FROM jeux WHERE nom_jeu = :nom LIMIT 1');
    $stmt->execute(['nom' => $config['nom']]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonResponse(500, ['success' => false, 'message' => 'Ce jeu n’est pas encore installé dans la base. Exécute jeux_agro.sql.']);
    }

    $jeu = [
        'cle' => $cle,
        'id_jeu' => (int) $row['id_jeu'],
        'points_max' => (int) $row['points_max'],
        'duree_secondes' => (int) $config['duree_secondes'],
    ];
    return $jeu;
}

function requireEtudiant(): int
{
    $id = filter_var($_SESSION['id_etudiant'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        jsonResponse(401, ['success' => false, 'message' => 'Connecte-toi avec ton compte étudiant avant de jouer.']);
    }
    return (int) $id;
}
