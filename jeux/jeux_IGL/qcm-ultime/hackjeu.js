/* ============================================================
   QCM EASY — Dev Edition
   JavaScript reconstruit et vérifié
   ============================================================ */
'use strict';

// Les questions et les réponses sont sur le serveur (questions.php).
const TIMER_MS = 7000;
const FEEDBACK_DELAY = 800;
const WARNING_MS = 1000;
const RING_RADIUS = 35;
const RING_LENGTH = 2 * Math.PI * RING_RADIUS;
// Meilleur score rangé par compte : sur un ordinateur partagé, chacun voit le sien.
const STORAGE_KEY = 'qcm-ultime-dev-best-v2-' + (document.body.dataset.joueur || 'invite');
const reduceMotion = window.matchMedia
  ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
  : false;

/* ---------- Récupération des éléments HTML ---------- */
const $ = (selector) => document.querySelector(selector);

const screens = {
  home: $('#home-screen'),
  game: $('#game-screen'),
  score: $('#score-screen')
};

const requiredElements = [
  '#fx', '#glow', '#answers', '#boot', '#start-btn', '#home-btn',
  '#best-value', '#progress-fill', '#timer', '#time-ring',
  '#timer-wrap', '#streak-num', '#streak', '#q-num',
  '#q-category', '#question-text', '#code-block', '#code-text',
  '#question-container', '#countdown', '#cd-num', '#feedback',
  '#meter', '#rank', '#score-message', '#score-value'
];

const missingElements = requiredElements.filter((selector) => !$(selector));
if (missingElements.length) {
  console.error('Éléments HTML manquants : - hackjeu.js:107', missingElements.join(', '));
}

let question = null;          // question affichée, sans sa bonne réponse
let nbQuestions = 10;
let score = 0;
let streak = 0;
let answered = true;
let animationFrameId = null;
let nextQuestionTimeout = null;
let feedbackTimeout = null;
let deadline = 0;
let gameRunId = 0;

/* ---------- Anti-abandon / une seule partie par étudiant ---------- */
const LEAVE_ON_BLUR = true;   // true : perdre le focus de la fenêtre termine aussi la partie
let partieActive = false;     // true entre le démarrage validé par le serveur et la fin de partie
let alreadyPlayed = false;
let starting = false;

/* ---------- Utilitaires ---------- */
function showScreen(name) {
  Object.entries(screens).forEach(([screenName, element]) => {
    if (element) element.classList.toggle('active', screenName === name);
  });
}

function getCurrentScreen() {
  return Object.keys(screens).find((name) =>
    screens[name] && screens[name].classList.contains('active')
  );
}

function shuffle(items) {
  const result = items.slice();
  for (let i = result.length - 1; i > 0; i -= 1) {
    const j = Math.floor(Math.random() * (i + 1));
    [result[i], result[j]] = [result[j], result[i]];
  }
  return result;
}

function restartAnimation(element, className) {
  if (!element) return;
  element.classList.remove(className);
  void element.offsetWidth;
  element.classList.add(className);
}

function cancelPendingActions() {
  if (nextQuestionTimeout !== null) {
    clearTimeout(nextQuestionTimeout);
    nextQuestionTimeout = null;
  }
  if (feedbackTimeout !== null) {
    clearTimeout(feedbackTimeout);
    feedbackTimeout = null;
  }
  if (animationFrameId !== null) {
    cancelAnimationFrame(animationFrameId);
    animationFrameId = null;
  }
}

function getBestScore() {
  try {
    const value = localStorage.getItem(STORAGE_KEY);
    return value === null ? null : Number(value);
  } catch (error) {
    return null;
  }
}

function saveBestScore(value) {
  try {
    localStorage.setItem(STORAGE_KEY, String(value));
  } catch (error) {
    // Le jeu continue même si le stockage local est indisponible.
  }
}

function renderBestScore() {
  const best = getBestScore();
  const element = $('#best-value');
  if (element) element.textContent = best === null ? '–' : `${best}/10`;
}

function sleep(milliseconds) {
  return new Promise((resolve) => window.setTimeout(resolve, milliseconds));
}

/* ---------- Animation de fond ---------- */
function initBackgroundEffects() {
  const canvas = $('#fx');
  const glow = $('#glow');
  if (!canvas || !glow) return;

  const context = canvas.getContext('2d');
  if (!context) return;

  const root = document.documentElement;
  const pointer = { x: 0, y: 0, active: false };
  const halo = { x: 0, y: 0 };
  let width = 0;
  let height = 0;
  let particles = [];
  let animationRunning = false;
  let previousFrame = 0;
  let previousParallaxX = 0;
  let previousParallaxY = 0;

  function resizeCanvas() {
    const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
    width = window.innerWidth;
    height = window.innerHeight;

    canvas.width = Math.round(width * pixelRatio);
    canvas.height = Math.round(height * pixelRatio);
    context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);

    const particleCount = Math.round(
      Math.min(70, Math.max(22, (width * height) / 24000))
    );

    particles = Array.from({ length: particleCount }, () => ({
      x: Math.random() * width,
      y: Math.random() * height,
      vx: (Math.random() - 0.5) * 0.35,
      vy: (Math.random() - 0.5) * 0.35,
      radius: 0.7 + Math.random() * 1.3
    }));

    pointer.x = halo.x = width / 2;
    pointer.y = halo.y = height / 2;

    if (!animationRunning) drawFrame(0);
  }

  function drawFrame(deltaTime) {
    context.clearRect(0, 0, width, height);
    const linkDistance = Math.min(160, Math.max(90, width / 9));
    const step = Math.min(deltaTime, 50) / 16.7;

    particles.forEach((particle) => {
      particle.x += particle.vx * step;
      particle.y += particle.vy * step;

      if (particle.x < -10) particle.x = width + 10;
      else if (particle.x > width + 10) particle.x = -10;

      if (particle.y < -10) particle.y = height + 10;
      else if (particle.y > height + 10) particle.y = -10;

      if (pointer.active) {
        const dx = pointer.x - particle.x;
        const dy = pointer.y - particle.y;
        const distanceSquared = dx * dx + dy * dy;

        if (distanceSquared < 22000 && distanceSquared > 1) {
          const force = 0.012 * step;
          particle.x += dx * force;
          particle.y += dy * force;
        }
      }
    });

    context.lineWidth = 1;

    for (let i = 0; i < particles.length; i += 1) {
      const first = particles[i];

      for (let j = i + 1; j < particles.length; j += 1) {
        const second = particles[j];
        const dx = first.x - second.x;
        const dy = first.y - second.y;
        const distance = Math.hypot(dx, dy);

        if (distance < linkDistance) {
          context.strokeStyle =
            `rgba(255,102,0,${(1 - distance / linkDistance) * 0.28})`;
          context.beginPath();
          context.moveTo(first.x, first.y);
          context.lineTo(second.x, second.y);
          context.stroke();
        }
      }

      if (pointer.active) {
        const dx = first.x - pointer.x;
        const dy = first.y - pointer.y;
        const distance = Math.hypot(dx, dy);

        if (distance < linkDistance * 1.4) {
          context.strokeStyle =
            `rgba(255,180,110,${(1 - distance / (linkDistance * 1.4)) * 0.5})`;
          context.beginPath();
          context.moveTo(first.x, first.y);
          context.lineTo(pointer.x, pointer.y);
          context.stroke();
        }
      }

      context.fillStyle = 'rgba(255,140,40,.9)';
      context.beginPath();
      context.arc(first.x, first.y, first.radius, 0, Math.PI * 2);
      context.fill();
    }

    halo.x += (pointer.x - halo.x) * 0.14;
    halo.y += (pointer.y - halo.y) * 0.14;
    glow.style.transform = `translate3d(${halo.x}px, ${halo.y}px, 0)`;

    const parallaxX = +(((halo.x / width) - 0.5) * 2).toFixed(2);
    const parallaxY = +(((halo.y / height) - 0.5) * 2).toFixed(2);

    if (parallaxX !== previousParallaxX || parallaxY !== previousParallaxY) {
      root.style.setProperty('--px', parallaxX);
      root.style.setProperty('--py', parallaxY);
      previousParallaxX = parallaxX;
      previousParallaxY = parallaxY;
    }
  }

  function animationLoop(timestamp) {
    if (!animationRunning) return;
    drawFrame(timestamp - previousFrame);
    previousFrame = timestamp;
    requestAnimationFrame(animationLoop);
  }

  function startAnimation() {
    if (animationRunning || reduceMotion || document.hidden) return;
    animationRunning = true;
    previousFrame = performance.now();
    requestAnimationFrame(animationLoop);
  }

  function stopAnimation() {
    animationRunning = false;
  }

  window.addEventListener('pointermove', (event) => {
    pointer.x = event.clientX;
    pointer.y = event.clientY;
    pointer.active = true;
    glow.classList.add('on');

    if (reduceMotion) {
      glow.style.transform =
        `translate3d(${pointer.x}px, ${pointer.y}px, 0)`;
    }
  }, { passive: true });

  const pointerLeave = () => {
    pointer.active = false;
    glow.classList.remove('on');
  };

  document.addEventListener('pointerleave', pointerLeave);
  window.addEventListener('pointercancel', pointerLeave);
  window.addEventListener('pointerup', (event) => {
    if (event.pointerType !== 'mouse') pointerLeave();
  });

  window.addEventListener('resize', resizeCanvas);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stopAnimation();
    else startAnimation();
  });

  resizeCanvas();
  startAnimation();
}

/* ---------- Effets sur les boutons de réponse ---------- */
const answersContainer = $('#answers');
if (answersContainer) {
  answersContainer.addEventListener('pointermove', (event) => {
    const button = event.target.closest('.answer-btn');
    if (!button) return;

    const bounds = button.getBoundingClientRect();
    button.style.setProperty('--x', `${event.clientX - bounds.left}px`);
    button.style.setProperty('--y', `${event.clientY - bounds.top}px`);
  }, { passive: true });
}

/* ---------- Texte de démarrage ---------- */
function animateBootText() {
  const element = $('#boot');
  if (!element) return;

  const lines = [
    '> chargement du noyau…',
    '> 10 modules détectés',
    '> chrono armé : 7.0 s'
  ];

  let lineIndex = 0;
  let characterIndex = 0;

  function typeNextCharacter() {
    if (lineIndex >= lines.length) return;

    element.textContent =
      lines[lineIndex].slice(0, characterIndex + 1);
    characterIndex += 1;

    if (characterIndex >= lines[lineIndex].length) {
      lineIndex += 1;
      characterIndex = 0;
      window.setTimeout(typeNextCharacter, 600);
    } else {
      window.setTimeout(typeNextCharacter, 28);
    }
  }

  typeNextCharacter();
}

/* ---------- Décompte avant la partie ---------- */
async function runCountdown(runId) {
  const box = $('#countdown');
  const number = $('#cd-num');
  if (!box || !number) return;

  box.classList.add('on');

  for (const value of ['3', '2', '1', 'GO']) {
    if (runId !== gameRunId) break;

    number.textContent = value;
    number.classList.toggle('go', value === 'GO');
    restartAnimation(number, 'pop');
    await sleep(value === 'GO' ? 420 : 560);
  }

  box.classList.remove('on');
}

/* ---------- Communication avec le serveur ---------- */
function showHomeNotice(text) {
  let notice = $('#home-notice');
  if (!notice) {
    notice = document.createElement('p');
    notice.id = 'home-notice';
    notice.className = 'hint';
    notice.setAttribute('role', 'alert');
    $('#start-btn').insertAdjacentElement('afterend', notice);
  }
  notice.textContent = text;
}

function lockGame(points) {
  alreadyPlayed = true;
  const button = $('#start-btn');
  button.disabled = true;
  button.textContent = 'DÉJÀ JOUÉ';
  showHomeNotice(
    Number.isInteger(points)
      ? `Tu as déjà joué : ton score de ${points}/10 est enregistré.`
      : 'Tu as déjà joué : une seule partie par étudiant.'
  );
}

async function checkAlreadyPlayed() {
  const data = await Epreuve.statut();
  if (data.deja_joue) lockGame(data.points);
  else if (data.statut === 401) showHomeNotice(data.message || 'Connecte-toi avant de jouer.');
}

// Le serveur crée tout de suite la ligne de score (0 point) : la tentative est
// consommée dès le début, même si la page est fermée brutalement ou rechargée.
async function registerStart() {
  const data = await Epreuve.demarrer();
  if (data.succes) {
    nbQuestions = data.total;
    partieActive = true;
    return true;
  }
  if (data.statut === 409) lockGame(data.points);
  else showHomeNotice(data.message || 'Impossible de démarrer la partie.');
  return false;
}

// Signale la fin UNE seule fois. Le score, lui, est déjà sur le serveur.
function closeGame() {
  if (!partieActive) return;
  partieActive = false;
  alreadyPlayed = true;
  Epreuve.terminer();
}

// Réseau coupé en pleine partie : on s'arrête là, le score acquis reste enregistré.
function serverLost(runId) {
  if (runId === gameRunId) leaveGame('Connexion perdue : la partie est terminée.');
}

// L'étudiant a quitté l'onglet / la fenêtre : partie terminée, score actuel enregistré.
function leaveGame(raison = 'Tu as quitté la page : la partie est terminée.') {
  if (!partieActive) return;
  gameRunId += 1;
  cancelPendingActions();
  answered = true;
  $('#countdown').classList.remove('on');
  displayFinalScore(raison);
}

/* ---------- Démarrer une partie ---------- */
async function startGame() {
  if (alreadyPlayed || starting || partieActive) return;
  starting = true;
  const allowed = await registerStart();
  starting = false;
  if (!allowed) return;

  const runId = ++gameRunId;
  cancelPendingActions();

  question = null;
  score = 0;
  streak = 0;
  answered = true;

  updateStreak();
  $('#progress-fill').style.width = '0%';
  $('#timer').textContent = (TIMER_MS / 1000).toFixed(1);
  $('#time-ring').style.strokeDashoffset = 0;
  $('#timer-wrap').classList.remove('warning');

  if (!screens.game || !$('#progress-fill') || !$('#timer') || !$('#time-ring') || !$('#timer-wrap')) {
    console.error('Impossible de démarrer : la structure HTML du jeu est incomplète. - hackjeu.js:584');
    return;
  }

  screens.game.classList.add('pre');
  showScreen('game');

  await sleep(450);
  if (runId !== gameRunId) return;

  await runCountdown(runId);
  if (runId !== gameRunId) return;

  const data = await Epreuve.question(); // le chrono du serveur démarre ici
  if (runId !== gameRunId) return;
  if (!data.succes || !data.question) {
    serverLost(runId);
    return;
  }

  screens.game.classList.remove('pre');
  displayQuestion(data.question);
}

/* ---------- Afficher une question ---------- */
function displayQuestion(nouvelle) {
  question = nouvelle;
  answered = false;

  $('#q-num').textContent = String(question.numero);
  $('#progress-fill').style.width =
    `${((question.numero - 1) / nbQuestions) * 100}%`;
  $('#q-category').textContent = question.categorie;
  $('#question-text').textContent = question.question;

  const codeBlock = $('#code-block');
  codeBlock.hidden = !question.code;
  $('#code-text').textContent = question.code;

  const container = $('#answers');
  container.replaceChildren();

  question.choix.forEach((choix, index) => {
    const button = document.createElement('button');
    button.className = 'answer-btn';
    button.type = 'button';

    const letter = document.createElement('span');
    letter.className = 'answer-letter';
    letter.textContent = String.fromCharCode(65 + index);

    const answerText = document.createElement('span');
    answerText.className = 'answer-text';
    answerText.textContent = choix;

    button.append(letter, answerText);
    button.addEventListener('click', () => chooseAnswer(index));
    container.appendChild(button);
  });

  restartAnimation($('#question-container'), 'enter');
  startQuestionTimer();
}

/* ---------- Minuteur de 7 secondes ---------- */
function startQuestionTimer() {
  if (animationFrameId !== null) {
    cancelAnimationFrame(animationFrameId);
  }

  deadline = performance.now() + TIMER_MS;

  const timerElement = $('#timer');
  const timerWrap = $('#timer-wrap');
  const ring = $('#time-ring');

  ring.style.strokeDasharray = String(RING_LENGTH);
  timerWrap.classList.remove('warning');

  function updateTimer(now) {
    const remaining = Math.max(0, deadline - now);

    timerElement.textContent = (remaining / 1000).toFixed(1);
    ring.style.strokeDashoffset =
      String(RING_LENGTH * (1 - remaining / TIMER_MS));
    timerWrap.classList.toggle('warning', remaining <= WARNING_MS);

    if (remaining <= 0) {
      animationFrameId = null;
      if (!answered) chooseAnswer(-1);
      return;
    }

    animationFrameId = requestAnimationFrame(updateTimer);
  }

  animationFrameId = requestAnimationFrame(updateTimer);
}

/* ---------- Valider une réponse ---------- */
async function chooseAnswer(answerIndex) {
  if (answered || !question) return;
  if (!Number.isInteger(answerIndex) || answerIndex < -1 || answerIndex > 3) return;

  answered = true;

  if (animationFrameId !== null) {
    cancelAnimationFrame(animationFrameId);
    animationFrameId = null;
  }

  const activeRunId = gameRunId;
  const posee = question;
  const buttons = Array.from(document.querySelectorAll('.answer-btn'));

  buttons.forEach((button) => {
    button.disabled = true;
  });

  if (answerIndex >= 0 && buttons[answerIndex]) {
    buttons[answerIndex].classList.add('picked');
  }

  // Le serveur corrige et compte les points.
  const data = await Epreuve.repondre(posee.numero, answerIndex === -1 ? null : answerIndex);
  if (activeRunId !== gameRunId) return;
  if (!data.succes) {
    serverLost(activeRunId);
    return;
  }

  const isCorrect = data.correct;
  score = data.score;
  streak = isCorrect ? streak + 1 : 0;

  updateStreak();
  displayFeedback(isCorrect, data.expire);

  if (navigator.vibrate) {
    try {
      navigator.vibrate(isCorrect ? 12 : [30, 40, 30]);
    } catch (error) {
      // La vibration est facultative.
    }
  }

  nextQuestionTimeout = window.setTimeout(() => {
    nextQuestionTimeout = null;
    if (activeRunId !== gameRunId) return;

    if (data.fini || !data.question) displayFinalScore();
    else displayQuestion(data.question);
  }, FEEDBACK_DELAY);
}

function updateStreak() {
  $('#streak-num').textContent = String(streak);
  $('#streak').classList.toggle('hot', streak >= 3);
}

function displayFeedback(isCorrect, timedOut) {
  const feedback = $('#feedback');
  feedback.className = 'feedback';

  if (timedOut) {
    feedback.textContent = 'TEMPS ÉCOULÉ';
  } else {
    feedback.textContent = isCorrect ? 'CORRECT' : 'FAUX';
  }

  feedback.classList.add(isCorrect ? 'correct' : 'wrong');
  void feedback.offsetWidth;
  feedback.classList.add('show');

  if (feedbackTimeout !== null) clearTimeout(feedbackTimeout);
  feedbackTimeout = window.setTimeout(() => {
    feedback.classList.remove('show');
    feedbackTimeout = null;
  }, FEEDBACK_DELAY);
}

/* ---------- Rapport final sur 10 ---------- */
const RANKS = [
  {
    max: 2,
    rank: 'Stagiaire',
    message: "Le <strong>compilateur</strong> n'a pas encore tout dit. Retourne lire la doc."
  },
  {
    max: 4,
    rank: 'Développeur junior',
    message: "Pas encore ça. Les <strong>seniors</strong> vont bien plus vite."
  },
  {
    max: 6,
    rank: 'Développeur confirmé',
    message: "Solide. Tu connais ton <strong>métier</strong>."
  },
  {
    max: 8,
    rank: 'Ingénieur senior',
    message: "Impressionnant. Tu fais partie de <strong>l'élite</strong>."
  },
  {
    max: 9,
    rank: 'Architecte',
    message: "Exceptionnel. Presque <strong>parfait</strong>."
  },
  {
    max: 10,
    rank: 'Légende du kernel',
    message: "Score <strong>légendaire</strong>. Zéro bug."
  }
];

function animateScore(element, target) {
  if (reduceMotion || target === 0) {
    element.textContent = String(target);
    return;
  }

  const startTime = performance.now();
  const duration = 900;

  function animate(now) {
    const progress = Math.min(1, (now - startTime) / duration);
    const eased = 1 - Math.pow(1 - progress, 3);
    element.textContent = String(Math.round(target * eased));

    if (progress < 1) requestAnimationFrame(animate);
  }

  requestAnimationFrame(animate);
}

function displayFinalScore(raison = '') {
  answered = true;
  closeGame();

  if (animationFrameId !== null) {
    cancelAnimationFrame(animationFrameId);
    animationFrameId = null;
  }

  $('#progress-fill').style.width = '100%';

  const rank = RANKS.find((item) => score <= item.max) || RANKS[RANKS.length - 1];
  $('#rank').textContent = rank.rank;

  const meter = $('#meter');
  meter.replaceChildren();

  for (let index = 0; index < nbQuestions; index += 1) {
    const cell = document.createElement('i');

    if (index < score) {
      cell.className = 'on';
      cell.style.animationDelay = `${0.5 + index * 0.07}s`;
    }

    meter.appendChild(cell);
  }

  const previousBest = getBestScore();
  let message = raison
    ? `${raison}<br>Score enregistré : <strong>${score}/10</strong>.`
    : rank.message;

  if (previousBest === null || score > previousBest) {
    saveBestScore(score);
    if (previousBest !== null) {
      message += ' <br>Nouveau <strong>record personnel</strong> !';
    }
  }

  $('#score-message').innerHTML = message;
  renderBestScore();

  showScreen('score');
  animateScore($('#score-value'), score);
}

/* ---------- Retour à l'accueil ---------- */
function goHome() {
  gameRunId += 1;
  cancelPendingActions();
  answered = true;
  $('#countdown').classList.remove('on');
  showScreen('home');
}

/* ---------- Raccourcis clavier ---------- */
document.addEventListener('keydown', (event) => {
  const key = event.key.toLowerCase();
  const commandKey = event.ctrlKey || event.metaKey;

  // Dissuasion limitée des raccourcis d'impression et d'enregistrement.
  if (
    (commandKey && ['p', 's'].includes(key)) ||
    key === 'printscreen'
  ) {
    event.preventDefault();
    event.stopPropagation();
    return;
  }

  if (event.ctrlKey || event.metaKey || event.altKey) return;

  const activeScreen = getCurrentScreen();

  if (activeScreen === 'home' && event.key === 'Enter') {
    event.preventDefault();
    startGame();
    return;
  }

  if (activeScreen === 'game' && !answered) {
    const answerMap = {
      a: 0, b: 1, c: 2, d: 3,
      '1': 0, '2': 1, '3': 2, '4': 3
    };

    if (Object.prototype.hasOwnProperty.call(answerMap, key)) {
      chooseAnswer(answerMap[key]);
    }
  }
});

/* ---------- Protection visuelle / dissuasion ---------- */
/*
  Limite certaines actions dans le navigateur. Une page web ne peut PAS
  bloquer une capture faite par le système (Win+Shift+S, téléphone,
  logiciel externe ou photo d'un écran). Ne pas présenter ceci comme
  une protection absolue.
*/
const captureShield = document.createElement('div');
captureShield.id = 'capture-shield';
captureShield.setAttribute('aria-hidden', 'true');
captureShield.textContent = 'CONTENU MASQUÉ';
document.body.appendChild(captureShield);

function hideContentTemporarily() {
  document.documentElement.classList.add('temporarily-hidden');
}
function revealContent() {
  document.documentElement.classList.remove('temporarily-hidden');
}

// Masque l'interface lorsque l'onglet perd le focus ou passe en arrière-plan.
// Cela peut gêner le changement d'application : c'est volontaire et désactivable.
window.addEventListener('blur', () => {
  hideContentTemporarily();
  if (LEAVE_ON_BLUR) leaveGame();
});
window.addEventListener('focus', revealContent);
document.addEventListener('visibilitychange', () => {
  if (document.hidden) {
    hideContentTemporarily();
    leaveGame();
  } else {
    revealContent();
  }
});
// Fermeture, rechargement, navigation : le score part avant que la page disparaisse.
window.addEventListener('pagehide', () => leaveGame());

// Touche Impr. écran : le navigateur ne peut pas l'empêcher, mais on termine la
// partie, on masque la page et on remplace le presse-papiers.
document.addEventListener('keyup', (event) => {
  if (event.key !== 'PrintScreen') return;
  try { navigator.clipboard.writeText('Capture désactivée'); } catch (error) {}
  hideContentTemporarily();
  leaveGame();
  window.setTimeout(revealContent, 1500);
});

// Bloque les menus contextuels, le glisser-déposer et la sélection de texte.
document.addEventListener('contextmenu', (event) => event.preventDefault());
document.addEventListener('dragstart', (event) => event.preventDefault());
document.addEventListener('selectstart', (event) => {
  if (!event.target.closest('button, input, textarea')) event.preventDefault();
});

// Raccourcis navigateur les plus courants : impression, sauvegarde, affichage source.
document.addEventListener('keydown', (event) => {
  const key = event.key.toLowerCase();
  const commandKey = event.ctrlKey || event.metaKey;
  const blocked =
    (commandKey && ['p', 's', 'u'].includes(key)) ||
    key === 'printscreen' ||
    (event.ctrlKey && event.shiftKey && ['i', 'j', 'c'].includes(key));

  if (blocked) {
    event.preventDefault();
    event.stopImmediatePropagation();
  }
}, true);

// Empêche l'impression de la page (l'impression en PDF est aussi concernée).
window.addEventListener('beforeprint', hideContentTemporarily);
window.addEventListener('afterprint', revealContent);

/* ---------- Initialisation ---------- */
const startButton = $('#start-btn');
if (startButton) startButton.addEventListener('click', startGame);

const homeButton = $('#home-btn');
if (homeButton) {
  homeButton.addEventListener('click', () => {
    goHome();
    window.location.href = '../../../classement-direct.php';
  });
}

renderBestScore();
checkAlreadyPlayed();
initBackgroundEffects();
animateBootText();
