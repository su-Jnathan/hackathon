<?php
/**
 * api/admin.php — données de la page d'administration, au format JSON.
 *
 * Appelé en boucle par js/admin.js pour tenir la supervision à jour sans
 * recharger la page. Réservé aux administrateurs ; lecture seule.
 *
 *   GET api/admin.php → { ok, stats{}, horodatage, html{ enligne, tous, en_ligne, joues, bannis } }
 */

declare(strict_types=1);

require __DIR__ . '/../includes/admin.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function api_admin_refus(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET') {
    header('Allow: GET');
    api_admin_refus(405, 'Méthode non autorisée.');
}

try {
    $admin = auth_etudiant();

    if ($admin === null) {
        api_admin_refus(401, 'Session expirée : reconnectez-vous.');
    }
    if (($admin['role'] ?? 'joueur') !== 'admin') {
        api_admin_refus(403, 'Accès réservé aux administrateurs.');
    }

    $filiere = filiere_valide($_GET['filiere'] ?? null) ? (string) $_GET['filiere'] : (string) $admin['filiere'];
    $donnees = admin_donnees((int) $admin['id_etudiant'], $filiere);
    $jeton = auth_jeton();

    $html = ['enligne' => admin_enligne_html($donnees)];
    // ?vue=… : une seule liste, pour alléger le rafraîchissement.
    $filtres = ['tous', 'en_ligne', 'joues', 'bannis'];
    if (in_array($_GET['vue'] ?? null, $filtres, true)) {
        $filtres = [$_GET['vue']];
    }
    foreach ($filtres as $filtre) {
        $html[$filtre] = admin_lignes_html($donnees, $filtre, $jeton);
    }

    echo json_encode([
        'ok' => true,
        'stats' => $donnees['stats'],
        'horodatage' => $donnees['horodatage'],
        'html' => $html,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (PDOException $e) {
    error_log('[api/admin] ' . $e->getMessage());
    api_admin_refus(503, 'Données indisponibles : la base ne répond pas.');
}
