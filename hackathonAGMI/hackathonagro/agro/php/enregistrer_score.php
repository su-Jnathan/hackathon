<?php
declare(strict_types=1);

require_once __DIR__ . '/connexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
}

$idEtudiant = requireEtudiant();

try {
    $jeu = getJeu();
    $idJeu = $jeu['id_jeu'];

    // Le score n'est accepté qu'une fois, pour la partie ouverte par commencer_partie.php.
    if (($_SESSION['partie_en_cours'] ?? null) !== $idJeu) {
        jsonResponse(403, ['success' => false, 'message' => 'Aucune partie en cours (score déjà enregistré ou partie non démarrée).']);
    }
    $debut = (int) ($_SESSION['partie_debut'] ?? 0);
    unset($_SESSION['partie_en_cours'], $_SESSION['partie_debut']); // usage unique

    $input = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($input)) {
        jsonResponse(400, ['success' => false, 'message' => 'Données JSON invalides.']);
    }

    $points = filter_var($input['points_obtenus'] ?? null, FILTER_VALIDATE_INT);
    if ($points === false || $points === null || $points < 0 || $points > $jeu['points_max']) {
        jsonResponse(422, ['success' => false, 'message' => 'Le score doit être un entier entre 0 et ' . $jeu['points_max'] . '.']);
    }

    // Chaque jeu a son propre chrono ; la marge couvre le délai réseau de l'envoi.
    $dureeMax = $jeu['duree_secondes'] + MARGE_RESEAU_SECONDES;
    if ((time() - $debut) > $dureeMax) {
        jsonResponse(422, ['success' => false, 'message' => 'Temps de partie dépassé : score non enregistré.']);
    }

    // Impossible de marquer des points avant la durée minimale.
    if ($points > 0 && (time() - $debut) < DUREE_MIN_SECONDES) {
        jsonResponse(422, ['success' => false, 'message' => 'Score incohérent avec la durée de la partie.']);
    }

    $update = getPDO()->prepare(
        "UPDATE scores_jeux SET points_obtenus = :points, statut_partie = 'terminee', termine_le = CURRENT_TIMESTAMP WHERE id_etudiant = :e AND id_jeu = :j"
    );
    $update->execute(['points' => $points, 'e' => $idEtudiant, 'j' => $idJeu]);

    jsonResponse(200, ['success' => true, 'message' => 'Score enregistré.', 'points' => $points]);
} catch (PDOException $e) {
    error_log('Enregistrement score : ' . $e->getMessage());
    jsonResponse(500, ['success' => false, 'message' => 'Erreur du serveur lors de l’enregistrement du score.']);
}
