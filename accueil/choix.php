<?php
/**
 * accueil/choix.php — première page du site (incluse par index.php à « / »).
 *
 * 1. La vidéo d'intro (celle de l'accueil IGL) se joue une fois par session ;
 *    « Passer » ou la fin de la vidéo dévoile l'écran suivant (js/main.js).
 * 2. « Choisis ta filière » : trois cartes, une par entrée de FILIERES.
 *    Si une filière a déjà été choisie sur cet appareil, on propose
 *    « Continuer en … » ou « Changer de filière ».
 *
 * ?choix=1 (retour depuis « Changer de filière ») : pas de vidéo.
 */

declare(strict_types=1);

$memo = espace_memorisee();
$avecIntro = !isset($_GET['choix']);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>DevSquad Hackathon — Choisis ta filière</title>
  <meta name="description" content="Hackathon des étudiants : choisis ta filière (IGL, AGRO ou MINE), relève les défis et grimpe au classement.">
  <meta name="theme-color" content="#0c0907">
  <link rel="icon" type="image/webp" href="<?= asset('assets/phoenix.webp') ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet">

  <?php if ($avecIntro): ?>
  <!-- Dans <head>, sans defer : prépare l'intro avant le premier affichage -->
  <script src="<?= asset('js/init.js') ?>"></script>
  <?php endif; ?>

  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/choix.css') ?>">
<?php chargement_tete(); ?>
</head>

<body class="choix-page">
  <?php chargement_ecran(null); ?>
  <?php if ($avecIntro): ?>
  <!-- ===== Intro vidéo (sans son) ===== -->
  <div class="intro" id="intro">
    <video class="intro__video" id="intro-video" src="<?= asset('assets/video2.mp4') ?>" muted playsinline preload="auto"
      aria-hidden="true"></video>
    <button class="intro__skip" id="intro-skip" type="button">Passer</button>
    <div class="intro__bar" id="intro-bar" aria-hidden="true"></div>
  </div>
  <?php endif; ?>

  <a class="skip-link" href="#filieres">Aller au choix de la filière</a>
  <div class="gridlines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>

  <main class="choix" id="main">
    <p class="choix__logo logo" aria-label="DevSquad Hackathon"><span>Dev</span><span>Squad</span></p>

    <h1 class="choix__titre">Choisis ta <em>filière</em></h1>
    <p class="choix__lead">Chaque filière a son espace : ses jeux, ses scores et son classement. Vise le sommet de la tienne.</p>

    <?php if ($memo !== null): ?>
      <div class="choix__memo" data-filiere="<?= e($memo) ?>">
        <a class="btn btn--primary choix__continuer" href="<?= e($memo) ?>/">Continuer en <?= e(filiere_nom($memo)) ?></a>
        <a class="btn btn--ghost" href="#filieres">Changer de filière</a>
      </div>
    <?php endif; ?>

    <ul class="choix__cartes" id="filieres" aria-label="Filières">
      <?php foreach (FILIERES as $code => $infos): ?>
        <li>
          <a class="carte-filiere" data-filiere="<?= e($code) ?>" href="<?= e($code) ?>/">
            <span class="carte-filiere__icone" aria-hidden="true">
              <img src="<?= e(asset($infos['icone'])) ?>" alt="" width="120" height="120">
            </span>
            <span class="carte-filiere__code"><?= e($infos['court']) ?></span>
            <span class="carte-filiere__nom"><?= e($infos['nom']) ?></span>
            <span class="carte-filiere__accroche">« <?= e($infos['accroche']) ?> »</span>
            <span class="carte-filiere__entrer">Entrer</span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </main>

  <script src="<?= asset('js/main.js') ?>" defer></script>
</body>

</html>
