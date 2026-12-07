<?php
/**
 * api.php — Chasseur de bugs C : réglages du jeu, transmis au moteur commun.
 */

declare(strict_types=1);

require __DIR__ . '/../../../includes/epreuve.php';

epreuve_traiter([
    'nom' => 'Chasseur de bugs C', // nom exact dans la table `jeux`
    'banque' => __DIR__ . '/questions.php',
    'nombre' => 10,
    'duree' => 25,      // secondes par question
    'pause' => 0.0,     // affichage de la correction, en secondes
    'points' => 1,      // par bonne réponse
    'vies' => 3,
    'melanger' => false,
    'reveler' => false, // donner la bonne réponse après coup
    'reprise' => true, // reprendre après un rechargement de page
]);
