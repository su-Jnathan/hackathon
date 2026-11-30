<?php
/**
 * index.php — page d'accueil du Hackathon UIYA.
 *
 * La page reste entièrement consultable sans base de données : seuls le
 * bandeau de navigation et le classement en direct s'adaptent si MySQL
 * répond. Rien n'y est codé en dur : les jeux et les scores viennent
 * de la table `jeux` et de la vue `tableau_score`.
 */

declare(strict_types=1);

require __DIR__ . '/includes/classement.php';

$etudiant = auth_etudiant();

// Adresses complètes (https://…) des réseaux sociaux ; vide = non affiché.
$reseaux = ['instagram' => '', 'x' => '', 'facebook' => ''];

$top = [];
$classementErreur = '';
try {
    $donnees = classement_donnees($etudiant ? (int) $etudiant['id_etudiant'] : null);
    $top = array_slice($donnees['joueurs'], 0, 5);
} catch (PDOException $e) {
    error_log('[accueil] ' . $e->getMessage());
    $classementErreur = 'Classement momentanément indisponible.';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>DevSquad Hackathon</title>
  <meta name="description"
    content="DevSquad Hackathon : 24 heures pour coder, créer et faire renaître vos idées. Inscrivez votre équipe.">
  <meta name="theme-color" content="#1d1612">
  <link rel="icon" type="image/webp" href="assets/phoenix.webp">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet">

  <!-- Doit rester dans <head>, sans defer : prépare l'intro avant le premier affichage -->

  <script src="<?= asset('js/init.js') ?>"></script>

  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/pages.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/ux.css') ?>">
</head>

<body>
  <!-- ===== Intro vidéo (sans son), jouée avant l'affichage du site ===== -->
  <div class="intro" id="intro">
    <video class="intro__video" id="intro-video" src="assets/video2.mp4" muted playsinline preload="none"
      aria-hidden="true"></video>
    <button class="intro__skip" id="intro-skip" type="button">Passer l'intro <span aria-hidden="true">→</span></button>
    <div class="intro__bar" id="intro-bar" aria-hidden="true"></div>
  </div>

  <a class="skip-link" href="#main">Aller au contenu</a>

  <div class="gridlines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
  <div class="progress" id="progress" aria-hidden="true"></div>

  <!-- ===== Navigation ===== -->
  <header class="nav" id="nav">
    <a class="logo" href="#top" aria-label="DevSquad, retour en haut"><span>Dev</span><span>Squad</span></a>
    <nav class="nav__actions" aria-label="Navigation principale">
      <?php if ($etudiant): ?>
        <span class="nav__user" title="<?= e($etudiant['email']) ?>"><?= e($etudiant['prenoms'] . ' ' . $etudiant['nom']) ?></span>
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

  <nav class="indicator" aria-label="Sections de la page">
    <a href="#top" class="is-active" aria-label="Accueil"><span></span></a>
    <a href="#apropos" aria-label="À propos"><span></span></a>
    <a href="#programme" aria-label="Programme"><span></span></a>
    <a href="#defis" aria-label="Défis"><span></span></a>
    <a href="#jeux" aria-label="Jeux"><span></span></a>
    <a href="#classement" aria-label="Classement"><span></span></a>
    <a href="#prix" aria-label="Prix"><span></span></a>
    <a href="#faq" aria-label="FAQ"><span></span></a>
    <a href="#inscription" aria-label="Inscription"><span></span></a>
  </nav>

  <!-- ===== Menu plein écran ===== -->
  <div class="menu" id="menu" aria-hidden="true">
    <div class="menu__top">
      <span class="logo"><span>Dev</span><span>Squad</span></span>
      <button class="menu__close" id="menu-close" type="button">Fermer ✕</button>
    </div>
    <ol class="menu__list">
      <li><a href="#apropos"><small>01</small>À propos</a></li>
      <li><a href="#programme"><small>02</small>Programme</a></li>
      <li><a href="#defis"><small>03</small>Défis</a></li>
      <li><a href="jeux.php"><small>04</small>Jeux</a></li>
      <li><a href="classement.php"><small>05</small>Classement</a></li>
      <li><a href="#prix"><small>06</small>Prix</a></li>
      <li><a href="#faq"><small>07</small>FAQ</a></li>
      <li><a href="#inscription"><small>08</small>Inscription</a></li>
      <?php if ($etudiant): ?>
        <li><a href="dashboard.php"><small>09</small>Mon dashboard</a></li>
        <li><a href="deconnexion.php"><small>10</small>Déconnexion</a></li>
      <?php endif; ?>
    </ol>
    <p class="menu__foot">Édition 2026 · 21 – 22 novembre</p>
  </div>

  <main id="main">
    <!-- ===== Hero ===== -->
    <section class="hero" id="top">
      <div class="hero__stage">
        <div class="hero__ring">
          <svg class="ring ring--glow" viewBox="0 0 400 400" aria-hidden="true">
            <circle cx="200" cy="200" r="176" />
          </svg>
        </div>
        <!-- Le phénix reste à sa place : seules les flammes s'animent, en boucle toutes les 3 s -->
        <div class="hero__bird">
          <div class="hero__blaze" aria-hidden="true"></div>
          <img class="hero__phoenix" src="assets/phoenix.webp"
            alt="Logo DevSquad : un phénix argenté aux ailes déployées" width="849" height="804">
          <img class="hero__phoenix hero__flames" src="assets/phoenix.webp" alt="" aria-hidden="true" width="849"
            height="804">
          <div class="hero__fire" aria-hidden="true">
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
          <div class="hero__embers" aria-hidden="true"></div>
        </div>
      </div>

      <div class="hero__copy">
        <h1 class="hero__title">
          <span class="line" style="--i:0"><span>Nous vous</span></span>
          <span class="line" style="--i:1"><span>presentons</span></span>
          <span class="line" style="--i:2"><span>la bienvenue a</span></span>
          <span class="line" style="--i:3"><span>l'Hackathon IGL</span></span>
        </h1>

        <div class="hero__aside">
          <div>
            <p>24 heures pour coder, créer et faire renaître vos idées, en équipe.</p>
            <div class="hero__row">
              <a class="btn btn--primary" href="<?= $etudiant ? 'dashboard.php' : 'inscription.php' ?>"><?= $etudiant ? 'Mon dashboard' : 'Je m\'inscris' ?></a>
              <div class="countdown" id="countdown">
                <!-- À MODIFIER : dates -->
                <p class="hero__date">21 – 22 novembre 2026</p>
                <p class="countdown__line" id="countdown-line">Lancement dans <span data-unit="days">--</span> j <span
                    data-unit="hours">--</span> h <span data-unit="minutes">--</span> min <span
                    data-unit="seconds">--</span> s</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="hero__bottom">
        <!-- À MODIFIER : renseignez $reseaux en haut du fichier ; sans adresse, rien ne s'affiche -->
        <?php if (array_filter($reseaux) !== []): ?>
        <ul class="socials" aria-label="Réseaux sociaux">
          <?php if ($reseaux['instagram'] !== ''): ?><li><a href="<?= e($reseaux['instagram']) ?>" rel="noopener noreferrer" aria-label="Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="5" />
                <circle cx="12" cy="12" r="4" />
                <circle cx="17.5" cy="6.5" r="1.1" fill="currentColor" stroke="none" />
              </svg></a></li><?php endif; ?>
          <?php if ($reseaux['x'] !== ''): ?><li><a href="<?= e($reseaux['x']) ?>" rel="noopener noreferrer" aria-label="X (Twitter)"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path
                  d="M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L1.9 3h6.4l4.4 5.8L17.8 3Zm-1.1 16.2h1.7L7.2 4.7H5.4l11.3 14.5Z" />
              </svg></a></li><?php endif; ?>
          <?php if ($reseaux['facebook'] !== ''): ?><li><a href="<?= e($reseaux['facebook']) ?>" rel="noopener noreferrer" aria-label="Facebook"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path
                  d="M13.5 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.5-1.5h1.6V4.3a21 21 0 0 0-2.3-.1c-2.3 0-3.9 1.4-3.9 4V10.4H7.8v3h2.6V21h3.1Z" />
              </svg></a></li><?php endif; ?>
        </ul>
        <?php endif; ?>
        <nav class="pager" aria-label="Aller à une section">
          <a class="pager__arrow" href="#top" aria-label="Haut de page"><svg viewBox="0 0 24 24" fill="none"
              stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"
              aria-hidden="true">
              <path d="M20 12H4M10 6l-6 6 6 6" />
            </svg></a>
          <a class="is-current" href="#apropos" aria-label="01 : À propos">01</a>
          <a href="#programme" aria-label="02 : Programme">02</a>
          <a href="#defis" aria-label="03 : Défis">03</a>
          <a href="#jeux" aria-label="04 : Jeux">04</a>
          <a href="#classement" aria-label="05 : Classement">05</a>
          <a href="#prix" aria-label="06 : Prix">06</a>
          <a href="#faq" aria-label="07 : FAQ">07</a>
          <a class="pager__arrow" href="#apropos" aria-label="Section suivante"><svg viewBox="0 0 24 24" fill="none"
              stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"
              aria-hidden="true">
              <path d="M4 12h16M14 6l6 6-6 6" />
            </svg></a>
        </nav>
      </div>
    </section>

    <!-- ===== Bandeau défilant ===== -->
    <div class="marquee" aria-hidden="true">
      <div class="marquee__track" id="marquee">
        <span class="fill">Coder</span><span class="dot">·</span><span>Créer</span><span class="dot">·</span><span
          class="fill">Collaborer</span><span class="dot">·</span><span>Renaître</span><span class="dot">·</span>
        <span class="fill">Coder</span><span class="dot">·</span><span>Créer</span><span class="dot">·</span><span
          class="fill">Collaborer</span><span class="dot">·</span><span>Renaître</span>
      </div>
    </div>

    <!-- ===== Infos clés (À MODIFIER) ===== -->
    <section class="section facts" id="infos" aria-label="Informations clés">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">i</span><span
              class="label__bar"></span><span>Infos</span></p>
        </div>
        <div class="row__body cols-4" data-stagger>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Dates</p>
            <p class="fact__value">21 – 22 nov. 2026</p>
          </div>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Durée</p>
            <p class="fact__value">24 h de code</p>
          </div>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Équipes</p>
            <p class="fact__value">2 à 5 personnes</p>
          </div>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Lieu</p>
            <p class="fact__value">À confirmer</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== À propos ===== -->
    <section class="section" id="apropos">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">01</span><span class="label__bar"></span><span>À
              propos</span></p>
        </div>
        <div class="row__body cols-2">
          <div class="cell">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Le phénix renaît.</span></span>
              <span class="line"><span><em>Vos idées aussi.</em></span></span>
            </h2>
            <div class="about__text lead" data-reveal style="--d:.2s">
              <p>Le DevSquad Hackathon réunit développeurs, designers et passionnés de technologie autour d'un même défi
                : transformer une idée en prototype fonctionnel en seulement 24 heures.</p>
              <p>Comme le phénix qui renaît de ses cendres, chaque projet part de zéro pour prendre son envol. Débutants
                comme confirmés, tout le monde a sa place dans l'escouade.</p>
            </div>
          </div>
          <div class="cell">
            <ol class="pillars" data-stagger>
              <li data-reveal><span class="pillars__num">i.</span>
                <div>
                  <h3>Coder</h3>
                  <p>Concevez et développez une solution concrète, du premier croquis à la démo.</p>
                </div>
              </li>
              <li data-reveal><span class="pillars__num">ii.</span>
                <div>
                  <h3>Collaborer</h3>
                  <p>Formez une équipe pluridisciplinaire, épaulée par des mentors tout au long de l'aventure.</p>
                </div>
              </li>
              <li data-reveal><span class="pillars__num">iii.</span>
                <div>
                  <h3>Présenter</h3>
                  <p>Pitchez votre projet devant un jury de professionnels et visez le Phénix d'or.</p>
                </div>
              </li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Programme (À MODIFIER) ===== -->
    <section class="section" id="programme">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">02</span><span
              class="label__bar"></span><span>Programme</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Deux jours,</span></span>
              <span class="line"><span><em>une seule mission</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Du coup d'envoi à la remise des prix, voici le déroulé du
              week-end.</p>
          </div>
          <div class="cols-2">
            <article class="cell day" data-reveal>
              <div class="day__head">
                <h3 class="day__title">Jour 1</h3><span class="day__date">Samedi 21 nov.</span>
              </div>
              <ol class="timeline">
                <li><time>08:30</time>
                  <div><strong>Accueil des participants</strong><span>Enregistrement et petit-déjeuner</span></div>
                </li>
                <li><time>09:30</time>
                  <div><strong>Cérémonie d'ouverture</strong><span>Présentation des défis et du jury</span></div>
                </li>
                <li><time>10:30</time>
                  <div><strong>Formation des équipes</strong><span>Rencontres et choix des défis</span></div>
                </li>
                <li class="is-key"><time>11:00</time>
                  <div><strong>Début du hack</strong><span>Le chrono de 24 h est lancé</span></div>
                </li>
                <li><time>13:00</time>
                  <div><strong>Déjeuner</strong></div>
                </li>
                <li><time>16:00</time>
                  <div><strong>Sessions de mentorat</strong><span>Conseils techniques et produit</span></div>
                </li>
                <li><time>20:00</time>
                  <div><strong>Dîner &amp; nuit de code</strong></div>
                </li>
              </ol>
            </article>
            <article class="cell day" data-reveal style="--d:.15s">
              <div class="day__head">
                <h3 class="day__title">Jour 2</h3><span class="day__date">Dimanche 22 nov.</span>
              </div>
              <ol class="timeline">
                <li><time>08:00</time>
                  <div><strong>Petit-déjeuner</strong><span>Point d'étape avec les mentors</span></div>
                </li>
                <li class="is-key"><time>11:00</time>
                  <div><strong>Fin du code</strong><span>Rendu des projets</span></div>
                </li>
                <li><time>12:00</time>
                  <div><strong>Déjeuner</strong></div>
                </li>
                <li><time>13:30</time>
                  <div><strong>Pitchs</strong><span>5 minutes par équipe devant le jury</span></div>
                </li>
                <li><time>16:30</time>
                  <div><strong>Délibération du jury</strong></div>
                </li>
                <li class="is-key"><time>17:00</time>
                  <div><strong>Remise des prix</strong><span>Clôture de l'événement</span></div>
                </li>
              </ol>
            </article>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Défis ===== -->
    <section class="section" id="defis">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">03</span><span
              class="label__bar"></span><span>Défis</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Choisissez votre</span></span>
              <span class="line"><span><em>terrain de jeu</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Quatre thématiques pour inspirer vos projets. À vous de trouver
              l'idée qui fera la différence.</p>
          </div>
          <div class="cols-4 stack-sm" data-stagger>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">I</p>
              <h3>IA &amp; Data</h3>
              <p>Exploitez l'intelligence artificielle et les données pour résoudre un problème concret.</p>
            </article>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">II</p>
              <h3>Éducation</h3>
              <p>Imaginez des outils qui rendent l'apprentissage plus accessible et plus engageant.</p>
            </article>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">III</p>
              <h3>Santé &amp; bien-être</h3>
              <p>Concevez des solutions pour mieux prévenir, soigner et accompagner au quotidien.</p>
            </article>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">IV</p>
              <h3>Environnement</h3>
              <p>Développez des projets utiles pour la planète et des villes plus durables.</p>
            </article>
          </div>
          <p class="cell note" data-reveal>Une idée hors des sentiers battus ? Le <strong>thème libre</strong> est aussi
            accepté.</p>
        </div>
      </div>
    </section>

    <!-- ===== Jeux (À MODIFIER : jeux, horaires et points sont des exemples) ===== -->
    <section class="section" id="jeux">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">04</span><span
              class="label__bar"></span><span>Jeux</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Faites une pause,</span></span>
              <span class="line"><span><em>marquez des points</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Entre deux sessions de code, des mini-jeux ouverts à toutes les
              équipes. Chaque victoire rapporte des points bonus au classement.</p>
          </div>
          <div class="jeux-grille" data-stagger>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/><circle cx="12" cy="12" r="10"/></svg></span>
                  <span class="game__pts">10 pts max</span>
                </div>
                <h3>Vrai ou Faux</h3>
                <p>15 affirmations sur l'informatique, 10 secondes chacune. Le serveur chronomètre et corrige.</p>
                <p class="game__time"><a class="link-arrow" href="jeux/vrai-ou-faux/">Jouer maintenant
                    <span aria-hidden="true">→</span></a></p>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                      stroke-linejoin="round">
                      <path d="m8 7-5 5 5 5" />
                      <path d="m16 7 5 5-5 5" />
                      <path d="m14 4-4 16" />
                    </svg>
                  </span>
                  <span class="game__pts">10 pts max</span>
                </div>
                <h3>Code Challenge</h3>
                <p>10 algorithmes à trous en pseudocode, 30 secondes par question. Sortir de la page est surveillé.</p>
                <p class="game__time"><a class="link-arrow" href="jeux/code-challenge/">Jouer maintenant
                    <span aria-hidden="true">→</span></a></p>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                      stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 6h16" />
                      <path d="M4 12h10" />
                      <path d="M4 18h7" />
                    </svg></span>
                  <span class="game__pts">10 pts max</span>
                </div>
                <h3>QCM Ultime</h3>
                <p>10 questions d'informatique, 7 secondes chacune. Pas de pause, pas de retour en arrière.</p>
                <p class="game__time"><a class="link-arrow" href="jeux/qcm-ultime/">Jouer maintenant
                    <span aria-hidden="true">→</span></a></p>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                      stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="8" y="6" width="8" height="14" rx="4" />
                      <path d="M4 11h4M16 11h4M4 17h4M16 17h4M9.5 4 11 6M14.5 4 13 6" />
                    </svg></span>
                  <span class="game__pts">10 pts max</span>
                </div>
                <h3>Chasseur de Bugs C</h3>
                <p>Trouvez l'erreur de compilation dans 10 bouts de code C. 3 vies, 25 secondes par code.</p>
                <p class="game__time"><a class="link-arrow" href="jeux/chasseur-bugs-c/">Jouer maintenant
                    <span aria-hidden="true">→</span></a></p>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                      stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m4 17 6-5-6-5" />
                      <path d="M12 19h8" />
                    </svg></span>
                  <span class="game__pts">20 pts max</span>
                </div>
                <h3>Quiz Réseau &amp; Linux</h3>
                <p>10 questions sur Linux, les ports réseau et Windows, 15 secondes chacune. 2 points par réponse.</p>
                <p class="game__time"><a class="link-arrow" href="jeux/reseau-linux/">Jouer maintenant
                    <span aria-hidden="true">→</span></a></p>
              </article>
            </div>
          </div>
          <p class="cell note" data-reveal><a class="link-arrow" href="jeux.php">Voir toutes les épreuves et mes scores <span
                aria-hidden="true">→</span></a></p>
        </div>
      </div>
    </section>

    <!-- ===== Classement (À MODIFIER : remplacez les lignes par les équipes inscrites) ===== -->
    <section class="section" id="classement">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">05</span><span
              class="label__bar"></span><span>Classement</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Classement</span></span>
              <span class="line"><span><em>en direct</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Les points des cinq épreuves s'additionnent en temps réel.
              Les <strong>10 premiers</strong> du classement général disputent la finale.</p>
          </div>
          <div class="cell" data-reveal>
            <table class="board">
              <caption class="board__status">
                <span class="board__dot" aria-hidden="true"></span>
                <?= $classementErreur !== '' ? e($classementErreur) : 'Top 5 en direct · mis à jour à chaque partie' ?>
              </caption>
              <thead>
                <tr>
                  <th scope="col">Rang</th>
                  <th scope="col">Candidat</th>
                  <th scope="col" class="board__num">Points</th>
                </tr>
              </thead>
              <tbody>
                <?php for ($i = 0; $i < 5; $i++): ?>
                  <?php $ligne = $top[$i] ?? null; ?>
                  <tr>
                    <td class="board__rank"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></td>
                    <?php if ($ligne): ?>
                      <td class="board__team">
                        <span class="tdb-joueur">
                          <span class="avatar avatar--mini" style="--teinte:<?= (int) $ligne['teinte'] ?>">
                            <?php if ($ligne['avatar'] !== null): ?>
                              <img src="<?= e($ligne['avatar']) ?>" alt="" width="42" height="42" loading="lazy">
                            <?php else: ?>
                              <span class="avatar__txt"><?= e($ligne['initiales']) ?></span>
                            <?php endif; ?>
                          </span>
                          <span><?= e($ligne['nom']) ?></span>
                        </span>
                      </td>
                      <td class="board__num"><?= (int) $ligne['total'] ?></td>
                    <?php else: ?>
                      <td class="board__team board__muted">Place à prendre</td>
                      <td class="board__num board__muted">—</td>
                    <?php endif; ?>
                  </tr>
                <?php endfor; ?>
              </tbody>
            </table>
          </div>
          <p class="cell note" data-reveal><a class="link-arrow" href="classement.php">Voir le classement en direct
              <span aria-hidden="true">→</span></a></p>
        </div>
      </div>
    </section>

    <!-- ===== Prix (À MODIFIER) ===== -->
    <section class="section" id="prix">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">06</span><span
              class="label__bar"></span><span>Récompenses</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Quatre phénix</span></span>
              <span class="line"><span><em>à conquérir</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Les meilleures équipes repartent avec un trophée, des
              récompenses et un accompagnement pour faire décoller leur projet.</p>
          </div>
          <div class="cols-4" data-stagger>
            <article class="cell prize prize--gold" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/phoenix.webp" alt="" width="849"
                  height="804"></div>
              <p class="prize__rank">Premier prix</p>
              <h3>Phénix d'or</h3>
              <p>Trophée, récompense principale et accompagnement du projet.</p>
            </article>
            <article class="cell prize prize--silver" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/phoenix.webp" alt="" width="849"
                  height="804"></div>
              <p class="prize__rank">Deuxième prix</p>
              <h3>Phénix d'argent</h3>
              <p>Trophée et récompenses pour l'équipe finaliste.</p>
            </article>
            <article class="cell prize prize--bronze" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/phoenix.webp" alt="" width="849"
                  height="804"></div>
              <p class="prize__rank">Troisième prix</p>
              <h3>Phénix de bronze</h3>
              <p>Trophée et récompenses pour l'équipe sur le podium.</p>
            </article>
            <article class="cell prize prize--fire" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/phoenix.webp" alt="" width="849"
                  height="804"></div>
              <p class="prize__rank">Prix du public</p>
              <h3>Phénix de feu</h3>
              <p>Le coup de cœur, voté par le public lors des pitchs.</p>
            </article>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== FAQ ===== -->
    <section class="section" id="faq">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">07</span><span
              class="label__bar"></span><span>FAQ</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Questions</span></span>
              <span class="line"><span><em>fréquentes</em></span></span>
            </h2>
          </div>
          <div class="cell">
            <div class="faq" data-reveal>
              <details>
                <summary>Qui peut participer ?</summary>
                <p>Tout le monde ! Étudiants, développeurs, designers, chefs de projet ou simples curieux : le hackathon
                  est ouvert à tous les profils et à tous les niveaux.</p>
              </details>
              <details>
                <summary>Faut-il venir avec une équipe ?</summary>
                <p>Non. Vous pouvez vous inscrire seul et rejoindre une équipe sur place lors de la formation des
                  équipes. Chaque équipe compte de 2 à 5 personnes.</p>
              </details>
              <details>
                <summary>Faut-il savoir coder ?</summary>
                <p>Pas forcément. Une bonne équipe a aussi besoin de designers, de profils produit et de talents pour le
                  pitch. Toutes les compétences sont les bienvenues.</p>
              </details>
              <details>
                <summary>La participation est-elle payante ?</summary>
                <p>Non, la participation est gratuite. Les places sont toutefois limitées : inscrivez-vous rapidement.
                </p>
              </details>
              <details>
                <summary>Que dois-je apporter ?</summary>
                <p>Votre ordinateur portable, son chargeur et vos idées. Pensez aussi à une gourde et à de quoi tenir
                  une nuit de code.</p>
              </details>
              <details>
                <summary>À qui appartiennent les projets ?</summary>
                <p>Les projets restent la propriété des équipes qui les ont créés.</p>
              </details>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Inscription ===== -->
    <section class="section cta" id="inscription">
      <div class="cell">
        <div class="cta__stage" id="cta-stage">
          <svg class="ring ring--glow" viewBox="0 0 400 400" aria-hidden="true">
            <circle cx="200" cy="200" r="176" id="cta-ring" />
          </svg>
          <img loading="lazy" src="assets/phoenix.webp" alt="" width="849" height="804">
        </div>
        <h2 class="h2" data-reveal="lines">
          <span class="line"><span>Prêts à prendre</span></span>
          <span class="line"><span><em>votre envol ?</em></span></span>
        </h2>
        <p class="cta__text" data-reveal style="--d:.2s">Rejoignez l'escouade DevSquad et vivez 24 heures de création,
          de partage et de défis.</p>
        <div class="cta__actions" data-reveal style="--d:.3s">
          <a class="btn btn--primary" href="<?= $etudiant ? 'dashboard.php' : 'inscription.php' ?>">
            <?= $etudiant ? 'Mon dashboard' : 'Je m\'inscris' ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path d="M4 12h16M14 6l6 6-6 6" />
            </svg>
          </a>
          <a class="btn btn--ghost" href="#programme">Voir le programme</a>
        </div>
        <p class="cta__meta" data-reveal style="--d:.4s; margin-top: 28px">Gratuit · Places limitées</p>
      </div>
    </section>
  </main>

  <!-- ===== Pied de page ===== -->
  <footer class="footer">
    <div class="row">
      <a class="logo" href="#top" aria-label="DevSquad, retour en haut"><span>Dev</span><span>Squad</span></a>
      <nav class="footer__links" aria-label="Liens du pied de page">
        <a href="#apropos">À propos</a>
        <a href="#programme">Programme</a>
        <a href="#defis">Défis</a>
        <a href="jeux.php">Jeux</a>
        <a href="classement.php">Classement</a>
        <a href="#prix">Prix</a>
        <a href="#faq">FAQ</a>
      </nav>
      <p class="footer__copy">© 2026 DevSquad Hackathon</p>
    </div>
  </footer>

  <script src="<?= asset('js/ux.js') ?>" defer></script>
  <script src="<?= asset('js/main.js') ?>" defer></script>
</body>

</html>