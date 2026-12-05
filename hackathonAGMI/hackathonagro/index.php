<?php
/**
 * index.php — accueil de la plateforme DevSquad Hackathon Agro.
 *
 * La page reste entièrement consultable sans base de données : seuls le
 * bandeau de navigation et le classement en direct s'adaptent si MySQL
 * répond. Rien n'y est codé en dur : les jeux et les scores viennent
 * de la table `jeux` et de la vue `tableau_score`.
 */

declare(strict_types=1);

require __DIR__ . '/includes/classement.php';
require_once __DIR__ . '/includes/illustrations.php';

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
  <title>DevSquad Hackathon Agro — Jeux pédagogiques</title>
  <meta name="description"
    content="DevSquad Hackathon Agro : cinq jeux individuels tirés des cours de Licence 1 UIYA.">
  <meta name="theme-color" content="#07120a">
  <link rel="icon" type="image/svg+xml" href="assets/sprout.svg">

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
    <a class="logo logo--agro logo--devsquad" href="#top" aria-label="DevSquad Hackathon Agro, retour en haut"><img src="assets/sprout.svg" alt="" width="42" height="42"><span>DevSquad <b>Hackathon Agro</b></span></a>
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
    <a href="#programme" aria-label="Parcours"><span></span></a>
    <a href="#defis" aria-label="Matières"><span></span></a>
    <a href="#jeux" aria-label="Jeux"><span></span></a>
    <a href="#classement" aria-label="Classement"><span></span></a>
    <a href="#prix" aria-label="Progression"><span></span></a>
    <a href="#faq" aria-label="FAQ"><span></span></a>
    <a href="#inscription" aria-label="Inscription"><span></span></a>
  </nav>

  <!-- ===== Menu plein écran ===== -->
  <div class="menu" id="menu" aria-hidden="true">
    <div class="menu__top">
      <a class="logo logo--agro logo--devsquad" href="#top" aria-label="DevSquad Hackathon Agro, accueil"><img src="assets/sprout.svg" alt="" width="42" height="42"><span>DevSquad <b>Hackathon Agro</b></span></a>
      <button class="menu__close" id="menu-close" type="button">Fermer ✕</button>
    </div>
    <ol class="menu__list">
      <li><a href="#apropos"><small>01</small>À propos</a></li>
      <li><a href="#programme"><small>02</small>Parcours</a></li>
      <li><a href="#defis"><small>03</small>Matières</a></li>
      <li><a href="jeux.php"><small>04</small>Jeux</a></li>
      <li><a href="classement.php"><small>05</small>Classement</a></li>
      <li><a href="#prix"><small>06</small>Progression</a></li>
      <li><a href="#faq"><small>07</small>FAQ</a></li>
      <li><a href="#inscription"><small>08</small>Inscription</a></li>
      <?php if ($etudiant): ?>
        <li><a href="dashboard.php"><small>09</small>Mon dashboard</a></li>
        <li><a href="deconnexion.php"><small>10</small>Déconnexion</a></li>
      <?php endif; ?>
    </ol>
    <p class="menu__foot">DevSquad Hackathon Agro · Jeux pédagogiques solo</p>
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
        <div class="hero__bird hero__agro-mark-wrap">
          <div class="hero__blaze" aria-hidden="true"></div>
          <img class="hero__agro-mark" src="assets/sprout.svg" alt="Logo Agro : une jeune pousse et des épis de blé" width="400" height="400">
        </div>
      </div>

      <div class="hero__copy">
        <h1 class="hero__title">
          <span class="line" style="--i:0"><span>Révise tes cours,</span></span>
          <span class="line" style="--i:1"><span>relève les défis,</span></span>
          <span class="line" style="--i:2"><span>joue à ton rythme</span></span>
          <span class="line" style="--i:3"><span>sur DevSquad Hackathon Agro</span></span>
        </h1>

        <div class="hero__aside">
          <div>
            <p>Cinq jeux individuels inspirés des cours de Licence 1. Chaque étape te donne dix secondes pour répondre.</p>
            <div class="hero__row">
              <a class="btn btn--primary" href="<?= $etudiant ? 'dashboard.php' : 'inscription.php' ?>"><?= $etudiant ? 'Mon dashboard' : 'Je m\'inscris' ?></a>
              <div class="countdown">
                <p class="hero__date">5 jeux · 5 cours</p>
                <p class="countdown__line">10 étapes · 10 secondes chacune</p>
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
          <a href="#programme" aria-label="02 : Parcours">02</a>
          <a href="#defis" aria-label="03 : Matières">03</a>
          <a href="#jeux" aria-label="04 : Jeux">04</a>
          <a href="#classement" aria-label="05 : Classement">05</a>
          <a href="#prix" aria-label="06 : Progression">06</a>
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
        <span class="fill">Géodynamique</span><span class="dot">·</span><span>Biologie</span><span class="dot">·</span><span
          class="fill">Informatique</span><span class="dot">·</span><span>Recherche documentaire</span><span class="dot">·</span>
        <span class="fill">Géodynamique</span><span class="dot">·</span><span>Biologie</span><span class="dot">·</span><span
          class="fill">Informatique</span><span class="dot">·</span><span>Recherche documentaire</span>
      </div>
    </div>

    <!-- ===== Informations clés ===== -->
    <section class="section facts" id="infos" aria-label="Informations clés">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">i</span><span
              class="label__bar"></span><span>Infos</span></p>
        </div>
        <div class="row__body cols-4" data-stagger>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Format</p>
            <p class="fact__value">Jeu individuel</p>
          </div>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Temps</p>
            <p class="fact__value">10 s par étape</p>
          </div>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Défis</p>
            <p class="fact__value">5 jeux · 10 étapes</p>
          </div>
          <div class="cell fact" data-reveal>
            <p class="fact__label">Public</p>
            <p class="fact__value">Licence 1 · UIYA</p>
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
              <span class="line"><span>Les cours prennent vie.</span></span>
              <span class="line"><span><em>Un défi à la fois.</em></span></span>
            </h2>
            <div class="about__text lead" data-reveal style="--d:.2s">
              <p>DevSquad Hackathon Agro transforme les notions de Licence 1 en cinq jeux courts, jouables individuellement depuis ton tableau de bord.</p>
              <p>Choisis une matière, réponds aux étapes chronométrées et retrouve tes résultats dans le classement. Les jeux sont conçus à partir des cours fournis.</p>
            </div>
          </div>
          <div class="cell">
            <ol class="pillars" data-stagger>
              <li data-reveal><span class="pillars__num">i.</span>
                <div>
                  <h3>Réviser</h3>
                  <p>Retrouve les notions essentielles de tes cours dans des questions et des associations.</p>
                </div>
              </li>
              <li data-reveal><span class="pillars__num">ii.</span>
                <div>
                  <h3>Jouer en solo</h3>
                  <p>Chaque partie est personnelle : avance à ton rythme et joue directement depuis ton compte.</p>
                </div>
              </li>
              <li data-reveal><span class="pillars__num">iii.</span>
                <div>
                  <h3>Progresser</h3>
                  <p>Consulte ton score après chaque jeu et compare ta progression au classement UIYA.</p>
                </div>
              </li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Parcours de jeu ===== -->
    <section class="section" id="programme">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">02</span><span
              class="label__bar"></span><span>Parcours</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Ton parcours</span></span>
              <span class="line"><span><em>commence ici</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Crée ton compte, choisis un jeu et retrouve tes résultats dans ton espace joueur.</p>
          </div>
          <div class="cols-2">
            <article class="cell day" data-reveal>
              <div class="day__head">
                <h3 class="day__title">Avant la partie</h3><span class="day__date">Ton compte UIYA</span>
              </div>
              <ol class="timeline">
                <li><time>01</time>
                  <div><strong>Inscris-toi</strong><span>Renseigne ton nom, ton e-mail et un mot de passe.</span></div>
                </li>
                <li><time>02</time>
                  <div><strong>Connecte-toi</strong><span>Utilise l’adresse e-mail liée à ton compte.</span></div>
                </li>
                <li><time>03</time>
                  <div><strong>Choisis une matière</strong><span>Géologie, informatique, biologie ou recherche documentaire.</span></div>
                </li>
                <li class="is-key"><time>04</time>
                  <div><strong>Lance ton jeu</strong><span>Les règles et le chronomètre s’affichent avant la première étape.</span></div>
                </li>
              </ol>
            </article>
            <article class="cell day" data-reveal style="--d:.15s">
              <div class="day__head">
                <h3 class="day__title">Pendant la partie</h3><span class="day__date">10 secondes par étape</span>
              </div>
              <ol class="timeline">
                <li><time>10 s</time>
                  <div><strong>Lis la consigne</strong><span>Chaque question, paire ou mission possède son propre temps.</span></div>
                </li>
                <li><time>10</time>
                  <div><strong>Termine les étapes</strong><span>Les jeux comptent dix questions, séquences, paires ou missions.</span></div>
                </li>
                <li class="is-key"><time>FIN</time>
                  <div><strong>Consulte ton score</strong><span>Le résultat est enregistré et ton classement se met à jour.</span></div>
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
              class="label__bar"></span><span>Matières</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Quatre domaines</span></span>
              <span class="line"><span><em>à explorer</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Les cinq jeux couvrent quatre matières de Licence 1. Choisis un défi et entraîne-toi seul.</p>
          </div>
          <div class="cols-4 stack-sm" data-stagger>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">I</p>
              <h3>Géodynamique</h3>
              <p>Explore les couches terrestres, les séismes, les roches et les mouvements des plaques.</p>
            </article>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">II</p>
              <h3>Informatique</h3>
              <p>Associe le matériel informatique aux notions de Word et d’Excel.</p>
            </article>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">III</p>
              <h3>Biologie cellulaire</h3>
              <p>Révise le cycle cellulaire, la mitose, la méiose et les préparations microscopiques.</p>
            </article>
            <article class="cell challenge" data-reveal>
              <p class="challenge__num">IV</p>
              <h3>Recherche documentaire</h3>
              <p>Utilise les catalogues, les mots-clés et les opérateurs, puis évalue tes sources.</p>
            </article>
          </div>
          <p class="cell note" data-reveal>Les jeux sont individuels. Chaque joueur répond depuis son propre compte.</p>
        </div>
      </div>
    </section>

    <!-- ===== Jeux individuels tirés des cours ===== -->
    <section class="section" id="jeux">
      <div class="row">
        <div class="row__label"><p class="label" data-reveal="label"><span class="label__num">04</span><span class="label__bar"></span><span>Jeux</span></p></div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines"><span class="line"><span>Révise tes cours,</span></span><span class="line"><span><em>joue en solo</em></span></span></h2>
            <p class="lead" data-reveal style="--d:.2s">Cinq défis pédagogiques reliés aux cours de Licence 1. Chaque jeu comprend dix étapes et dix secondes par étape. Tes scores sont liés à ton compte UIYA.</p>
          </div>
          <div class="jeux-grille" data-stagger>
            <?php foreach (JEUX_AGRO as $slug => $jeu): ?>
              <?php $fiche = JEUX_FICHES[$jeu['nom']]; ?>
              <div class="cell" data-reveal><article class="game">
                <div class="game__top"><span class="game__icon" aria-hidden="true"><?= e($fiche['icon']) ?></span><span class="game__pts">10 étapes · 10 s chacune</span></div>
                <h3><?= e($jeu['nom']) ?></h3><p><?= e($fiche['resume']) ?></p>
                <p class="game__time"><a class="link-arrow" href="<?= e($jeu['chemin']) ?>">Jouer maintenant <span aria-hidden="true">→</span></a></p>
              </article></div>
            <?php endforeach; ?>
          </div>
          <p class="cell note" data-reveal><a class="link-arrow" href="jeux.php">Voir mes jeux et mes scores <span aria-hidden="true">→</span></a></p>
        </div>
      </div>
    </section>

    <!-- ===== Classement individuel ===== -->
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
            <p class="lead" data-reveal style="--d:.2s">Les scores des cinq jeux s’additionnent dans un classement individuel, actualisé après chaque partie.</p>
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
                  <th scope="col">Joueur</th>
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

    <!-- ===== Repères de progression ===== -->
    <section class="section" id="prix">
      <div class="row">
        <div class="row__label">
          <p class="label" data-reveal="label"><span class="label__num">06</span><span
              class="label__bar"></span><span>Progression</span></p>
        </div>
        <div class="row__body">
          <div class="cell head">
            <h2 class="h2" data-reveal="lines">
              <span class="line"><span>Quatre rangs</span></span>
              <span class="line"><span><em>pour progresser</em></span></span>
            </h2>
            <p class="lead" data-reveal style="--d:.2s">Chaque partie attribue un rang selon le score obtenu. Ces repères t’aident à suivre ta progression dans chaque jeu.</p>
          </div>
          <div class="cols-4" data-stagger>
            <article class="cell prize prize--gold" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/sprout.svg" alt="" width="400" height="400"></div>
              <p class="prize__rank">0 à 2 / 10</p>
              <h3>Débutant</h3>
              <p>Repère tes premières notions et continue à t’entraîner.</p>
            </article>
            <article class="cell prize prize--silver" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/sprout.svg" alt="" width="400" height="400"></div>
              <p class="prize__rank">3 à 5 / 10</p>
              <h3>Apprenti</h3>
              <p>Tu consolides tes connaissances étape après étape.</p>
            </article>
            <article class="cell prize prize--bronze" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/sprout.svg" alt="" width="400" height="400"></div>
              <p class="prize__rank">6 à 8 / 10</p>
              <h3>Confirmé</h3>
              <p>Tu maîtrises une bonne partie du cours associé au jeu.</p>
            </article>
            <article class="cell prize prize--fire" data-reveal>
              <div class="prize__media" data-reveal="clip"><img loading="lazy" src="assets/sprout.svg" alt="" width="400" height="400"></div>
              <p class="prize__rank">9 à 10 / 10</p>
              <h3>Expert</h3>
              <p>Excellent résultat sur les dix étapes de la partie.</p>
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
                <summary>À qui s’adresse la plateforme ?</summary>
                <p>DevSquad Hackathon Agro est conçue pour les étudiants de Licence 1 et les cours associés aux cinq jeux.</p>
              </details>
              <details>
                <summary>Puis-je jouer avec une équipe ?</summary>
                <p>Non. Chaque étudiant joue individuellement depuis son compte et conserve ses propres scores.</p>
              </details>
              <details>
                <summary>Combien de temps dure une étape ?</summary>
                <p>Chaque étape dure dix secondes. Une partie comprend dix questions, paires, séquences ou missions selon le jeu.</p>
              </details>
              <details>
                <summary>Comment créer un compte ?</summary>
                <p>Inscris-toi avec ton nom, tes prénoms, ton adresse e-mail et un mot de passe. L’e-mail sert ensuite à te connecter.</p>
              </details>
              <details>
                <summary>Peut-on rejouer à un jeu ?</summary>
                <p>Chaque jeu dispose d’une tentative par compte. Vérifie les règles avant de démarrer la partie.</p>
              </details>
              <details>
                <summary>Où voir ses résultats ?</summary>
                <p>Le dashboard affiche l’état de tes jeux et tes scores. Le classement présente les résultats des joueurs.</p>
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
          <img loading="lazy" src="assets/sprout.svg" alt="Logo Agro" width="400" height="400">
        </div>
        <h2 class="h2" data-reveal="lines">
          <span class="line"><span>Prêt à jouer ?</span></span>
          <span class="line"><span><em>Lance ton défi.</em></span></span>
        </h2>
        <p class="cta__text" data-reveal style="--d:.2s">Crée ton compte, choisis un jeu et révise les cours de Licence 1 à travers dix étapes chronométrées.</p>
        <div class="cta__actions" data-reveal style="--d:.3s">
          <a class="btn btn--primary" href="<?= $etudiant ? 'dashboard.php' : 'inscription.php' ?>">
            <?= $etudiant ? 'Mon dashboard' : 'Je m\'inscris' ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path d="M4 12h16M14 6l6 6-6 6" />
            </svg>
          </a>
          <a class="btn btn--ghost" href="#jeux">Découvrir les jeux</a>
        </div>
        <p class="cta__meta" data-reveal style="--d:.4s; margin-top: 28px">Jeu solo · 10 secondes par étape · UIYA</p>
      </div>
    </section>
  </main>

  <!-- ===== Pied de page ===== -->
  <footer class="footer">
    <div class="row">
      <a class="logo logo--agro logo--devsquad" href="#top" aria-label="DevSquad Hackathon Agro, retour en haut"><img src="assets/sprout.svg" alt="" width="42" height="42"><span>DevSquad <b>Hackathon Agro</b></span></a>
      <nav class="footer__links" aria-label="Liens du pied de page">
        <a href="#apropos">À propos</a>
        <a href="#programme">Parcours</a>
        <a href="#defis">Matières</a>
        <a href="jeux.php">Jeux</a>
        <a href="classement.php">Classement</a>
        <a href="#prix">Progression</a>
        <a href="#faq">FAQ</a>
      </nav>
      <p class="footer__copy">© 2026 DevSquad Hackathon Agro · Jeux pédagogiques solo</p>
    </div>
  </footer>

  <script src="<?= asset('js/ux.js') ?>" defer></script>
  <script src="<?= asset('js/main.js') ?>" defer></script>
</body>

</html>
