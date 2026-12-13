<?php
/**
 * api/surveillance-admin.php — liste de surveillance en direct (administrateurs).
 *
 * Appelé toutes les 30 secondes par js/admin-surveillance.js. Réservé à
 * l'organisateur (SURVEILLANCE['organisateur_email']).
 *
 *   GET api/surveillance-admin.php?filiere=igl&apres=ID
 *   → { ok, html, incidents, compte{vert,orange,rouge}, alertes[{id,joueur,nom,filiere,heure,motif}], derniere, horodatage }
 *
 * `alertes` : passages au rouge survenus après l'alerte n° `apres` ; la page
 * les annonce par une notification (et un son, si activé).
 */

declare(strict_types=1);

require __DIR__ . '/../includes/surveillance_admin.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function api_surv_admin_refus(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET') {
    header('Allow: GET');
    api_surv_admin_refus(405, 'Méthode non autorisée.');
}

try {
    $admin = auth_etudiant();
    if ($admin === null) {
        api_surv_admin_refus(401, 'Session expirée : reconnectez-vous.');
    }
    if (!surveillance_est_organisateur($admin)) {
        api_surv_admin_refus(403, 'Accès réservé à l’organisateur.');
    }

    $filiere = filiere_valide($_GET['filiere'] ?? null) ? (string) $_GET['filiere'] : null;
    $apres = filter_var($_GET['apres'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'default' => 0]]);

    $joueurs = surveillance_liste($filiere);
    $alertes = surveillance_alertes((int) $apres);
    $compte = array_count_values(array_column($joueurs, 'niveau')) + ['vert' => 0, 'orange' => 0, 'rouge' => 0];

    echo json_encode([
        'ok' => true,
        'html' => surveillance_lignes_html($joueurs),
        'incidents' => surveillance_incidents_html(surveillance_incidents_liste($filiere)),
        'compte' => $compte,
        'rouges_total' => surveillance_nombre_rouges(),
        'alertes' => $alertes,
        'derniere' => $alertes !== [] ? end($alertes)['id'] : (int) $apres,
        'horodatage' => gmdate('H:i:s'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (PDOException $e) {
    error_log('[api/surveillance-admin] ' . $e->getMessage());
    api_surv_admin_refus(503, 'Données indisponibles : la base ne répond pas.');
}
