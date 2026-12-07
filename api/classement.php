<?php
/**
 * api/classement.php — classement complet au format JSON.
 *
 * Appelé en boucle par le tableau de bord pour se mettre à jour en direct,
 * sans recharger la page. Lecture seule. Réservé aux joueurs connectés :
 * chacun ne reçoit que le classement de sa filière.
 *
 *   GET api/classement.php → { ok, jeux[], joueurs[], stats{}, horodatage }
 */

declare(strict_types=1);

require __DIR__ . '/../includes/classement.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

try {
    // auth_etudiant() rafraîchit aussi la présence : tant que le tableau de
    // bord est ouvert, le joueur reste « en ligne ».
    $etudiant = auth_etudiant();
    if ($etudiant === null) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Connecte-toi pour voir le classement de ta filière.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $moi = (int) $etudiant['id_etudiant'];

    $donnees = classement_donnees($moi, (string) $etudiant['filiere']);
    $donnees['ok'] = true;
    $donnees['moi'] = $moi;

    // ?vue=… : réponse allégée, pour le rafraîchissement en direct.
    $vue = $_GET['vue'] ?? null;
    if ($vue === 'tous' || $vue === 'en_ligne') {
        $limite = isset($_GET['tout']) ? 0 : CLASSEMENT_LIMITE;
        $horodatage = $donnees['horodatage'];
        $reponse = [
            'ok' => true,
            'moi' => $moi,
            'jeux' => $donnees['jeux'],
            'joueurs' => array_values(array_filter($donnees['joueurs'], static fn (array $j): bool => $j['moi'])),
            'stats' => $donnees['stats'],
            'html' => [$vue => classement_lignes_html($donnees, $vue, $limite)],
        ];

        // Rien n'a changé depuis le dernier appel : pas de corps à renvoyer.
        $etag = '"' . md5((string) json_encode($reponse)) . '"';
        header('ETag: ' . $etag);
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            exit;
        }

        echo json_encode($reponse + ['horodatage' => $horodatage], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // Lignes déjà rendues par le serveur : le navigateur n'a qu'à remplacer
    // le <tbody>. Un seul gabarit, donc aucun risque de divergence.
    $donnees['html'] = [
        'tous' => classement_lignes_html($donnees, 'tous'),
        'en_ligne' => classement_lignes_html($donnees, 'en_ligne'),
    ];

    echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (PDOException $e) {
    error_log('[api/classement] ' . $e->getMessage());
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'message' => 'Classement indisponible : la base de données ne répond pas.',
    ], JSON_UNESCAPED_UNICODE);
}
