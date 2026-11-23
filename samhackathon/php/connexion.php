<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Base de données (voir db.sql) : adapte l'utilisateur / mot de passe à ton installation.
const DB_HOST = 'localhost';
const DB_NAME = 'hackathon_uiya_l1';
const DB_USER = 'root';
const DB_PASS = '';

// Nom du jeu dans la table `jeux` (inséré par db.sql). L'id est retrouvé automatiquement.
const NOM_JEU = 'QCM Ultime';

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

/** Retourne ['id_jeu' => int, 'points_max' => int] pour le jeu NOM_JEU. */
function getJeu(): array
{
    static $jeu = null;
    if ($jeu !== null) {
        return $jeu;
    }

    $stmt = getPDO()->prepare('SELECT id_jeu, points_max FROM jeux WHERE nom_jeu = :nom LIMIT 1');
    $stmt->execute(['nom' => NOM_JEU]);
    $row = $stmt->fetch();

    if (!$row) {
        jsonResponse(500, ['success' => false, 'message' => 'Jeu « ' . NOM_JEU . ' » introuvable dans la table jeux. Exécute db.sql.']);
    }

    $jeu = ['id_jeu' => (int) $row['id_jeu'], 'points_max' => (int) $row['points_max']];
    return $jeu;
}

/** Retourne l'id de l'étudiant connecté, ou répond 401. */
function requireEtudiant(): int
{
    $id = filter_var($_SESSION['id_etudiant'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        jsonResponse(401, ['success' => false, 'message' => 'Connecte-toi avec ton compte étudiant avant de jouer.']);
    }
    return $id;
}
