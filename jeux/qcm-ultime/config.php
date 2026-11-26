<?php
/**
 * config.php — réglages du jeu « QCM Ultime ».
 *
 * La connexion MySQL et la session viennent du socle commun du projet
 * (includes/db.php et includes/auth.php). Ce fichier ne contient donc
 * plus d'identifiants de base : uniquement ce qui est propre au jeu.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

// Nom du jeu dans la table `jeux` (créé par db/schema.sql). L'id est retrouvé automatiquement.
const NOM_JEU = 'QCM Ultime';

auth_session();

/** Connexion PDO partagée avec le reste du projet. */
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

/** Retourne ['id_jeu' => int, 'points_max' => int] pour le jeu NOM_JEU. */
function getJeu(): array
{
    static $jeu = null;
    if ($jeu !== null) {
        return $jeu;
    }

    $row = jeu_par_nom(NOM_JEU);
    if (!$row) {
        jsonResponse(500, [
            'success' => false,
            'message' => 'Jeu « ' . NOM_JEU . ' » introuvable dans la table jeux. Importe db/schema.sql.',
        ]);
    }

    $jeu = ['id_jeu' => (int) $row['id_jeu'], 'points_max' => (int) $row['points_max']];
    return $jeu;
}

/** Retourne l'id de l'étudiant connecté, ou répond 401. */
function requireEtudiant(): int
{
    $id = auth_id();
    if ($id === null) {
        jsonResponse(401, ['success' => false, 'message' => 'Connecte-toi avec ton compte étudiant avant de jouer.']);
    }

    return $id;
}
