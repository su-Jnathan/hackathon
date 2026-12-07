/**
 * Quiz « VRAI ou FAUX » — logique navigateur.
 *
 * Le JS ne connaît AUCUNE réponse : il affiche la question renvoyée par PHP,
 * envoie le choix du joueur, puis affiche le verdict calculé côté serveur.
 * Le score affiché provient toujours du serveur.
 */

(() => {
  "use strict";

  const app = document.querySelector(".qmain");
  if (!app) return;

  const CONFIG = {
    duree: Number(app.dataset.duree) || 20,
    total: Number(app.dataset.total) || 15,
    scoreMax: Number(app.dataset.scoreMax) || 10,
    api: (app.dataset.api || "api").replace(/\/+$/, ""),
  };

  const reduceMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;

  /* ============================================================
     RÉFÉRENCES DOM
     ============================================================ */
  const $ = (id) => document.getElementById(id);

  const screens = {
    home: $("screen-home"),
    game: $("screen-game"),
    result: $("screen-result"),
  };

  const startForm = $("start-form");
  const startBtn = $("start-btn");
  const soundToggle = $("sound-toggle");

  const qIndex = $("q-index");
  const qTotal = $("q-total");
  const qTheme = $("q-theme");
  const qDifficulty = $("q-difficulty");
  const scoreLive = $("score-live");
  const goodLive = $("good-live");
  const combo = $("combo");
  const comboValue = $("combo-value");
  const progress = $("q-progress");
  const progressFill = $("q-progress-fill");
  const timer = $("qtimer");
  const timerValue = $("timer-value");
  const timerFill = $("timer-fill");
  const card = $("qcard");
  const cardTheme = $("card-theme");
  const cardDiff = $("card-diff");
  const questionTitle = $("question-title");
  const answers = $("qanswers");
  const btnTrue = $("btn-true");
  const btnFalse = $("btn-false");
  const feedback = $("feedback");
  const feedbackVerdict = $("feedback-verdict");
  const feedbackAnswer = $("feedback-answer");
  const feedbackText = $("feedback-text");
  const feedbackTime = $("feedback-time");
  const nextBtn = $("next-btn");
  const nextLabel = $("next-label");

  const finalScore = $("final-score");
  const finalGood = $("final-good");
  const finalTime = $("final-time");
  const finalPseudo = $("final-pseudo");
  const finalMessage = $("final-message");
  const resultTitle = $("result-title");
  const recapList = $("recap-list");

  const errorModal = $("error-modal");
  const errorTitle = $("error-title");
  const errorText = $("error-text");
  const errorRetry = $("error-retry");
  const errorHome = $("error-home");
  const errorActions = errorModal.querySelector(".qmodal__actions");
  const srStatus = $("sr-status");
  const confettiCanvas = $("confetti");

  /* ============================================================
     ÉTAT
     ============================================================ */
  const state = {
    token: null,
    pseudo: "",
    question: null,
    total: CONFIG.total,
    score: 0,
    bonnes: 0,
    serie: 0,
    locked: true,
    busy: false,
    finished: false,
    timerRAF: 0,
    timerDuration: CONFIG.duree * 1000,
    sound: true,
    retry: null,
    lastFocus: null,
    confettiTimer: 0,
    announceTimer: 0,
  };

  let audioCtx = null;
  let confettiRun = 0;

  /* ============================================================
     UTILITAIRES
     ============================================================ */
  const formatScore = (value) => {
    const n = Number(value);
    return (Number.isFinite(n) ? n : 0).toFixed(1).replace(".", ",");
  };

  const formatDuration = (ms) => {
    const totalSeconds = Math.max(0, Math.round(Number(ms) / 1000));
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;
    return `${minutes}:${String(seconds).padStart(2, "0")}`;
  };

  const formatSeconds = (ms) =>
    `${(Math.max(0, Number(ms)) / 1000).toFixed(1).replace(".", ",")} s`;

  const capitalize = (value) => {
    const text = String(value || "");
    return text ? text.charAt(0).toUpperCase() + text.slice(1) : "";
  };

  function announce(message) {
    window.clearTimeout(state.announceTimer);
    srStatus.textContent = "";
    state.announceTimer = window.setTimeout(() => {
      srStatus.textContent = message;
    }, 40);
  }

  function focusScreenHeading(name) {
    const screen = screens[name];
    if (!screen) return;
    const heading = screen.querySelector("h1, h2");
    if (!heading) return;
    heading.setAttribute("tabindex", "-1");
    heading.focus({ preventScroll: true });
  }

  function showScreen(name, { focus = true } = {}) {
    Object.entries(screens).forEach(([key, screen]) => {
      const active = key === name;
      screen.hidden = !active;
      if (active) {
        screen.classList.remove("is-active");
        // Force le navigateur à rejouer l'animation d'entrée.
        void screen.offsetWidth;
        screen.classList.add("is-active");
      } else {
        screen.classList.remove("is-active");
      }
    });

    if (focus) focusScreenHeading(name);
    window.scrollTo({ top: 0, behavior: reduceMotion ? "auto" : "smooth" });
  }

  /* ============================================================
     SON (WebAudio, sans fichier externe)
     ============================================================ */
  function loadSoundPref() {
    try {
      return window.localStorage.getItem("quiz-son") !== "off";
    } catch {
      return true;
    }
  }

  function saveSoundPref(on) {
    try {
      window.localStorage.setItem("quiz-son", on ? "on" : "off");
    } catch {
      /* localStorage indisponible : on garde juste le choix en mémoire. */
    }
  }

  function updateSoundButton() {
    soundToggle.setAttribute("aria-pressed", String(state.sound));
    soundToggle.setAttribute(
      "aria-label",
      state.sound ? "Couper les sons" : "Activer les sons",
    );
  }

  function ensureAudio() {
    if (!state.sound) return null;
    try {
      if (!audioCtx) {
        const AudioCtor = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtor) return null;
        audioCtx = new AudioCtor();
      }
      if (audioCtx.state === "suspended") {
        audioCtx.resume().catch(() => {});
      }
      return audioCtx;
    } catch {
      return null;
    }
  }

  function tone(frequency, delay, duration, type = "sine", volume = 0.032) {
    const ctx = ensureAudio();
    if (!ctx) return;
    try {
      const startAt = ctx.currentTime + delay;
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = type;
      osc.frequency.setValueAtTime(frequency, startAt);
      gain.gain.setValueAtTime(0.0001, startAt);
      gain.gain.exponentialRampToValueAtTime(volume, startAt + 0.012);
      gain.gain.exponentialRampToValueAtTime(0.0001, startAt + duration);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(startAt);
      osc.stop(startAt + duration + 0.03);
    } catch {
      /* Le son ne doit jamais bloquer le jeu. */
    }
  }

  function soundCorrect() {
    tone(660, 0, 0.08);
    tone(990, 0.07, 0.13);
  }

  function soundWrong() {
    tone(200, 0, 0.11, "triangle", 0.036);
    tone(140, 0.09, 0.18, "triangle", 0.03);
  }

  function soundFinish() {
    tone(523.25, 0, 0.1);
    tone(659.25, 0.09, 0.1);
    tone(783.99, 0.18, 0.2);
  }

  /* ============================================================
     API
     ============================================================ */
  class QuizError extends Error {
    constructor(message, status = 0) {
      super(message);
      this.name = "QuizError";
      this.status = status;
    }
  }

  async function request(endpoint, options = {}) {
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 12000);

    let response;
    try {
      response = await fetch(`${CONFIG.api}/${endpoint}`, {
        ...options,
        cache: "no-store",
        credentials: "same-origin",
        signal: controller.signal,
      });
    } catch (error) {
      if (error && error.name === "AbortError") {
        throw new QuizError(
          "Le serveur met trop de temps à répondre. Réessaie dans un instant.",
          0,
        );
      }
      throw new QuizError(
        "Impossible de joindre le serveur. Vérifie ta connexion.",
        0,
      );
    } finally {
      window.clearTimeout(timeout);
    }

    let raw = "";
    try {
      raw = await response.text();
    } catch {
      throw new QuizError(
        "La réponse du serveur est illisible.",
        response.status,
      );
    }

    let data = null;
    if (raw) {
      try {
        data = JSON.parse(raw);
      } catch {
        data = null;
      }
    }

    if (!response.ok || !data || data.ok !== true) {
      const message =
        data && typeof data.erreur === "string" && data.erreur
          ? data.erreur
          : "Le serveur a rencontré un problème. Réessaie dans un instant.";
      throw new QuizError(message, response.status);
    }

    return data;
  }

  const apiPost = (endpoint, payload) =>
    request(endpoint, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(payload),
    });

  /* ============================================================
     MODALE D'ERREUR
     ============================================================ */
  function showError(options = {}) {
    const retry = typeof options.retry === "function" ? options.retry : null;
    state.retry = retry;
    state.lastFocus = document.activeElement;

    errorTitle.textContent = options.title || "Oups, un imprévu";
    errorText.textContent =
      options.message ||
      "Le service n’a pas répondu. Vérifie ta connexion puis réessaie.";
    errorRetry.hidden = !retry;
    errorHome.hidden = false;
    errorHome.textContent = options.homeLabel || "Retour à l’accueil";
    errorActions.classList.toggle("is-single", !retry);

    errorModal.hidden = false;
    document.body.classList.add("is-modal-open");

    if (retry) {
      errorRetry.focus();
    } else {
      errorHome.focus();
    }
  }

  function closeError() {
    if (errorModal.hidden) return;
    errorModal.hidden = true;
    document.body.classList.remove("is-modal-open");
    state.retry = null;

    const previous = state.lastFocus;
    state.lastFocus = null;
    if (
      previous &&
      document.contains(previous) &&
      typeof previous.focus === "function"
    ) {
      previous.focus({ preventScroll: true });
    }
  }

  function goHomeFromError() {
    closeError();
    resetToHome();
  }

  function handleGameError(error, retry, title) {
    const status = error instanceof QuizError ? error.status : 0;
    const definitive = [400, 404, 409, 410].includes(status);
    showError({
      title: title || "Un problème est survenu",
      message:
        error && error.message ? error.message : "Le service n’a pas répondu.",
      retry: definitive ? null : retry,
      homeLabel: definitive ? "Nouvelle partie" : "Retour à l’accueil",
    });
  }

  /* ============================================================
     ACCUEIL
     ============================================================ */
  function setButtonBusy(button, busy, label) {
    if (!button) return;
    button.disabled = busy;
    button.classList.toggle("is-busy", busy);
    button.setAttribute("aria-busy", String(busy));
    const labelEl = button.querySelector(".qbtn__label");
    if (labelEl && label) labelEl.textContent = label;
  }

  function resetLiveUi() {
    state.score = 0;
    state.bonnes = 0;
    state.serie = 0;
    scoreLive.textContent = formatScore(0);
    scoreLive.classList.remove("is-bumping");
    goodLive.textContent = "0";
    combo.hidden = true;
    comboValue.textContent = "2";
    progressFill.style.transform = "scaleX(0)";
    progress.setAttribute("aria-valuenow", "0");
    timer.classList.remove("is-low");
    timerValue.textContent = `${CONFIG.duree} s`;
    timerFill.style.transform = "scaleX(1)";
    qIndex.textContent = "1";
    qTotal.textContent = String(CONFIG.total);
    questionTitle.textContent = "Chargement de la question…";
    feedback.hidden = true;
    feedback.className = "qfeedback";
    nextBtn.dataset.mode = "next";
    nextLabel.textContent = "Question suivante";
    answers.classList.remove("is-locked");
    [btnTrue, btnFalse].forEach((button) => {
      button.disabled = false;
      button.classList.remove("is-correct", "is-wrong", "is-dim");
    });
    recapList.textContent = "";
    finalScore.textContent = formatScore(0);
    finalGood.textContent = "0";
    finalTime.textContent = "0:00";
    finalPseudo.textContent = "—";
  }

  function resetToHome() {
    stopTimer();
    clearConfetti();
    state.token = null;
    state.pseudo = "";
    state.question = null;
    state.locked = true;
    state.busy = false;
    state.finished = false;
    state.retry = null;

    resetLiveUi();
    showScreen("home");
    announce("Retour à l’accueil.");
  }

  /* ============================================================
     DÉMARRAGE
     ============================================================ */
  async function startGame() {
    if (state.busy) return;

    state.busy = true;
    setButtonBusy(startBtn, true, "Préparation…");
    closeError();
    clearConfetti();
    if (state.sound) ensureAudio();

    try {
      const data = await apiPost("start.php", {});

      state.token = data.token;
      state.pseudo = data.pseudo;
      state.question = null;
      state.total = Number(data.total) || CONFIG.total;
      state.locked = false;
      state.finished = false;
      state.bonnes = 0;
      state.serie = 0;
      state.score = 0;

      resetLiveUi();
      qTotal.textContent = String(state.total);
      showScreen("game");
      renderQuestion(data.question);
    } catch (error) {
      handleGameError(error, startGame, "Impossible de lancer la partie");
    } finally {
      state.busy = false;
      setButtonBusy(startBtn, false, "Commencer");
    }
  }

  /* ============================================================
     QUESTION ET CHRONO
     ============================================================ */
  function renderQuestion(question) {
    state.question = question;
    state.locked = false;
    state.timerDuration = CONFIG.duree * 1000;

    qIndex.textContent = String(question.numero);
    qTotal.textContent = String(question.total);
    qTheme.textContent = question.theme;
    qDifficulty.textContent = capitalize(question.difficulte);
    cardTheme.textContent = question.theme;
    cardDiff.textContent = capitalize(question.difficulte);
    questionTitle.textContent = question.enonce;

    feedback.hidden = true;
    feedback.className = "qfeedback";
    nextBtn.dataset.mode = "next";
    nextLabel.textContent = "Question suivante";
    nextBtn.disabled = false;
    nextBtn.removeAttribute("aria-busy");

    answers.classList.remove("is-locked");
    [btnTrue, btnFalse].forEach((button) => {
      button.disabled = false;
      button.classList.remove("is-correct", "is-wrong", "is-dim");
    });

    progressFill.style.transform = `scaleX(${(question.numero / question.total).toFixed(4)})`;
    progress.setAttribute("aria-valuenow", String(question.numero));

    card.classList.remove("is-entering");
    void card.offsetWidth;
    card.classList.add("is-entering");

    questionTitle.focus({ preventScroll: true });
    announce(
      `Question ${question.numero} sur ${question.total}. ${capitalize(question.difficulte)}.`,
    );

    startTimer(question);
  }

  function stopTimer() {
    if (state.timerRAF) {
      window.cancelAnimationFrame(state.timerRAF);
      state.timerRAF = 0;
    }
  }

  function startTimer(question) {
    stopTimer();
    timer.classList.remove("is-low");

    let duration = Number(question.expire_at) - Number(question.server_time);
    if (!Number.isFinite(duration)) duration = CONFIG.duree * 1000;
    duration = Math.max(0, Math.min(duration, CONFIG.duree * 1000));
    state.timerDuration = duration || CONFIG.duree * 1000;

    if (duration <= 0) {
      timerValue.textContent = "0 s";
      timerFill.style.transform = "scaleX(0)";
      timer.classList.add("is-low");
      submitAnswer(null, true);
      return;
    }

    const deadline = performance.now() + duration;
    let lastSecond = -1;
    timerFill.style.transform = "scaleX(1)";
    timerValue.textContent = `${Math.ceil(duration / 1000)} s`;

    const tick = (now) => {
      const remaining = Math.max(0, deadline - now);
      const ratio = remaining / state.timerDuration;
      timerFill.style.transform = `scaleX(${ratio.toFixed(4)})`;

      const seconds = Math.ceil(remaining / 1000);
      if (seconds !== lastSecond) {
        lastSecond = seconds;
        timerValue.textContent = `${seconds} s`;
      }

      timer.classList.toggle("is-low", remaining <= 5000);

      if (remaining <= 0) {
        stopTimer();
        if (!state.locked) submitAnswer(null, true);
        return;
      }

      state.timerRAF = window.requestAnimationFrame(tick);
    };

    state.timerRAF = window.requestAnimationFrame(tick);
  }

  function lockAnswers() {
    answers.classList.add("is-locked");
    btnTrue.disabled = true;
    btnFalse.disabled = true;
  }

  async function submitAnswer(value, fromTimer = false) {
    if (state.locked || !state.token || !state.question) return;

    state.locked = true;
    stopTimer();
    lockAnswers();

    try {
      const data = await apiPost("answer.php", {
        token: state.token,
        id_question: state.question.id,
        reponse: value,
      });

      state.bonnes = Number(data.bonnes_reponses) || 0;
      state.serie = Number(data.serie) || 0;
      updateLiveScore(state.bonnes, data.score_dix, state.serie, true);
      showFeedback(data, value);

      if (data.correct) {
        soundCorrect();
      } else {
        soundWrong();
      }

      const verdict = data.correct
        ? "Bonne réponse"
        : data.timeout
          ? "Temps écoulé"
          : "Mauvaise réponse";
      announce(
        `${verdict}. La bonne réponse était ${data.bonne_reponse ? "vrai" : "faux"}. ${data.explication}`,
      );

      nextBtn.dataset.mode = data.termine ? "finish" : "next";
      nextLabel.textContent = data.termine
        ? "Voir mon score"
        : "Question suivante";
      nextBtn.disabled = false;
      nextBtn.focus({ preventScroll: false });
    } catch (error) {
      state.locked = false;
      handleGameError(
        error,
        () => {
          state.locked = false;
          submitAnswer(value, fromTimer);
        },
        "Réponse non enregistrée",
      );
    }
  }

  function showFeedback(data, value) {
    const correctButton = data.bonne_reponse ? btnTrue : btnFalse;
    correctButton.classList.add("is-correct");

    if (value !== null) {
      const chosenButton = value ? btnTrue : btnFalse;
      if (data.correct) {
        chosenButton.classList.add("is-correct");
      } else {
        chosenButton.classList.add("is-wrong");
      }
    }

    [btnTrue, btnFalse].forEach((button) => {
      if (
        !button.classList.contains("is-correct") &&
        !button.classList.contains("is-wrong")
      ) {
        button.classList.add("is-dim");
      }
    });

    feedback.hidden = false;
    feedback.className = `qfeedback ${data.correct ? "is-correct" : "is-wrong"}`;
    feedbackVerdict.textContent = data.correct
      ? "Bonne réponse !"
      : data.timeout
        ? "Temps écoulé"
        : "Raté";
    feedbackAnswer.textContent = `La bonne réponse était : ${data.bonne_reponse ? "VRAI" : "FAUX"}.`;
    feedbackText.textContent = data.explication;
    feedbackTime.textContent = data.timeout
      ? "Aucune réponse dans le temps imparti"
      : `Répondu en ${formatSeconds(data.temps_reponse_ms)}`;

    if (value !== null) {
      feedbackTime.textContent += data.deja_repondu
        ? " · réponse déjà enregistrée"
        : "";
    }
  }

  function updateLiveScore(bonnes, score, serie, animate) {
    const previous = state.score;
    const nextScore = Number(score) || 0;

    state.bonnes = bonnes;
    state.serie = serie;
    state.score = nextScore;
    goodLive.textContent = String(bonnes);

    if (serie >= 2) {
      combo.hidden = false;
      comboValue.textContent = String(serie);
    } else {
      combo.hidden = true;
    }

    if (!animate || reduceMotion || Math.abs(nextScore - previous) < 0.001) {
      scoreLive.textContent = formatScore(nextScore);
      return;
    }

    const startedAt = performance.now();
    const duration = 420;
    scoreLive.classList.remove("is-bumping");
    void scoreLive.offsetWidth;
    scoreLive.classList.add("is-bumping");

    const tick = (now) => {
      const progressValue = Math.min(1, (now - startedAt) / duration);
      const eased = 1 - Math.pow(1 - progressValue, 3);
      scoreLive.textContent = formatScore(
        previous + (nextScore - previous) * eased,
      );
      if (progressValue < 1) {
        window.requestAnimationFrame(tick);
      } else {
        scoreLive.textContent = formatScore(nextScore);
      }
    };
    window.requestAnimationFrame(tick);
  }

  /* ============================================================
     QUESTION SUIVANTE / FIN
     ============================================================ */
  async function nextQuestion() {
    if (!state.token || state.busy) return;

    if (nextBtn.dataset.mode === "finish") {
      finishGame();
      return;
    }

    state.busy = true;
    nextBtn.disabled = true;
    nextBtn.setAttribute("aria-busy", "true");

    let data;
    try {
      data = await apiPost("next.php", { token: state.token });
    } catch (error) {
      state.busy = false;
      nextBtn.disabled = false;
      nextBtn.removeAttribute("aria-busy");
      handleGameError(error, nextQuestion, "Impossible de charger la question");
      return;
    }

    state.busy = false;
    nextBtn.removeAttribute("aria-busy");

    if (data.termine) {
      finishGame();
      return;
    }

    state.bonnes = Number(data.bonnes_reponses) || 0;
    state.serie = Number(data.serie) || 0;
    updateLiveScore(state.bonnes, data.score_dix, state.serie, false);
    renderQuestion(data.question);
  }

  async function finishGame() {
    if (!state.token || state.finished || state.busy) return;

    state.busy = true;
    state.locked = true;
    stopTimer();

    try {
      const data = await apiPost("finish.php", { token: state.token });
      state.finished = true;
      renderResult(data);
      showScreen("result");
      soundFinish();

      if (Number(data.score_dix) >= 7) {
        state.confettiTimer = window.setTimeout(() => {
          state.confettiTimer = 0;
          launchConfetti();
        }, 320);
      }
    } catch (error) {
      handleGameError(error, finishGame, "Impossible de récupérer ton score");
    } finally {
      state.busy = false;
    }
  }

  function renderResult(data) {
    const score = Number(data.score_dix) || 0;
    finalScore.textContent = formatScore(score);
    finalGood.textContent = String(data.bonnes_reponses);
    finalTime.textContent = formatDuration(data.temps_total_ms);
    finalPseudo.textContent = data.pseudo || state.pseudo || "Joueur";

    let title = "Continue !";
    let message =
      "L’informatique est vaste. Lis le récap pour découvrir l’explication de chaque réponse.";

    if (score >= 10) {
      title = "Sans faute !";
      message = "15 bonnes réponses sur 15. Tu maîtrises le sujet.";
    } else if (score >= 8) {
      title = "Excellent !";
      message =
        "Très solide. Encore un petit effort pour décrocher le sans-faute.";
    } else if (score >= 6) {
      title = "Bien joué !";
      message =
        "Une bonne base. Les explications du récap te permettront de viser plus haut.";
    } else if (score >= 4) {
      title = "Pas mal !";
      message =
        "Tu progresses. Prends le temps de lire les explications de chaque réponse dans le récap.";
    }

    resultTitle.textContent = title;
    finalMessage.textContent = message;

    renderRecap(data.recap || []);
    announce(
      `Partie terminée. Score ${formatScore(score)} sur ${CONFIG.scoreMax}. ${data.bonnes_reponses} bonnes réponses sur ${data.total}.`,
    );
  }

  function renderRecap(recap) {
    recapList.textContent = "";

    recap.forEach((item, index) => {
      const row = document.createElement("li");
      row.className = "qrecap__item";
      row.style.setProperty("--i", String(index));

      const num = document.createElement("span");
      num.className = "qrecap__num";
      num.textContent = String(item.numero).padStart(2, "0");

      const body = document.createElement("div");
      const enonce = document.createElement("p");
      enonce.className = "qrecap__enonce";
      enonce.textContent = item.enonce;

      const meta = document.createElement("p");
      meta.className = "qrecap__meta";

      const yourAnswer = document.createElement("span");
      yourAnswer.className = item.correct ? "is-good" : "is-bad";
      yourAnswer.textContent = item.timeout
        ? "Ta réponse : temps écoulé"
        : `Ta réponse : ${item.reponse_joueur ? "VRAI" : "FAUX"}`;

      const goodAnswer = document.createElement("span");
      goodAnswer.className = "is-good";
      goodAnswer.textContent = `Bonne réponse : ${item.bonne_reponse ? "VRAI" : "FAUX"}`;

      const theme = document.createElement("span");
      theme.className = "qrecap__theme";
      theme.textContent = item.theme;

      meta.append(yourAnswer, goodAnswer, theme);

      const explanation = document.createElement("p");
      explanation.className = "qrecap__exp";
      explanation.textContent = item.explication;

      body.append(enonce, meta, explanation);

      const status = document.createElement("span");
      status.className = `qrecap__status ${item.correct ? "is-good" : "is-bad"}`;
      status.textContent = item.correct ? "Juste" : "Faux";
      status.setAttribute("role", "img");
      status.setAttribute(
        "aria-label",
        item.correct ? "Bonne réponse" : "Mauvaise réponse",
      );

      row.append(num, body, status);
      recapList.append(row);
    });
  }

  /* ============================================================
     CONFETTIS (canvas, sans librairie)
     ============================================================ */
  function clearConfetti() {
    confettiRun += 1;
    if (state.confettiTimer) {
      window.clearTimeout(state.confettiTimer);
      state.confettiTimer = 0;
    }
    confettiCanvas.classList.remove("is-active");
    const ctx = confettiCanvas.getContext("2d");
    if (ctx) {
      ctx.setTransform(1, 0, 0, 1, 0, 0);
      ctx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
    }
  }

  function launchConfetti() {
    if (reduceMotion) return;
    const ctx = confettiCanvas.getContext("2d");
    if (!ctx) return;

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const width = window.innerWidth;
    const height = window.innerHeight;
    confettiCanvas.width = Math.floor(width * dpr);
    confettiCanvas.height = Math.floor(height * dpr);
    confettiCanvas.classList.add("is-active");

    const colors = [
      "#f0691a",
      "#f2efe5",
      "#6bdcab",
      "#ff9285",
      "#1b1813",
      "#f0691a",
    ];
    const count = Math.min(170, Math.max(70, Math.round(width / 7)));
    const pieces = Array.from({ length: count }, () => ({
      x: Math.random() * width,
      y: -Math.random() * height * 0.35 - 10,
      vx: (Math.random() - 0.5) * 4.4,
      vy: 2.2 + Math.random() * 4.8,
      w: 5 + Math.random() * 7,
      h: 8 + Math.random() * 8,
      rotation: Math.random() * Math.PI * 2,
      vr: (Math.random() - 0.5) * 0.28,
      color: colors[Math.floor(Math.random() * colors.length)],
    }));

    const run = ++confettiRun;
    const startedAt = performance.now();
    const total = 3000;

    const frame = (now) => {
      if (run !== confettiRun) return;
      const elapsed = now - startedAt;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, width, height);
      ctx.globalAlpha = Math.max(
        0,
        Math.min(1, 1 - Math.max(0, elapsed - total * 0.62) / (total * 0.38)),
      );

      pieces.forEach((piece) => {
        piece.vy += 0.085;
        piece.x += piece.vx;
        piece.y += piece.vy;
        piece.rotation += piece.vr;
        ctx.save();
        ctx.translate(piece.x, piece.y);
        ctx.rotate(piece.rotation);
        ctx.fillStyle = piece.color;
        ctx.fillRect(-piece.w / 2, -piece.h / 2, piece.w, piece.h);
        ctx.restore();
      });

      ctx.globalAlpha = 1;

      if (elapsed < total) {
        window.requestAnimationFrame(frame);
      } else {
        confettiCanvas.classList.remove("is-active");
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
      }
    };

    window.requestAnimationFrame(frame);
  }

  /* ============================================================
     ÉVÉNEMENTS
     ============================================================ */
  // Le formulaire est absent lorsque l'épreuve a déjà été jouée :
  // la page affiche alors le score obtenu à la place du bouton.
  if (startForm) {
    startForm.addEventListener("submit", (event) => {
      event.preventDefault();
      startGame();
    });
  }

  soundToggle.addEventListener("click", () => {
    state.sound = !state.sound;
    saveSoundPref(state.sound);
    updateSoundButton();
    if (state.sound) {
      ensureAudio();
      tone(880, 0, 0.08);
    }
  });

  btnTrue.addEventListener("click", () => submitAnswer(true));
  btnFalse.addEventListener("click", () => submitAnswer(false));
  nextBtn.addEventListener("click", nextQuestion);

  errorRetry.addEventListener("click", () => {
    const retry = state.retry;
    closeError();
    if (retry) retry();
  });
  errorHome.addEventListener("click", goHomeFromError);

  errorModal.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      event.preventDefault();
      goHomeFromError();
      return;
    }
    if (event.key !== "Tab") return;

    const focusable = [...errorModal.querySelectorAll("button")].filter(
      (button) => !button.hidden && !button.disabled,
    );
    if (focusable.length === 0) return;

    const first = focusable[0];
    const last = focusable[focusable.length - 1];

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  document.addEventListener("keydown", (event) => {
    if (!errorModal.hidden) return;

    const active = document.activeElement;
    const tag = active && active.tagName ? active.tagName : "";
    if (["INPUT", "SELECT", "TEXTAREA"].includes(tag)) return;
    if (screens.game.hidden) return;
    if (event.repeat) return;
    if (event.ctrlKey || event.metaKey || event.altKey) return;

    if (state.locked) {
      if (
        !feedback.hidden &&
        (event.key === "Enter" || event.key === " ") &&
        active !== nextBtn
      ) {
        event.preventDefault();
        nextQuestion();
      }
      return;
    }

    const key = event.key.toLowerCase();
    if (key === "v") {
      event.preventDefault();
      submitAnswer(true);
    } else if (key === "f") {
      event.preventDefault();
      submitAnswer(false);
    }
  });

  /* ============================================================
     INITIALISATION
     ============================================================ */
  state.sound = loadSoundPref();
  updateSoundButton();
  qTotal.textContent = String(CONFIG.total);
  qIndex.textContent = "1";
  scoreLive.textContent = formatScore(0);
  goodLive.textContent = "0";
  timerValue.textContent = `${CONFIG.duree} s`;
  showScreen("home", { focus: false });
})();
