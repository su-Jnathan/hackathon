<?php
/**
 * accueil/choix.php — première page du site (incluse par index.php à « / »).
 *
 * 1. La vidéo d'intro se joue une fois par session ; « Passer » ou la fin
 *    de la vidéo dévoile l'écran suivant (js/main.js).
 * 2. « Choisis ta filière » : une frise de cartes en parallélogramme, en
 *    zigzag (image en haut, puis en bas, puis en haut…). Une carte par
 *    entrée du tableau FILIERES (includes/db.php) : en ajouter une là-bas
 *    l'ajoute ici, sans toucher à ce fichier.
 *    Si une filière a déjà été choisie sur cet appareil, on propose aussi
 *    « Continuer en … ».
 *
 * ?choix=1 (retour depuis « Changer de filière ») : pas de vidéo.
 */

declare(strict_types=1);

$memo = espace_memorisee();
$avecIntro = !isset($_GET['choix']);

/**
 * Cartes à afficher, préparées depuis FILIERES.
 * Photo : celle de FILIERES['…']['photo'] si le fichier existe ; sinon,
 * provisoirement, l'emblème de la filière (phénix, pousse, cristaux).
 */
/**
 * srcset d'une image matricielle : si une version légère « nom-420.ext »
 * existe à côté (assets/phoenix-420.webp), le téléphone la charge à la place
 * de la grande. Les SVG n'en ont pas besoin.
 */
function srcset_leger(string $chemin): string
{
    $leger = preg_replace('/\.(webp|jpe?g|png)$/i', '-420.$1', $chemin);
    if ($leger === $chemin || !is_file(dirname(__DIR__) . '/' . $leger)) {
        return '';
    }
    [$largeur] = getimagesize(dirname(__DIR__) . '/' . $chemin) ?: [0];
    return asset($leger) . ' 420w' . ($largeur > 420 ? ', ' . asset($chemin) . ' ' . $largeur . 'w' : '');
}

$cartes = [];
foreach (FILIERES as $slug => $infos) {
    $photo = (string) ($infos['photo'] ?? '');
    $aPhoto = $photo !== '' && is_file(dirname(__DIR__) . '/' . $photo);
    $cartes[] = [
        'slug' => $slug,
        'nom' => $infos['court'],
        'complet' => $infos['nom'],
        'description' => $infos['description'] ?? $infos['accroche'],
        'image' => $aPhoto ? $photo : $infos['icone'],
        'photo' => $aPhoto,
        'embleme' => $infos['icone'],
        'accent' => $infos['accent'] ?? '#8CC63F',
        'srcset' => srcset_leger($aPhoto ? $photo : $infos['icone']),
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hackathon UIYA — Choisis ta filière</title>
  <meta name="description" content="Hackathon UIYA : choisis ta filière, relève les défis seul pendant 24 heures et grimpe au classement.">
  <meta name="theme-color" content="#282828">
  <link rel="icon" type="image/webp" href="<?= asset('assets/phoenix.webp') ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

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

  <main class="choix" id="main">
    <!-- ===== En-tête : titre et sous-titre, en haut à gauche ===== -->
    <header class="choix__tete">
      <h1 class="choix__titre">Choisis ta filière</h1>
      <p class="choix__lead">Chaque filière a son espace, ses jeux et son classement. 24 heures, toi seul : vise le sommet de la tienne.</p>
      <?php if ($memo !== null): ?>
        <p class="choix__memo" style="--accent: <?= e(filiere_info($memo, 'accent')) ?>">
          Dernière filière choisie :
          <a href="<?= e($memo) ?>/">continuer en <?= e(filiere_nom($memo)) ?></a>
        </p>
      <?php endif; ?>
    </header>

    <!-- ===== La frise : cartes en parallélogramme, en zigzag ===== -->
    <ul class="frise<?= count($cartes) > 4 ? ' frise--defile' : '' ?>" id="filieres" aria-label="Filières en compétition"
      style="--n: <?= count($cartes) ?>">
      <?php foreach ($cartes as $i => $carte): ?>
        <?php $enBas = $i % 2 === 1; /* cartes 2, 4… : texte en haut, image en bas */ ?>
        <?php $memoire = $carte['slug'] === $memo; /* dernière filière choisie : mise en avant */ ?>
        <li class="frise__item<?= $enBas ? ' frise__item--bas' : '' ?>" style="--accent: <?= e($carte['accent']) ?>">
          <a class="carte carte--<?= $carte['photo'] ? 'photo' : 'embleme' ?><?= $memoire ? ' is-memo' : '' ?>"
            href="<?= e($carte['slug']) ?>/" data-filiere="<?= e($carte['slug']) ?>"
            aria-label="Choisir la filière <?= e($carte['nom'] . ' — ' . $carte['complet']) ?>">
            <span class="carte__visuel">
              <span class="carte__voile" aria-hidden="true"></span>
              <img class="carte__image"
                src="<?= e(asset($carte['image'])) ?>"
                <?php if ($carte['srcset'] !== ''): ?>
                srcset="<?= e($carte['srcset']) ?>"
                sizes="(max-width: 767px) 60vw, (max-width: 1023px) 25vw, 849px"
                <?php endif; ?>
                alt="<?= e($carte['photo'] ? 'Étudiants de la filière ' . $carte['complet'] : 'Emblème de la filière ' . $carte['complet']) ?>"
                loading="lazy" decoding="async" width="600" height="800">
              <?php if (!$carte['photo']): ?>
                <?php $masque = "url('" . e(asset($carte['image'])) . "')"; ?>
                <!-- Teinte de la filière, découpée à la forme exacte de l'emblème -->
                <span class="carte__teinte" aria-hidden="true"
                  style="-webkit-mask-image: <?= $masque ?>; mask-image: <?= $masque ?>"></span>
              <?php endif; ?>
              <span class="carte__fleche" aria-hidden="true">→</span>
            </span>
            <span class="carte__texte">
              <span class="carte__nom"><?= e($carte['nom']) ?></span>
              <span class="carte__description"><?= e($carte['description']) ?></span>
            </span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($memo !== null): ?>
      <!-- Téléphone : « continuer » devient un bouton collé en bas de l'écran (css/choix.css) -->
      <a class="choix__suite" href="<?= e($memo) ?>/" style="--accent: <?= e(filiere_info($memo, 'accent')) ?>">
        Continuer en <?= e(filiere_nom($memo)) ?>
      </a>
    <?php endif; ?>

    <!-- ===== Pied de page ===== -->
    <footer class="choix__pied">
      <span>Hackathon UIYA</span>
      <span><?= date('Y') ?></span>
    </footer>
  </main>

  <script src="<?= asset('js/main.js') ?>" defer></script>
  <script src="<?= asset('js/choix.js') ?>" defer></script>
</body>

</html>
