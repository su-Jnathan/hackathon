<?php
/**
 * api/surveillance.php — le navigateur du joueur remonte ce qu'il observe.
 *
 * Appelé par js/surveillance.js : à chaque événement suspect et toutes les
 * 20 secondes (signe de vie), avec la file d'attente des événements non
 * encore envoyés si la connexion était tombée.
 *
 *   POST (JSON) {
 *     jeton,                                   // jeton CSRF de la page
 *     evenements: [{ type, timestamp, duree, details }],
 *     empreinte: { langue, ecran, fuseau },    // facultatif
 *     accuse: { alerte: bool, messages: [id] } // « J'ai compris »
 *   }
 *   → { ok, niveau, notes: [...], pause, fin }
 *
 * Le score de risque n'est JAMAIS renvoyé : seulement le niveau (vert,
 * orange, rouge) qui colore la mascotte, et ce qu'elle doit dire.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function api_surveillance_refus(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
    header('Allow: POST');
    api_surveillance_refus(405, 'Méthode non autorisée.');
}
if (!securite_meme_origine()) {
    api_surveillance_refus(403, 'Requête refusée.');
}

$corps = json_decode((string) file_get_contents('php://input', false, null, 0, 32768), true);
if (!is_array($corps)) {
    api_surveillance_refus(400, 'Requête illisible.');
}

try {
    $etudiant = auth_etudiant();
    if ($etudiant === null) {
        api_surveillance_refus(401, 'Session fermée : reconnectez-vous.');
    }
    if (!auth_jeton_valide($corps['jeton'] ?? null)) {
        api_surveillance_refus(403, 'Page expirée : rechargez-la.');
    }
    // Les administrateurs ne sont pas surveillés.
    if (($etudiant['role'] ?? 'joueur') === 'admin') {
        echo json_encode(['ok' => true, 'niveau' => 'vert', 'notes' => [], 'pause' => false]);
        exit;
    }

    $joueur = (int) $etudiant['id_etudiant'];

    // Événements : au plus 20 par envoi, et un plafond par joueur sur 5 minutes.
    $evenements = array_slice(is_array($corps['evenements'] ?? null) ? $corps['evenements'] : [], 0, 20);
    foreach ($evenements as $evenement) {
        if (!is_array($evenement)) {
            continue;
        }
        if (!limite_consommer('surveillance', (string) $joueur, SURVEILLANCE['limite_evenements'], SURVEILLANCE['limite_minutes'])) {
            break;
        }
        surveillance_evenement_client($joueur, $evenement);
    }

    if (is_array($corps['empreinte'] ?? null)) {
        surveillance_empreinte($joueur, $corps['empreinte']);
    }

    $accuse = is_array($corps['accuse'] ?? null) ? $corps['accuse'] : [];
    if ($accuse !== []) {
        surveillance_accuser($joueur, !empty($accuse['alerte']), is_array($accuse['messages'] ?? null) ? $accuse['messages'] : []);
    }

    $etat = surveillance_notifications($joueur);

    echo json_encode([
        'ok' => true,
        'niveau' => $etat['niveau'],
        'notes' => $etat['notes'],
        'pause' => (int) ($etudiant['en_pause'] ?? 0) === 1,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (PDOException $e) {
    error_log('[api/surveillance] ' . $e->getMessage());
    api_surveillance_refus(503, 'Service momentanément indisponible.');
}
