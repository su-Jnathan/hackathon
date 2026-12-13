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

// Toute page du site appartient à un espace de filière (voir espace.php).
// Une page qui doit rester joignable sans espace pose ESPACE_LIBRE avant.
if (!defined('ESPACE_LIBRE')) {
    espace_exiger();
}

/** Filière de la page affichée (IGL par défaut hors espace). */
function page_filiere(): string
{
    return filiere_courante() ?? 'igl';
}

/** Logo du site, aux couleurs de la filière (repris de son accueil). */
function page_logo(string $href, string $aria): string
{
    $f = page_filiere();
    if ($f === 'agro') {
        return '<a class="logo logo--agro logo--devsquad" href="' . e($href) . '" aria-label="' . e($aria) . '">'
            . '<img src="' . e(asset('assets/agro/sprout.svg')) . '" alt="" width="42" height="42">'
            . '<span>DevSquad <b>Hackathon Agro</b></span></a>';
    }
    $badge = $f === 'mine' ? '<span class="logo__mine">Mine</span>' : '';

    return '<a class="logo" href="' . e($href) . '" aria-label="' . e($aria) . '"><span>Dev</span><span>Squad</span>' . $badge . '</a>';
}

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
  <title><?= e($titre) ?> — Hackathon <?= e(filiere_nom(page_filiere())) ?></title>
  <?php if ($description !== ''): ?>
  <meta name="description" content="<?= e($description) ?>">
  <?php endif; ?>
  <meta name="theme-color" content="<?= e(filiere_info(page_filiere(), 'couleur')) ?>">
  <link rel="icon" href="<?= e(asset(filiere_info(page_filiere(), 'icone'))) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <?php if (filiere_info(page_filiere(), 'theme') !== ''): ?>
  <link rel="stylesheet" href="<?= e(asset(filiere_info(page_filiere(), 'theme'))) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= asset('css/pages.css') ?>">
  <?php foreach ($styles as $style): ?>
  <link rel="stylesheet" href="<?= e(asset($style)) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= asset('css/ux.css') ?>">
<?php chargement_tete(); ?>
</head>

<body data-filiere="<?= e(page_filiere()) ?>"<?= $classe !== '' ? ' class="' . e($classe) . '"' : '' ?>>
  <?php chargement_ecran(page_filiere()); ?>
  <a class="skip-link" href="#main">Aller au contenu</a>
  <div class="gridlines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>

  <header class="nav" id="nav">
    <?= page_logo('./#top', 'DevSquad ' . filiere_nom(page_filiere()) . ', retour à l’accueil') ?>
    <nav class="nav__actions" aria-label="Navigation principale">
      <?php if ($etudiant): ?>
        <a class="nav__profil" href="profil" title="Mon profil">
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
        <a class="nav__cta nav__cta--ghost ux-sortie" href="deconnexion">Déconnexion</a>
        <a class="nav__cta" href="dashboard">Mon dashboard</a>
      <?php else: ?>
        <a class="nav__cta nav__cta--ghost" href="connexion">Connexion</a>
        <a class="nav__cta" href="inscription">Inscription</a>
      <?php endif; ?>
    </nav>
    <button class="menu-btn" id="menu-btn" type="button" aria-controls="menu" aria-expanded="false"
      aria-label="Ouvrir le menu">Menu</button>
  </header>

  <div class="menu" id="menu" aria-hidden="true">
    <div class="menu__top">
      <?= page_logo('./#top', 'DevSquad ' . filiere_nom(page_filiere()) . ', accueil') ?>
      <button class="menu__close" id="menu-close" type="button">Fermer</button>
    </div>
    <ol class="menu__list">
      <li><a href="./#apropos"><small>01</small>À propos</a></li>
      <li><a href="./#programme"><small>02</small>Programme</a></li>
      <li><a href="./#defis"><small>03</small>Défis</a></li>
      <li><a href="jeux"><small>04</small>Jeux</a></li>
      <li><a href="classement"><small>05</small>Classement</a></li>
      <li><a href="./#prix"><small>06</small>Prix</a></li>
      <li><a href="./#faq"><small>07</small>FAQ</a></li>
      <?php if ($etudiant): ?>
        <li><a href="dashboard"><small>08</small>Mon dashboard</a></li>
        <li><a href="profil"><small>09</small>Mon profil</a></li>
        <li><a href="parametres"><small>10</small>Paramètres</a></li>
        <li><a href="deconnexion"><small>11</small>Déconnexion</a></li>
      <?php else: ?>
        <li><a href="inscription"><small>08</small>Inscription</a></li>
        <li><a href="connexion"><small>09</small>Connexion</a></li>
      <?php endif; ?>
    </ol>
    <p class="menu__foot">Édition 2026 · 15 – 16 décembre</p>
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
      <?= page_logo('./#top', 'DevSquad ' . filiere_nom(page_filiere()) . ', retour à l’accueil') ?>
      <nav class="footer__links" aria-label="Liens du pied de page">
        <a href="./#apropos">À propos</a>
        <a href="./#programme">Programme</a>
        <a href="jeux">Jeux</a>
        <a href="classement">Classement</a>
      </nav>
      <p class="footer__copy">© 2026 DevSquad Hackathon <?= e(filiere_nom(page_filiere())) ?></p>
      <a class="footer__changer" href="changer-filiere">Changer de filière</a>
    </div>
  </footer>
  <?php endif; ?>

  <?php // Mascotte de surveillance sur les pages connectées (classement public, changement de filière…).
  surveillance_balises(auth_etudiant(), 'tableau'); ?>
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
 * le phénix de l'accueil, son anneau et ses flammes (classes hero__* de style.css).
 */
function page_phenix(): void
{
    // Emblème de la filière : phénix (IGL), pousse (AGRO), cristaux (MINE).
    $phenix = asset(filiere_info(page_filiere(), 'icone'));
    $flammes = page_filiere() === 'igl';
    ?>
<div class="auth__visuel" aria-hidden="true">
  <div class="auth__scene">
    <div class="hero__ring">
      <svg class="ring ring--glow" viewBox="0 0 400 400"><circle cx="200" cy="200" r="176" /></svg>
    </div>
    <div class="hero__bird">
      <div class="hero__blaze"></div>
      <img class="hero__phoenix" src="<?= $phenix ?>" alt="" width="849" height="804" draggable="false">
      <?php if ($flammes): ?>
      <img class="hero__phoenix hero__flames" src="<?= $phenix ?>" alt="" width="849" height="804" draggable="false">
      <div class="hero__fire">
        <span style="--x:50%;--y:0%;--s:0.30;--d:-0.00s"></span>
        <span style="--x:43%;--y:6%;--s:0.22;--d:-0.62s"></span>
        <span style="--x:57%;--y:6%;--s:0.22;--d:-0.31s"></span>
        <span style="--x:50%;--y:16%;--s:0.26;--d:-0.93s"></span>
        <span style="--x:36%;--y:14%;--s:0.20;--d:-0.46s"></span>
        <span style="--x:64%;--y:14%;--s:0.20;--d:-1.08s"></span>
        <span style="--x:45%;--y:30%;--s:0.19;--d:-0.78s"></span>
        <span style="--x:55%;--y:34%;--s:0.17;--d:-0.16s"></span>
        <span style="--x:27%;--y:28%;--s:0.21;--d:-1.00s"></span>
        <span style="--x:73%;--y:28%;--s:0.21;--d:-0.54s"></span>
        <span style="--x:18%;--y:38%;--s:0.18;--d:-0.23s"></span>
        <span style="--x:82%;--y:38%;--s:0.18;--d:-0.85s"></span>
        <span style="--x:10%;--y:48%;--s:0.15;--d:-1.15s"></span>
        <span style="--x:90%;--y:48%;--s:0.15;--d:-0.39s"></span>
      </div>
      <?php endif; ?>
      <div class="hero__embers"></div>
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
function page_message(string $type, string $message, string $reessayer = '', string $libelle = 'Réessayer'): void
{
    if ($message === '') {
        return;
    }
    $roles = ['erreur' => 'alert', 'succes' => 'status', 'info' => 'status'];
    $role = $roles[$type] ?? 'status';
    ?>
    <p class="alerte alerte--<?= e($type) ?>" role="<?= $role ?>"><?= e($message) ?><?php if ($reessayer !== ''): ?> <a class="ux-action" href="<?= e($reessayer) ?>"><?= e($libelle) ?></a><?php endif; ?></p>
    <?php
}
