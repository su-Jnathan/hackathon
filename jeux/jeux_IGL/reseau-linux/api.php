<?php
/**
 * api.php — Quiz Réseau & Linux : réglages du jeu, transmis au moteur commun.
 */

declare(strict_types=1);

require __DIR__ . '/../../../includes/epreuve.php';

epreuve_traiter([
    'nom' => 'Quiz Réseau & Linux', // nom exact dans la table `jeux`
    'banque' => __DIR__ . '/questions.php',
    'nombre' => 10,
    'duree' => 15,      // secondes par question
    'pause' => 0.5,     // affichage de la correction, en secondes
    'points' => 2,      // par bonne réponse
    'vies' => null,
    'melanger' => true,
    'reveler' => true, // donner la bonne réponse après coup
    'reprise' => false, // reprendre après un rechargement de page
]);
