<?php
/**
 * Page du quiz « VRAI ou FAUX ».
 * Le HTML ne contient aucune bonne réponse : tout passe par les endpoints PHP.
 */

declare(strict_types=1);

require __DIR__ . '/api/config.php';
quiz_page_headers();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>VRAI ou FAUX — Quiz tech | Hackathon UIYA</title>
  <meta name="description" content="15 affirmations sur l'informatique, 20 secondes par question et un score sur 10. Le quiz VRAI ou FAUX du Hackathon UIYA.">
  <meta name="theme-color" content="#17140f">
  <link rel="icon" type="image/webp" href="assets/phoenix.webp">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/quiz.css">
</head>
<body class="quiz-page">
  <a class="skip-link" href="#jeu">Aller au jeu</a>

  <header class="qhead">
    <div class="qhead__inner">
      <a class="logo" href="index.html" aria-label="DevSquad, retour à l'accueil du hackathon">
        <span>Dev</span><span>Squad</span>
      </a>
      <div class="qhead__actions">
        <span class="qhead__tag">Quiz tech</span>
        <button class="qsound" id="sound-toggle" type="button" aria-pressed="true" aria-label="Couper les sons">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M11 5 6 9H3v6h3l5 4V5Z"/>
            <path d="M15.5 8.5a5 5 0 0 1 0 7"/>
            <path d="M18.5 5.5a9 9 0 0 1 0 13"/>
          </svg>
          <span class="qsound__label">Son</span>
        </button>
        <a class="qhead__back" href="index.html">Quitter</a>
      </div>
    </div>
  </header>

  <main class="qmain" id="jeu"
        data-duree="<?= (int) QUIZ_DUREE_SECONDES ?>"
        data-total="<?= (int) QUIZ_NB_QUESTIONS ?>"
        data-score-max="<?= (int) QUIZ_SCORE_MAX ?>"
        data-api="api">

    <!-- ================= ÉCRAN D'ACCUEIL ================= -->
    <section class="screen qhome is-active" id="screen-home" aria-labelledby="home-title">
      <div class="qhome__copy">
        <h1 class="qtitle" id="home-title">
          <span>Vrai</span>
          <span class="qtitle__or">ou</span>
          <span class="qtitle__faux">Faux</span>
        </h1>
        <p class="qhome__lead">
          <strong><?= (int) QUIZ_NB_QUESTIONS ?> affirmations</strong> sur l'informatique,
          <strong><?= (int) QUIZ_DUREE_SECONDES ?> secondes</strong> par question,
          et un score sur <strong><?= (int) QUIZ_SCORE_MAX ?></strong>.
        </p>

        <ul class="qfacts" aria-label="Règles du jeu">
          <li><strong><?= (int) QUIZ_NB_QUESTIONS ?></strong><span>questions</span></li>
          <li><strong><?= (int) QUIZ_DUREE_SECONDES ?> s</strong><span>par question</span></li>
          <li><strong><?= (int) QUIZ_SCORE_MAX ?></strong><span>points max</span></li>
        </ul>

        <div class="qhome__hint">
          <p>Une affirmation, deux choix : <span class="qkey">V</span> pour Vrai, <span class="qkey">F</span> pour Faux.</p>
          <p>Une bonne réponse rapporte des points. Une erreur ou un temps écoulé n'en retire pas.</p>
        </div>
      </div>

      <div class="qhome__panel">
        <form class="qform" id="start-form" novalidate>
          <div class="qform__head">
            <p class="qform__kicker">Prêt à jouer ?</p>
            <h2 class="qform__title">Lance la partie</h2>
          </div>

          <p class="qform__intro">
            Appuie sur Commencer, réponds aux <?= (int) QUIZ_NB_QUESTIONS ?> questions,
            et ton score s'enregistre automatiquement à la fin.
          </p>

          <button class="qbtn" type="submit" id="start-btn">
            <span class="qbtn__label">Commencer</span>
          </button>

          <p class="qform__legal">Une seule règle : réponds juste, et vite.</p>
        </form>
      </div>
    </section>

    <!-- ================= ÉCRAN DE JEU ================= -->
    <section class="screen qgame" id="screen-game" aria-labelledby="question-title" hidden>
      <div class="qgame__bar">
        <div class="qgame__meta">
          <p class="qgame__count">
            <span id="q-index">1</span><span class="qslash" aria-hidden="true">/</span><span id="q-total"><?= (int) QUIZ_NB_QUESTIONS ?></span>
          </p>
          <p class="qgame__theme">
            <span id="q-theme">Web</span>
            <span id="q-difficulty">Facile</span>
          </p>
        </div>

        <div class="qgame__score">
          <p class="qscore">
            <span class="qscore__value" id="score-live">0,0</span>
            <span class="qscore__max">/ <?= (int) QUIZ_SCORE_MAX ?></span>
          </p>
          <p class="qscore__label"><span id="good-live">0</span>/<?= (int) QUIZ_NB_QUESTIONS ?> bonnes</p>
        </div>

        <p class="qcombo" id="combo" hidden>
          Série <strong id="combo-value">2</strong>
        </p>
      </div>

      <div class="qprogress" id="q-progress" role="progressbar" aria-valuemin="0"
           aria-valuemax="<?= (int) QUIZ_NB_QUESTIONS ?>" aria-valuenow="0"
           aria-label="Progression de la partie">
        <span id="q-progress-fill"></span>
      </div>

      <div class="qtimer" id="qtimer">
        <div class="qtimer__head">
          <span>Temps restant</span>
          <span class="qtimer__value" id="timer-value"><?= (int) QUIZ_DUREE_SECONDES ?> s</span>
        </div>
        <div class="qtimer__track"><span id="timer-fill"></span></div>
      </div>

      <article class="qcard" id="qcard">
        <div class="qcard__top">
          <span class="qchip" id="card-theme">Web</span>
          <span class="qchip qchip--diff" id="card-diff">Facile</span>
        </div>

        <h2 class="qquestion" id="question-title" tabindex="-1">Chargement de la question…</h2>

        <div class="qanswers" id="qanswers">
          <button class="qanswer" id="btn-true" type="button" data-answer="true">
            <span class="qanswer__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
            </span>
            <span class="qanswer__label">Vrai</span>
            <kbd aria-hidden="true">V</kbd>
          </button>

          <button class="qanswer" id="btn-false" type="button" data-answer="false">
            <span class="qanswer__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </span>
            <span class="qanswer__label">Faux</span>
            <kbd aria-hidden="true">F</kbd>
          </button>
        </div>

        <div class="qfeedback" id="feedback" hidden aria-live="polite" aria-atomic="true">
          <div class="qfeedback__head">
            <span class="qfeedback__icon" id="feedback-icon" aria-hidden="true"></span>
            <div>
              <p class="qfeedback__verdict" id="feedback-verdict"></p>
              <p class="qfeedback__answer" id="feedback-answer"></p>
            </div>
          </div>
          <p class="qfeedback__text" id="feedback-text"></p>
          <div class="qfeedback__foot">
            <span class="qfeedback__time" id="feedback-time"></span>
            <button class="qbtn qbtn--ink" id="next-btn" type="button">
              <span id="next-label">Question suivante</span>
            </button>
          </div>
        </div>
      </article>

      <p class="qgame__hint">Raccourcis : <kbd>V</kbd> pour Vrai, <kbd>F</kbd> pour Faux, <kbd>Entrée</kbd> pour continuer.</p>
    </section>

    <!-- ================= ÉCRAN DE RÉSULTAT ================= -->
    <section class="screen qresult" id="screen-result" aria-labelledby="result-title" hidden>
      <div class="qresult__hero">
        <div class="qgrade">
          <p class="qgrade__score"><span id="final-score">0,0</span></p>
          <p class="qgrade__max">sur <?= (int) QUIZ_SCORE_MAX ?></p>
        </div>

        <div class="qresult__copy">
          <h2 class="qresult__title" id="result-title">Bien joué !</h2>
          <p class="qresult__text" id="final-message"></p>

          <div class="qresult__stats">
            <div><strong id="final-good">0</strong><span>/ <?= (int) QUIZ_NB_QUESTIONS ?> bonnes</span></div>
            <div><strong id="final-time">0:00</strong><span>temps total</span></div>
            <div><strong id="final-pseudo">—</strong><span>joueur</span></div>
          </div>

          <p class="qresult__saved">✓ Ton score a bien été enregistré.</p>

          <div class="qresult__actions">
            <a class="qbtn qbtn--ink" href="index.html">Quitter le quiz</a>
          </div>
        </div>
      </div>

      <div class="qrecap">
        <div class="qrecap__head">
          <h3>Le récap <span><?= (int) QUIZ_NB_QUESTIONS ?> questions</span></h3>
          <p>Chaque réponse, la bonne solution et une explication courte.</p>
        </div>
        <ol class="qrecap__list" id="recap-list"></ol>
      </div>
    </section>
  </main>

  <footer class="qfoot">
    <p>Hackathon UIYA · DevSquad</p>
    <p><a href="index.html">Retour au site</a></p>
  </footer>

  <!-- ================= MODALE D'ERREUR ================= -->
  <div class="qmodal" id="error-modal" hidden>
    <div class="qmodal__backdrop" aria-hidden="true"></div>
    <div class="qmodal__card" role="alertdialog" aria-modal="true" aria-labelledby="error-title" aria-describedby="error-text">
      <span class="qmodal__icon" aria-hidden="true">!</span>
      <h2 id="error-title">Oups, un imprévu</h2>
      <p id="error-text">Le service n'a pas répondu. Vérifie ta connexion puis réessaie.</p>
      <div class="qmodal__actions">
        <button class="qbtn qbtn--ink" id="error-retry" type="button">Réessayer</button>
        <button class="qbtn qbtn--ghost" id="error-home" type="button">Retour à l'accueil</button>
      </div>
    </div>
  </div>

  <p class="visually-hidden" id="sr-status" aria-live="polite" aria-atomic="true"></p>
  <canvas class="qconfetti" id="confetti" aria-hidden="true"></canvas>

  <noscript>
    <div class="qnoscript">Active JavaScript dans ton navigateur pour jouer au quiz.</div>
  </noscript>

  <script src="js/quiz.js" defer></script>
</body>
</html>
