<?php
/**
 * Page du jeu « Quiz Réseau & Linux ».
 * Accès réservé aux candidats connectés : le score doit être rattaché
 * à un compte pour compter au classement général.
 */

declare(strict_types=1);

require __DIR__ . '/../../../includes/auth.php';

$etudiant = auth_exiger('../../../');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<link rel="icon" href="../../../assets/phoenix.webp">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#000000">
<meta name="description" content="Quiz Réseau &amp; Linux : commandes Linux, ports réseau, Windows et Linux. 10 questions, 15 secondes chacune.">
<title>Quiz Réseau &amp; Linux — Dev Edition</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700;800&family=Orbitron:wght@500;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('../qcm-ultime/hackjeu.css') ?>">
<link rel="stylesheet" href="<?= asset('reseau-linux.css') ?>">
<?php chargement_tete('../../../'); ?>
</head>
<body data-joueur="<?= (int) $etudiant['id_etudiant'] ?>">
  <?php chargement_ecran(filiere_du_script(), '../../../'); ?>

<canvas id="fx" aria-hidden="true"></canvas>
<div class="glow" id="glow" aria-hidden="true"></div>
<div class="scanline" aria-hidden="true"></div>
<div class="hud-frame" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

<!-- Barre de statut -->
<header class="statusbar" aria-hidden="true">
  <span class="dots"><i></i><i></i><i></i></span>
  <span class="path">SYS://reseau-linux <b>[ONLINE]</b></span>
  <span class="stat">BEST <b id="best-value">–</b></span>
</header>

<!-- ACCUEIL -->
<main id="home-screen" class="screen active">
  <div class="home-content">
    <div class="orbit" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="badge reveal" style="--d:.05s">QUIZ · NIVEAU MOYEN</div>
    <h1 class="title reveal" style="--d:.15s">RÉSEAU<span class="title-accent" data-text="&amp; LINUX">&amp; LINUX</span></h1>
    <p class="boot reveal" id="boot" aria-hidden="true" style="--d:.3s"></p>
    <p class="subtitle reveal" style="--d:.4s">
      <strong>10 questions</strong>, <strong>15 secondes</strong> de réflexion chacune.<br>
      <strong>+2 points</strong> par bonne réponse, pour un total de <strong>20 points</strong>.<br>
      Pas de pause. Pas de retour en arrière.
    </p>
    <noscript><p class="subtitle"><strong>Active JavaScript dans ton navigateur pour jouer.</strong></p></noscript>
    <button id="start-btn" class="neon-btn reveal" style="--d:.55s">JOUER</button>
    <p class="hint reveal" style="--d:.7s">Touches <kbd>A</kbd> <kbd>B</kbd> <kbd>C</kbd> <kbd>D</kbd> ou <kbd>1</kbd>–<kbd>4</kbd> &nbsp;·&nbsp; <kbd>Entrée</kbd> pour lancer</p>
    <p class="hint reveal" style="--d:.8s">
      Candidat : <b><?= htmlspecialchars($etudiant['prenoms'] . ' ' . $etudiant['nom'], ENT_QUOTES, 'UTF-8') ?></b>
      &nbsp;·&nbsp; <a class="lien-retour" href="../../../dashboard.php">Retour au dashboard</a>
    </p>
  </div>
</main>

<!-- JEU -->
<section id="game-screen" class="screen pre" aria-live="polite">
  <div class="game-header">
    <div class="progress-text">Q<span id="q-num">1</span><em>/10</em></div>
    <div class="streak" id="streak" title="Score en cours">SCORE <span id="streak-num">0</span></div>
    <div class="timer-wrap" id="timer-wrap">
      <svg viewBox="0 0 80 80" aria-hidden="true">
        <defs>
          <linearGradient id="ring-grad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#ffb066"/>
            <stop offset="1" stop-color="#ff6600"/>
          </linearGradient>
        </defs>
        <circle class="ring-bg" cx="40" cy="40" r="35"/>
        <circle class="ring" id="time-ring" cx="40" cy="40" r="35"/>
      </svg>
      <span class="timer" id="timer">15.0</span>
    </div>
  </div>
  <div class="progress-bar"><div class="progress-fill" id="progress-fill"></div></div>

  <div class="question-container" id="question-container">
    <div class="q-category" id="q-category"></div>
    <h2 class="question-text" id="question-text"></h2>
    <div class="answers" id="answers"></div>
  </div>
</section>

<!-- SCORE -->
<section id="score-screen" class="screen">
  <div class="score-content">
    <h2 class="score-title reveal" style="--d:.05s">RAPPORT FINAL</h2>
    <div class="score-display reveal" style="--d:.15s">
      <span id="score-value">0</span><span class="score-total">/20</span>
    </div>
    <div class="meter reveal" id="meter" aria-hidden="true" style="--d:.25s"></div>
    <div class="rank reveal" id="rank" style="--d:.4s"></div>
    <p class="score-message reveal" id="score-message" style="--d:.5s"></p>
    <ul class="corrections reveal" id="corrections" style="--d:.6s" aria-label="Correction des erreurs" hidden></ul>
    <button id="home-btn" class="neon-btn reveal" style="--d:.65s">Voir le classement</button>
  </div>
</section>

<div class="countdown" id="countdown" aria-hidden="true"><span id="cd-num"></span></div>
<div class="feedback" id="feedback" role="status"></div>

<script src="<?= asset('../../../js/ux.js') ?>"></script>
<script src="<?= asset('../../../js/epreuve.js') ?>"></script>
<script src="<?= asset('jeu.js') ?>"></script>
<?php surveillance_balises(auth_etudiant(), 'epreuve'); ?></body>
</html>