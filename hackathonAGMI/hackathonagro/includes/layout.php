<?php
/**
 * includes/layout.php — en-tête et pied de page communs aux pages PHP
 * (connexion, inscription, jeux, classement).
 *
 * Reprend exactement la charte du site : même polices, mêmes couleurs,
 * même navigation que la page d'accueil.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Ouvre la page : <head>, navigation, menu plein écran et <main>.
 *
 * @param string   $titre       Titre affiché dans l'onglet.
 * @param string   $description Métadonnée de description.
 * @param string[] $styles      Feuilles de style supplémentaires (ex. css/tableau.css).
 * @param string   $classe      Classe du <body> (« auth » : inscription et connexion).
 */
function page_entete(string $titre, string $description = '', array $styles = [], string $classe = ''): void
{
    $etudiant = auth_etudiant();
    ?><!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> — DevSquad Hackathon Agro</title>
  <?php if ($description !== ''): ?>
  <meta name="description" content="<?= e($description) ?>">
  <?php endif; ?>
  <meta name="theme-color" content="#07120a">
  <link rel="icon" type="image/svg+xml" href="assets/sprout.svg">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/pages.css') ?>">
  <?php foreach ($styles as $style): ?>
  <link rel="stylesheet" href="<?= e(asset($style)) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= asset('css/ux.css') ?>">
</head>

<body<?= $classe !== '' ? ' class="' . e($classe) . '"' : '' ?>>
  <a class="skip-link" href="#main">Aller au contenu</a>
  <div class="gridlines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>

  <header class="nav" id="nav">
    <a class="logo logo--agro logo--devsquad" href="index.php#top" aria-label="DevSquad Hackathon Agro, retour à l'accueil"><img src="assets/sprout.svg" alt="" width="42" height="42"><span>DevSquad <b>Hackathon Agro</b></span></a>
    <nav class="nav__actions" aria-label="Navigation principale">
      <?php if ($etudiant): ?>
        <a class="nav__profil" href="profil.php" title="Mon profil">
          <span class="avatar avatar--mini" style="--teinte:<?= profil_teinte((int) $etudiant['id_etudiant']) ?>">
            <?php $photo = profil_avatar($etudiant); ?>
            <?php if ($photo !== null): ?>
              <img src="<?= e($photo) ?>" alt="" width="42" height="42">
            <?php else: ?>
              <span class="avatar__txt"><?= e(profil_initiales($etudiant)) ?></span>
            <?php endif; ?>
          </span>
          <span class="nav__user"><?= e(profil_nom($etudiant)) ?></span>
        </a>
        <a class="nav__cta nav__cta--ghost ux-sortie" href="deconnexion.php">Déconnexion</a>
        <a class="nav__cta" href="dashboard.php">Mon dashboard</a>
      <?php else: ?>
        <a class="nav__cta nav__cta--ghost" href="connexion.php">Connexion</a>
        <a class="nav__cta" href="inscription.php">Inscription</a>
      <?php endif; ?>
    </nav>
    <button class="menu-btn" id="menu-btn" type="button" aria-controls="menu" aria-expanded="false"
      aria-label="Ouvrir le menu">
      <svg viewBox="0 0 18 18" fill="currentColor" aria-hidden="true">
        <circle cx="2" cy="2" r="1.6" />
        <circle cx="9" cy="2" r="1.6" />
        <circle cx="16" cy="2" r="1.6" />
        <circle cx="2" cy="9" r="1.6" />
        <circle cx="9" cy="9" r="1.6" />
        <circle cx="16" cy="9" r="1.6" />
        <circle cx="2" cy="16" r="1.6" />
        <circle cx="9" cy="16" r="1.6" />
        <circle cx="16" cy="16" r="1.6" />
      </svg>
    </button>
  </header>

  <div class="menu" id="menu" aria-hidden="true">
    <div class="menu__top">
      <a class="logo logo--agro logo--devsquad" href="index.php#top" aria-label="DevSquad Hackathon Agro, accueil"><img src="assets/sprout.svg" alt="" width="42" height="42"><span>DevSquad <b>Hackathon Agro</b></span></a>
      <button class="menu__close" id="menu-close" type="button">Fermer ✕</button>
    </div>
    <ol class="menu__list">
      <li><a href="index.php#apropos"><small>01</small>À propos</a></li>
      <li><a href="index.php#programme"><small>02</small>Parcours</a></li>
      <li><a href="index.php#defis"><small>03</small>Matières</a></li>
      <li><a href="jeux.php"><small>04</small>Jeux</a></li>
      <li><a href="classement.php"><small>05</small>Classement</a></li>
      <li><a href="index.php#prix"><small>06</small>Progression</a></li>
      <li><a href="index.php#faq"><small>07</small>FAQ</a></li>
      <?php if ($etudiant): ?>
        <li><a href="dashboard.php"><small>08</small>Mon dashboard</a></li>
        <li><a href="profil.php"><small>09</small>Mon profil</a></li>
        <li><a href="parametres.php"><small>10</small>Paramètres</a></li>
        <li><a href="deconnexion.php"><small>11</small>Déconnexion</a></li>
      <?php else: ?>
        <li><a href="inscription.php"><small>08</small>Inscription</a></li>
      <?php endif; ?>
    </ol>
    <p class="menu__foot">DevSquad Hackathon Agro · Jeux pédagogiques solo</p>
  </div>

  <main class="page" id="main">
<?php
}

/**
 * Ferme la page : pied de page et scripts.
 *
 * @param string[] $scripts Scripts supplémentaires (ex. js/tableau.js).
 * @param bool     $pied    Afficher le pied de page (non sur les pages en plein écran).
 */
function page_pied(array $scripts = [], bool $pied = true): void
{
    ?>
  </main>

  <?php if ($pied): ?>
  <footer class="footer">
    <div class="row">
      <a class="logo logo--agro logo--devsquad" href="index.php#top" aria-label="DevSquad Hackathon Agro, retour à l'accueil"><img src="assets/sprout.svg" alt="" width="42" height="42"><span>DevSquad <b>Hackathon Agro</b></span></a>
      <nav class="footer__links" aria-label="Liens du pied de page">
        <a href="index.php#apropos">À propos</a>
        <a href="index.php#programme">Parcours</a>
        <a href="jeux.php">Jeux</a>
        <a href="classement.php">Classement</a>
      </nav>
      <p class="footer__copy">© 2026 DevSquad Hackathon Agro · Jeux pédagogiques solo</p>
    </div>
  </footer>
  <?php endif; ?>

  <script src="<?= asset('js/ux.js') ?>" defer></script>
  <script src="<?= asset('js/main.js') ?>" defer></script>
  <?php foreach ($scripts as $script): ?>
  <script src="<?= e(asset($script)) ?>" defer></script>
  <?php endforeach; ?>
</body>

</html>
<?php
}

/**
 * Colonne décorative commune à l'inscription et à la connexion (css/auth.css) :
 * le logo Agro et son anneau (classes hero__* de style.css).
 */
function page_logo_agro(): void
{
    $logoAgro = asset('assets/sprout.svg');
    ?>
<div class="auth__visuel" aria-hidden="true">
  <div class="auth__scene">
    <div class="hero__ring">
      <svg class="ring ring--glow" viewBox="0 0 400 400"><circle cx="200" cy="200" r="176" /></svg>
    </div>
    <div class="hero__bird hero__agro-mark-wrap">
      <div class="hero__blaze"></div>
      <img class="hero__agro-mark" src="<?= $logoAgro ?>" alt="" width="400" height="400" draggable="false">
    </div>
  </div>
</div>
<?php
}

/**
 * Bandeau de message en haut d'une page.
 *
 * @param string $type « erreur », « succes » ou « info »
 */
function page_message(string $type, string $message, string $reessayer = ''): void
{
    if ($message === '') {
        return;
    }
    $roles = ['erreur' => 'alert', 'succes' => 'status', 'info' => 'status'];
    $role = $roles[$type] ?? 'status';
    ?>
    <p class="alerte alerte--<?= e($type) ?>" role="<?= $role ?>"><?= e($message) ?><?php if ($reessayer !== ''): ?> <a class="ux-action" href="<?= e($reessayer) ?>">Réessayer</a><?php endif; ?></p>
    <?php
}
