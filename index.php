<?php
/**
 * index.php — porte d'entrée du site.
 *
 *   /            → vidéo d'intro, puis « Choisis ta filière » (accueil/choix.php)
 *   /igl/        → page d'accueil de la filière (accueil/igl.php, agro.php, mine.php)
 *
 * Les adresses /igl/…, /agro/… et /mine/… arrivent ici par le .htaccess.
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';

$filiere = filiere_courante();

if ($filiere === null) {
    require __DIR__ . '/accueil/choix.php';
    exit;
}

// « /agro » sans barre finale : les liens relatifs de la page sortiraient de l'espace.
$chemin = espace_chemin();
if (substr($chemin, -1) !== '/' && substr($chemin, -4) !== '.php') {
    header('Location: ' . espace_url($filiere), true, 301);
    exit;
}

// Étudiant connecté d'une autre filière : renvoyé vers son propre accueil.
espace_exiger();

require __DIR__ . '/accueil/' . $filiere . '.php';
