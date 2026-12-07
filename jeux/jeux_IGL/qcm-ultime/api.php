<?php
/**
 * api.php — QCM Ultime : réglages du jeu, transmis au moteur commun.
 */

declare(strict_types=1);

require __DIR__ . '/../../../includes/epreuve.php';

epreuve_traiter([
    'nom' => 'QCM Ultime', // nom exact dans la table `jeux`
    'banque' => __DIR__ . '/questions.php',
    'nombre' => 10,
    'duree' => 7,      // secondes par question
    'pause' => 0.8,     // affichage de la correction, en secondes
    'points' => 1,      // par bonne réponse
    'vies' => null,
    'melanger' => true,
    'reveler' => false, // donner la bonne réponse après coup
    'reprise' => false, // reprendre après un rechargement de page
]);
