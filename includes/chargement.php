<?php
/**
 * includes/chargement.php — écran de chargement commun à toutes les pages.
 *
 * Plein écran, la vidéo du phénix au centre (assets/video2.mp4) et le texte
 * « Chargement… ». Il disparaît en fondu une fois la page entièrement
 * chargée (window.onload), après au moins 1 seconde, et au plus tard au
 * bout de 8 secondes (js/chargement.js ; css/chargement.css en secours).
 *
 * Utilisation, dans chaque gabarit :
 *     <head> … <?php chargement_tete($racine); ?> </head>
 *     <body> <?php chargement_ecran($filiere, $racine); ?> …
 *
 * $filiere : 'igl', 'agro', 'mine' → fond aux couleurs de la filière ;
 *            null → fond neutre (intro et choix de la filière).
 * $racine  : chemin vers la racine du site depuis la page ('' ou '../../').
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Feuille de style et script de l'écran (à placer dans <head>). */
function chargement_tete(string $racine = ''): void
{
    ?>
  <link rel="stylesheet" href="<?= e(asset($racine . 'css/chargement.css')) ?>">
  <script src="<?= e(asset($racine . 'js/chargement.js')) ?>" defer></script>
  <noscript><style>.chargement { display: none !important; }</style></noscript>
<?php
}

/** L'écran lui-même (à placer juste après <body>). */
function chargement_ecran(?string $filiere, string $racine = ''): void
{
    $theme = $filiere !== null && filiere_valide($filiere) ? $filiere : 'neutre';
    ?>
  <div class="chargement" id="chargement" data-theme="<?= e($theme) ?>" role="status" aria-live="polite">
    <video class="chargement__video" src="<?= e($racine . 'assets/video2.mp4') ?>"
      autoplay muted loop playsinline preload="auto" aria-hidden="true"></video>
    <p class="chargement__texte">Chargement…</p>
  </div>
<?php
}
