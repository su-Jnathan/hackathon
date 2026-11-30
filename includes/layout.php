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
 */
function page_entete(string $titre, string $description = '', array $styles = []): void
{
    $etudiant = auth_etudiant();
    ?><!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> — Hackathon UIYA</title>
  <?php if ($description !== ''): ?>
  <meta name="description" content="<?= e($description) ?>">
  <?php endif; ?>
  <meta name="theme-color" content="#1d1612">
  <link rel="icon" type="image/webp" href="assets/phoenix.webp">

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

<body>
  <a class="skip-link" href="#main">Aller au contenu</a>
  <div class="gridlines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>

  <header class="nav" id="nav">
    <a class="logo" href="index.php#top" aria-label="DevSquad, retour à l'accueil"><span>Dev</span><span>Squad</span></a>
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
      <span class="logo"><span>Dev</span><span>Squad</span></span>
      <button class="menu__close" id="menu-close" type="button">Fermer ✕</button>
    </div>
    <ol class="menu__list">
      <li><a href="index.php#apropos"><small>01</small>À propos</a></li>
      <li><a href="index.php#programme"><small>02</small>Programme</a></li>
      <li><a href="index.php#defis"><small>03</small>Défis</a></li>
      <li><a href="jeux.php"><small>04</small>Jeux</a></li>
      <li><a href="classement.php"><small>05</small>Classement</a></li>
      <li><a href="index.php#prix"><small>06</small>Prix</a></li>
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
    <p class="menu__foot">Édition 2026 · 21 – 22 novembre</p>
  </div>

  <main class="page" id="main">
<?php
}

/**
 * Ferme la page : pied de page et scripts.
 *
 * @param string[] $scripts Scripts supplémentaires (ex. js/tableau.js).
 */
function page_pied(array $scripts = []): void
{
    ?>
  </main>

  <footer class="footer">
    <div class="row">
      <a class="logo" href="index.php#top" aria-label="DevSquad, retour à l'accueil"><span>Dev</span><span>Squad</span></a>
      <nav class="footer__links" aria-label="Liens du pied de page">
        <a href="index.php#apropos">À propos</a>
        <a href="index.php#programme">Programme</a>
        <a href="jeux.php">Jeux</a>
        <a href="classement.php">Classement</a>
      </nav>
      <p class="footer__copy">© 2026 DevSquad Hackathon</p>
    </div>
  </footer>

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
