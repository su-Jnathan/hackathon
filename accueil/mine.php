<?php
/**
 * accueil/mine.php — page d'accueil de l'espace MINE (servie par index.php sous /mine/).
 * Reprise telle quelle de la page Géomine : seuls les chemins ont changé.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>DevSquad Hackathon Mine</title>
  <meta name="description" content="DevSquad Hackathon Mine : 24 heures en solo, dans le silence. Creuse plus profond, grimpe plus haut.">
  <meta name="theme-color" content="#140e09">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/mine/crystal.svg') ?>"><!-- favicon.png manquant : cristal provisoire -->

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Doit rester dans <head>, sans defer : prépare l'intro avant le premier affichage -->

  <script src="<?= asset('js/mine/init.js') ?>"></script>

  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/filieres/mine.css') ?>">
<?php chargement_tete(); ?>
</head>
<body>
  <?php chargement_ecran('mine'); ?>
  <!-- ===== Intro vidéo (sans son), jouée avant l'affichage du site ===== -->
  <div class="intro" id="intro">
    <video class="intro__video" id="intro-video" src="assets/video2.mp4" muted playsinline preload="auto" aria-hidden="true"></video>
    <button class="intro__skip" id="intro-skip" type="button">Passer l'intro</button>
    <div class="intro__bar" id="intro-bar" aria-hidden="true"></div>
  </div>

  <a class="skip-link" href="#main">Aller au contenu</a>

  <div class="gridlines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
  <div class="progress" id="progress" aria-hidden="true"></div>

  <!-- ===== Navigation ===== -->
  <header class="nav" id="nav">
    <a class="logo" href="#top" aria-label="DevSquad, retour en haut"><span>Dev</span><span>Squad</span><span class="logo__mine">Mine</span></a>
    <nav class="nav__actions" aria-label="Navigation principale">
      <a class="nav__cta nav__cta--ghost" href="connexion.php">Connexion</a>
      <a class="nav__cta" href="inscription.php">Inscription</a>
    </nav>
    <button class="menu-btn" id="menu-btn" type="button" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu">Menu</button>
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
      <span class="logo"><span>Dev</span><span>Squad</span><span class="logo__mine">Mine</span></span>
      <button class="menu__close" id="menu-close" type="button">Fermer</button>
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
      <li><a href="connexion.php"><small>09</small>Connexion</a></li>
    </ol>
    <p class="menu__foot">Édition 2026 · 15 – 16 décembre</p>
  </div>

  <main id="main">
    <!-- ===== Hero ===== -->
    <section class="hero" id="top">
      <div class="hero__stage">
        <div class="hero__ring">
          <svg class="ring ring--glow" viewBox="0 0 400 400" aria-hidden="true"><circle cx="200" cy="200" r="176"/></svg>
        </div>
        <!-- Le phénix reste à sa place : seules les flammes s'animent, en boucle toutes les 3 s -->
        <div class="hero__bird">
          <img class="hero__phoenix" src="assets/mine/crystal.svg" alt="Logo DevSquad Mine : un amas de cristaux sur un rocher" width="849" height="804">
        </div>
      </div>

      <div class="hero__copy">
        <h1 class="hero__title">
          <span class="line" style="--i:0"><span>24 heures.</span></span>
          <span class="line" style="--i:1"><span>Toi seul.</span></span>
          <span class="line" style="--i:2"><span>Creuse profond.</span></span>
          <span class="line" style="--i:3"><span>Vise le sommet.</span></span>
        </h1>

        <div class="hero__aside">
          <div>
            <p>24 heures pour creuser seul, en silence, et extraire tes meilleurs points. Géologie et mines au programme.</p>
            <div class="hero__row">
              <a class="btn btn--primary" href="inscription.php">Je m'inscris</a>
              <div class="countdown" id="countdown">
                <!-- À MODIFIER : dates -->
                <p class="hero__date">15 – 16 décembre 2026</p>
                <p class="countdown__line" id="countdown-line">Lancement dans <span data-unit="days">--</span> j <span data-unit="hours">--</span> h <span data-unit="minutes">--</span> min <span data-unit="seconds">--</span> s</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="hero__bottom">
        <!-- À MODIFIER : remplacez "#" par les liens de vos réseaux sociaux -->
        <ul class="socials" aria-label="Réseaux sociaux">
          <li><a href="#" aria-label="Instagram">Instagram</a></li>
          <li><a href="#" aria-label="X (Twitter)">X</a></li>
          <li><a href="#" aria-label="Facebook">Facebook</a></li>
        </ul>
        <nav class="pager" aria-label="Aller à une section">
          <a class="pager__arrow" href="#top" aria-label="Haut de page">Haut</a>
          <a class="is-current" href="#apropos" aria-label="01 : À propos">01</a>
          <a href="#programme" aria-label="02 : Programme">02</a>
          <a href="#defis" aria-label="03 : Défis">03</a>
          <a href="#jeux" aria-label="04 : Jeux">04</a>
          <a href="#classement" aria-label="05 : Classement">05</a>
          <a href="#prix" aria-label="06 : Prix">06</a>
          <a href="#faq" aria-label="07 : FAQ">07</a>
          <a class="pager__arrow" href="#apropos" aria-label="Section suivante">Suite</a>
        </nav>
      </div>
    </section>

    <!-- ===== Bandeau défilant ===== -->
    <div class="marquee" aria-hidden="true">
      <div class="marquee__track" id="marquee">
        <span class="fill">Creuser</span><span class="dot">·</span><span>Extraire</span><span class="dot">·</span><span class="fill">Forger</span><span class="dot">·</span><span>Coder</span><span class="dot">·</span>
        <span class="fill">Creuser</span><span class="dot">·</span><span>Extraire</span><span class="dot">·</span><span class="fill">Forger</span><span class="dot">·</span><span>Coder</span>
      </div>
    </div>

    <!-- ===== Infos clés (À MODIFIER) ===== -->
    <section class="section facts" id="infos" aria-label="Informations clés">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">i</span><span class="label__bar"></span><span>Infos</span></p></div>
        <div class="row__body cols-4" data-stagger>
          <div class="cell fact" data-reveal><p class="fact__label">Dates</p><p class="fact__value">15 – 16 déc. 2026</p></div>
          <div class="cell fact" data-reveal><p class="fact__label">Durée</p><p class="fact__value">24 h en silence</p></div>
          <div class="cell fact" data-reveal><p class="fact__label">Format</p><p class="fact__value">En solo</p></div>
          <div class="cell fact" data-reveal><p class="fact__label">Lieu</p><p class="fact__value">À confirmer</p></div>
        </div>
      </div>
    </section>

    <!-- ===== À propos ===== -->
    <section class="section" id="apropos">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">01</span><span class="label__bar"></span><span>À propos</span></p></div>
        <div class="row__body cols-2">
          <div class="cell">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Le filon est là.</span></span>
              <span class="line"><span><em>À toi de creuser.</em></span></span>
            </h2>
            <div class="about__text lead" data-reveal style="--d:.2s">
              <p>Le DevSquad Hackathon Mine est fait pour les étudiants en mines et géologie. Pendant 24 heures, chacun relève ses défis seul, dans le silence, face à la roche brute.</p>
              <p>Comme un mineur au fond de la galerie, tu pars de zéro pour faire jaillir ta pépite. Pas d'équipe, pas d'excuse : juste toi, ton savoir et ta concentration.</p>
            </div>
          </div>
          <div class="cell">
            <ol class="pillars" data-stagger>
              <li data-reveal><span class="pillars__num">i.</span><div><h3>Creuser</h3><p>Plonge dans les défis de géologie et descends toujours plus profond, seul face à la roche.</p></div></li>
              <li data-reveal><span class="pillars__num">ii.</span><div><h3>Se concentrer</h3><p>Pendant 24 heures, le silence règne : aucune aide, juste ta tête et ta pioche.</p></div></li>
              <li data-reveal><span class="pillars__num">iii.</span><div><h3>Présenter</h3><p>Les meilleurs défendent leur travail en finale, devant les aînés, et visent la Pépite d'or.</p></div></li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Programme (À MODIFIER) ===== -->
    <section class="section" id="programme">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">02</span><span class="label__bar"></span><span>Programme</span></p></div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Deux jours,</span></span>
              <span class="line"><span><em>une seule mission</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Inscription, 24 h en silence, classement, finale en salle : voici ta descente.</p>
          </div>
          <div class="cols-2">
            <article class="cell day" data-reveal>
              <div class="day__head"><h3 class="day__title">Jour 1</h3><span class="day__date">Mardi 15 déc.</span></div>
              <ol class="timeline">
                <li class="is-key"><time>01:00</time><div><strong>Ouverture du site, début des 24 h</strong><span>Silence : la descente commence</span></div></li>
                <li><time>08:30</time><div><strong>Accueil en salle</strong><span>Chacun prend place, seul à son poste</span></div></li>
                <li><time>13:00</time><div><strong>Déjeuner</strong></div></li>
                <li><time>16:00</time><div><strong>Concentration</strong><span>Aucune aide extérieure, toi seul au fond</span></div></li>
                <li><time>20:00</time><div><strong>Dîner &amp; nuit dans la galerie</strong></div></li>
              </ol>
            </article>
            <article class="cell day" data-reveal style="--d:.15s">
              <div class="day__head"><h3 class="day__title">Jour 2</h3><span class="day__date">Mercredi 16 déc.</span></div>
              <ol class="timeline">
                <li class="is-key"><time>01:00</time><div><strong>Fermeture du site, fin des 24 h</strong><span>Les scores sont figés</span></div></li>
                <li><time>09:00</time><div><strong>Annonce des finalistes</strong><span>Les meilleurs du classement</span></div></li>
                <li><time>12:00</time><div><strong>Déjeuner</strong></div></li>
                <li><time>13:30</time><div><strong>Finale en salle</strong><span>Les meilleurs devant les aînés</span></div></li>
                <li><time>16:30</time><div><strong>Délibération des organisateurs</strong></div></li>
                <li class="is-key"><time>17:00</time><div><strong>Remise des prix</strong><span>Clôture de l'événement</span></div></li>
              </ol>
            </article>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Défis ===== -->
    <section class="section" id="defis">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">03</span><span class="label__bar"></span><span>Défis</span></p></div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Choisis ta</span></span>
              <span class="line"><span><em>galerie</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Quatre filons à explorer à travers les jeux. À toi de prouver que tu lis la roche mieux que les autres.</p>
          </div>
          <div class="cols-4 stack-sm" data-stagger>
            <article class="cell challenge" data-reveal><p class="challenge__num">I</p><h3>Géologie</h3><p>Roches, minéraux et couches de la Terre : creuse les bases mieux que personne.</p></article>
            <article class="cell challenge" data-reveal><p class="challenge__num">II</p><h3>Minéralogie</h3><p>Minerais, métaux et dureté : reconnais chaque pierre en quelques secondes.</p></article>
            <article class="cell challenge" data-reveal><p class="challenge__num">III</p><h3>Sécurité minière</h3><p>Le grisou ne pardonne pas : avance prudemment, sans faute, jusqu'au bout de la galerie.</p></article>
            <article class="cell challenge" data-reveal><p class="challenge__num">IV</p><h3>Prospection</h3><p>Lis la roche, suis les indices et trouve le filon avant tous les autres.</p></article>
          </div>
          <p class="cell note" data-reveal>Ta seule arme : ton savoir. Ton seul allié : ta <strong>concentration</strong>.</p>
        </div>
      </div>
    </section>

    <!-- ===== Jeux (À MODIFIER : jeux, horaires et points sont des exemples) ===== -->
    <section class="section" id="jeux">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">04</span><span class="label__bar"></span><span>Jeux</span></p></div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Descends à la mine,</span></span>
              <span class="line"><span><em>marquez des points</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Cinq épreuves sur la mine et la géologie, à jouer seul, dans le silence. Chaque jeu se joue contre la montre, une seule fois, et ton score file directement au classement.</p>
          </div>
          <div class="cols-3" data-stagger style="row-gap:20px">
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__pts">10 pts · 7 s</span>
                </div>
                <h3>Quiz Géologie</h3>
                <p>10 questions sur les roches, les minéraux et la mine, 7 secondes chacune.</p>
                <a href="jeux/jeu_MINE/quiz.php" class="game__time">Descendre dans la mine</a>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__pts">10 pts · 7 s</span>
                </div>
                <h3>Memory Minéraux</h3>
                <p>Associe chaque minerai à son métal ou à sa formule. 5 paires à retrouver.</p>
                <a href="jeux/jeu_MINE/memory.php" class="game__time">Descendre dans la mine</a>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__pts">10 pts · 7 s</span>
                </div>
                <h3>Échelle de Mohs</h3>
                <p>Classe les minéraux du plus tendre (talc) au plus dur (diamant), 5 manches.</p>
                <a href="jeux/jeu_MINE/mohs.php" class="game__time">Descendre dans la mine</a>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__pts">10 pts · 90 s</span>
                </div>
                <h3>Galerie Grisou</h3>
                <p>Un démineur dans la mine : dégage un maximum de cases sans toucher une poche de grisou.</p>
                <a href="jeux/jeu_MINE/grisou.php" class="game__time">Descendre dans la mine</a>
              </article>
            </div>
            <div class="cell" data-reveal>
              <article class="game">
                <div class="game__top">
                  <span class="game__pts">10 pts · 45 s</span>
                </div>
                <h3>Fouille au filon</h3>
                <p>Un maximum de coups de pioche pour déterrer or et diamants cachés dans la roche.</p>
                <a href="jeux/jeu_MINE/fouille.php" class="game__time">Descendre dans la mine</a>
              </article>
            </div>
            </div>
          <p class="cell note" data-reveal><a class="link-arrow" href="jeux.php">Voir tous les mini-jeux</a></p>
        </div>
      </div>
    </section>

    <!-- ===== Classement (À MODIFIER : remplacez les lignes par les étudiants inscrits) ===== -->
    <section class="section" id="classement">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">05</span><span class="label__bar"></span><span>Classement</span></p></div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Classement</span></span>
              <span class="line"><span><em>en direct</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Suis ta remontée pendant 24 heures. Les meilleurs défendront leur travail en finale, devant les aînés.</p>
          </div>
          <div class="cell" data-reveal>
            <table class="board">
              <caption class="board__status"><span class="board__dot" aria-hidden="true"></span>Ouverture du classement le 15 décembre à 01:00</caption>
              <thead>
                <tr><th scope="col">Rang</th><th scope="col">Étudiant</th><th scope="col">Défi</th><th scope="col" class="board__num">Points</th></tr>
              </thead>
              <tbody>
                <tr><td class="board__rank">01</td><td class="board__team">Place à prendre</td><td class="board__muted">—</td><td class="board__num board__muted">—</td></tr>
                <tr><td class="board__rank">02</td><td class="board__team">Place à prendre</td><td class="board__muted">—</td><td class="board__num board__muted">—</td></tr>
                <tr><td class="board__rank">03</td><td class="board__team">Place à prendre</td><td class="board__muted">—</td><td class="board__num board__muted">—</td></tr>
                <tr><td class="board__rank">04</td><td class="board__team">Place à prendre</td><td class="board__muted">—</td><td class="board__num board__muted">—</td></tr>
                <tr><td class="board__rank">05</td><td class="board__team">Place à prendre</td><td class="board__muted">—</td><td class="board__num board__muted">—</td></tr>
              </tbody>
            </table>
          </div>
          <p class="cell note" data-reveal><a class="link-arrow" href="classement.php">Voir le classement en direct</a></p>
        </div>
      </div>
    </section>

    <!-- ===== Prix (À MODIFIER) ===== -->
    <section class="section" id="prix">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">06</span><span class="label__bar"></span><span>Récompenses</span></p></div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Quatre trésors</span></span>
              <span class="line"><span><em>à extraire</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Les meilleurs du classement repartent avec un trophée et des récompenses. La pépite n'attend que toi.</p>
          </div>
          <div class="cols-4" data-stagger>
            <article class="cell prize prize--gold" data-reveal>
              <div class="prize__media" data-reveal="clip"><img src="assets/mine/crystal.svg" alt="" width="849" height="804"></div>
              <p class="prize__rank">Premier prix</p>
              <h3>Pépite d'or</h3>
              <p>Trophée, récompense principale et la première place du classement.</p>
            </article>
            <article class="cell prize prize--silver" data-reveal>
              <div class="prize__media" data-reveal="clip"><img src="assets/mine/crystal.svg" alt="" width="849" height="804"></div>
              <p class="prize__rank">Deuxième prix</p>
              <h3>Pépite d'argent</h3>
              <p>Trophée et récompenses pour le dauphin du classement.</p>
            </article>
            <article class="cell prize prize--bronze" data-reveal>
              <div class="prize__media" data-reveal="clip"><img src="assets/mine/crystal.svg" alt="" width="849" height="804"></div>
              <p class="prize__rank">Troisième prix</p>
              <h3>Pépite de bronze</h3>
              <p>Trophée et récompenses pour la dernière marche du podium.</p>
            </article>
            <article class="cell prize prize--fire" data-reveal>
              <div class="prize__media" data-reveal="clip"><img src="assets/mine/crystal.svg" alt="" width="849" height="804"></div>
              <p class="prize__rank">Prix du public</p>
              <h3>Diamant du public</h3>
              <p>Le coup de cœur, voté par le public lors de la finale.</p>
            </article>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== FAQ ===== -->
    <section class="section" id="faq">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">07</span><span class="label__bar"></span><span>FAQ</span></p></div>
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
                <p>Tous les étudiants en mines et géologie, quel que soit ton niveau. Un seul compte par étudiant : il porte tes points et ton rang.</p>
              </details>
              <details>
                <summary>Comment se déroulent les 24 heures ?</summary>
                <p>Dans le silence et la concentration. Tu joues seul, sans aide extérieure : ton score n'appartient qu'à toi, et les meilleurs vont en finale.</p>
              </details>
              <details>
                <summary>Faut-il être un expert ?</summary>
                <p>Non. Les défis vont de la géologie de base à la sécurité minière : chacun creuse à son niveau et progresse à chaque partie.</p>
              </details>
              <details>
                <summary>La participation est-elle payante ?</summary>
                <p>Non, c'est gratuit. Les places sont limitées : inscris-toi vite pour réserver la tienne.</p>
              </details>
              <details>
                <summary>Que dois-je apporter ?</summary>
                <p>Ton ordinateur portable, son chargeur et ta concentration. Pense aussi à une gourde : la descente dure 24 heures.</p>
              </details>
              <details>
                <summary>Puis-je rejouer un défi ?</summary>
                <p>Non : chaque jeu ne se joue qu'une fois et ton score est définitif. Prépare-toi bien.</p>
              </details>
              <details>
                <summary>Suis-je surveillé pendant l'épreuve ?</summary>
                <p>Pendant l'épreuve, les sorties de page, copier-coller et autres actions suspectes sont enregistrés et transmis à l'organisateur. END, l'assistante de surveillance, te prévient à chaque incident. Un incident est un signal à vérifier, jamais une disqualification automatique : l'organisateur décide.</p>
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
          <svg class="ring ring--glow" viewBox="0 0 400 400" aria-hidden="true"><circle cx="200" cy="200" r="176" id="cta-ring"/></svg>
          <img src="assets/mine/crystal.svg" alt="" width="849" height="804">
        </div>
        <h2 class="h2" data-reveal="lines">
          <span class="line"><span>Prêt à descendre</span></span>
          <span class="line"><span><em>dans la mine ?</em></span></span>
        </h2>
        <p class="cta__text" data-reveal style="--d:.2s">24 heures, toi seul, en silence : creuse plus profond et grimpe jusqu'au sommet du classement.</p>
        <div class="cta__actions" data-reveal style="--d:.3s">
          <a class="btn btn--primary" href="inscription.php">
            Je m'inscris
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
      <a class="logo" href="#top" aria-label="DevSquad, retour en haut"><span>Dev</span><span>Squad</span><span class="logo__mine">Mine</span></a>
      <nav class="footer__links" aria-label="Liens du pied de page">
        <a href="#apropos">À propos</a>
        <a href="#programme">Programme</a>
        <a href="#defis">Défis</a>
        <a href="jeux.php">Jeux</a>
        <a href="classement.php">Classement</a>
        <a href="#prix">Prix</a>
        <a href="#faq">FAQ</a>
      </nav>
      <p class="footer__copy">© 2026 DevSquad Hackathon Mine</p>
      <a class="footer__changer" href="changer-filiere">Changer de filière</a>
    </div>
  </footer>

  <script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
