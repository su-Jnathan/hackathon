/* ============================================================
   QCM EASY— Dev Edition
   10 questions d'informatique 
   ============================================================ */
'use strict';

/* `a[0]` est toujours la bonne réponse : l'ordre est mélangé à chaque partie. */
const QUESTIONS = [
  {
    cat: 'JavaScript — Coercition',
    q: "Quel est le résultat exact de ces trois instructions ?",
    code: `console.log(typeof NaN);
console.log(NaN === NaN);
console.log(Object.is(NaN, NaN));`,
    a: ['number, false, true', 'NaN, true, true', 'number, true, false', 'undefined, false, false']
  },
  {
    cat: 'Python — Mutabilité',
    q: "Quel sera le résultat exact de ce programme ?",
    code: `def modifier(liste, valeur=[]):
    valeur.append(liste[0])
    return valeur

a = modifier([10])
b = modifier([20])
c = modifier([30], [])
print(a, b, c)`,
    a: ['[10] [20] [30]', '[10, 20] [10, 20] [30]', '[10] [10, 20] [30]', '[10, 20, 30] [10, 20, 30] [30]']
  },
  {
    cat: 'Algorithmique — Complexité amortie',
    q: "Un tableau dynamique double sa capacité chaque fois qu'il est plein. Quelle est la complexité amortie totale de n insertions successives, en partant d'un tableau vide ?",
    a: ['O(n²)', 'O(n log n)', 'O(n)', 'O(log n)']
  },
  {
    cat: 'Réseaux — TCP',
    q: "Un récepteur TCP reçoit des segments dans le désordre. Quel mécanisme permet de reconstituer le flux d'octets dans le bon ordre ?",
    a: ['Les tables ARP', 'Les numéros de séquence TCP et la mise en tampon', 'La résolution DNS', 'La traduction d’adresses NAT']
  },
  {
    cat: 'Théorie de la complexité — NP',
    q: "Si un seul problème NP-complet possède un algorithme déterministe en temps polynomial, quelle conséquence théorique s'ensuit ?",
    a: ['P ≠ NP', 'P = NP', 'Tous les problèmes NP deviennent indécidables', 'La classe NP disparaît']
  },
  {
    cat: 'Java — Gestion mémoire',
    q: "En Java, que peut-il arriver à un objet qui n'est plus accessible depuis aucune référence vivante ?",
    a: ['Il est détruit immédiatement', 'Il devient éligible à la récupération par le Garbage Collector', 'Il est automatiquement déplacé dans la pile', 'Il est conservé définitivement dans le tas']
  },
  {
    cat: 'JavaScript — Event Loop',
    q: "Quel est l'ordre exact d'affichage de ce programme ?",
    code: `console.log('A - hackjeu.js:53');
setTimeout(() => console.log('B - hackjeu.js:54'), 0);
Promise.resolve().then(() => console.log('C - hackjeu.js:55'));
console.log('D - hackjeu.js:56');`,
    a: ['A, B, C, D', 'A, C, D, B', 'A, D, C, B', 'A, D, B, C']
  },
  {
    cat: 'Bases de données — Transactions',
    q: "Quel niveau d'isolation SQL vise à garantir un résultat équivalent à une exécution séquentielle des transactions concurrentes ?",
    a: ['READ UNCOMMITTED', 'READ COMMITTED', 'REPEATABLE READ', 'SERIALIZABLE']
  },
  {
    cat: 'Algorithmique — Graphes',
    q: "Dans un graphe pondéré contenant des arêtes de poids négatif, quelle affirmation décrit correctement l'algorithme de Dijkstra ?",
    a: ['Il garantit toujours les plus courts chemins', 'Il fonctionne uniquement sur les graphes orientés', 'Il ne garantit généralement plus les plus courts chemins', 'Il devient équivalent à Bellman-Ford']
  },
  {
    cat: 'Sécurité — Cryptographie',
    q: "Quelle propriété distingue fondamentalement une fonction de hachage cryptographique d'un chiffrement symétrique ?",
    a: ['Le hachage est conçu pour être non réversible, tandis que le chiffrement peut être inversé avec la clé appropriée', 'Le hachage nécessite toujours deux clés', 'Le chiffrement symétrique ne nécessite aucune clé', 'Le hachage permet de retrouver le texte original avec une clé privée']
  }
];

const POINTS_PER_Q = 10;   // points gagnés par bonne réponse (10 questions = 100 points)
const TIMER_MS = 2000;
const FEEDBACK_DELAY = 800;
const WARNING_MS = 1000;
const RING_R = 35;
const RING_LEN = 2 * Math.PI * RING_R;
const STORAGE_KEY = 'qcm-ultime-dev-best';
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- État ---------- */
let order = [];
let currentIndex = 0;
let score = 0;
let streak = 0;
let answered = true;     // true tant qu'aucune question n'est active (bloque le clavier)
let rafId = null;
let deadline = 0;
let nextTimeout = null;
let runId = 0;           // invalide les actions en attente si on quitte la partie

/* ---------- DOM ---------- */
const $ = (s) => document.querySelector(s);
const screens = { home: $('#home-screen'), game: $('#game-screen'), score: $('#score-screen') };

function showScreen(name) {
  Object.entries(screens).forEach(([k, el]) => el.classList.toggle('active', k === name));
}
function currentScreen() {
  return Object.keys(screens).find((k) => screens[k].classList.contains('active'));
}
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
function retrigger(el, cls) {
  el.classList.remove(cls);
  void el.offsetWidth;
  el.classList.add(cls);
}

/* ---------- Utilitaires ---------- */
function shuffle(arr) {
  const a = arr.slice();
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
}
function getBest() {
  try { const v = localStorage.getItem(STORAGE_KEY); return v === null ? null : Number(v); }
  catch { return null; }
}
function setBest(v) {
  try { localStorage.setItem(STORAGE_KEY, String(v)); } catch { /* stockage indisponible */ }
}
function renderBest() {
  const b = getBest();
  $('#best-value').textContent = b === null ? '–' : `${b}/10`;
}

/* ============================================================
   FX : réseau de particules (canvas) + halo + parallaxe
   Une seule boucle requestAnimationFrame, en pause si l'onglet est caché.
   ============================================================ */
function initFx() {
  const cv = $('#fx');
  const ctx = cv.getContext('2d');
  const glow = $('#glow');
  const root = document.documentElement;
  const ptr = { x: 0, y: 0, active: false };
  const g = { x: 0, y: 0 };      // position lissée du halo
  let w = 0, h = 0, pts = [], running = false, last = 0, lastPx = 0, lastPy = 0;

  function resize() {
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = window.innerWidth; h = window.innerHeight;
    cv.width = Math.round(w * dpr); cv.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    const n = Math.round(Math.min(70, Math.max(22, (w * h) / 24000)));
    pts = Array.from({ length: n }, () => ({
      x: Math.random() * w, y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.35, vy: (Math.random() - 0.5) * 0.35,
      r: 0.7 + Math.random() * 1.3
    }));
    g.x = ptr.x = w / 2; g.y = ptr.y = h / 2;
    if (!running) draw(0);
  }

  function draw(dt) {
    ctx.clearRect(0, 0, w, h);
    const link = Math.min(160, Math.max(90, w / 9));
    const step = Math.min(dt, 50) / 16.7;

    for (const p of pts) {
      p.x += p.vx * step; p.y += p.vy * step;
      if (p.x < -10) p.x = w + 10; else if (p.x > w + 10) p.x = -10;
      if (p.y < -10) p.y = h + 10; else if (p.y > h + 10) p.y = -10;
      // légère attraction vers le pointeur
      if (ptr.active) {
        const dx = ptr.x - p.x, dy = ptr.y - p.y, d2 = dx * dx + dy * dy;
        if (d2 < 22000 && d2 > 1) { const f = 0.012 * step; p.x += dx * f; p.y += dy * f; }
      }
    }

    ctx.lineWidth = 1;
    for (let i = 0; i < pts.length; i++) {
      const a = pts[i];
      for (let j = i + 1; j < pts.length; j++) {
        const b = pts[j], dx = a.x - b.x, dy = a.y - b.y, d = Math.hypot(dx, dy);
        if (d < link) {
          ctx.strokeStyle = `rgba(255,102,0,${(1 - d / link) * 0.28})`;
          ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
        }
      }
      if (ptr.active) {
        const dx = a.x - ptr.x, dy = a.y - ptr.y, d = Math.hypot(dx, dy);
        if (d < link * 1.4) {
          ctx.strokeStyle = `rgba(255,180,110,${(1 - d / (link * 1.4)) * 0.5})`;
          ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(ptr.x, ptr.y); ctx.stroke();
        }
      }
      ctx.fillStyle = 'rgba(255,140,40,.9)';
      ctx.beginPath(); ctx.arc(a.x, a.y, a.r, 0, Math.PI * 2); ctx.fill();
    }

    // halo lissé + parallaxe
    g.x += (ptr.x - g.x) * 0.14; g.y += (ptr.y - g.y) * 0.14;
    glow.style.transform = `translate3d(${g.x}px, ${g.y}px, 0)`;
    const px = +(((g.x / w) - 0.5) * 2).toFixed(2), py = +(((g.y / h) - 0.5) * 2).toFixed(2);
    if (px !== lastPx || py !== lastPy) {
      root.style.setProperty('--px', px); root.style.setProperty('--py', py);
      lastPx = px; lastPy = py;
    }
  }

  function loop(t) {
    if (!running) return;
    draw(t - last); last = t;
    requestAnimationFrame(loop);
  }
  function start() {
    if (running || reduceMotion) return;
    running = true; last = performance.now();
    requestAnimationFrame(loop);
  }
  function stop() { running = false; }

  window.addEventListener('pointermove', (e) => {
    ptr.x = e.clientX; ptr.y = e.clientY; ptr.active = true;
    glow.classList.add('on');
    if (reduceMotion) glow.style.transform = `translate3d(${ptr.x}px, ${ptr.y}px, 0)`;
  }, { passive: true });
  const leave = () => { ptr.active = false; glow.classList.remove('on'); };
  document.addEventListener('pointerleave', leave);
  window.addEventListener('pointercancel', leave);
  window.addEventListener('pointerup', (e) => { if (e.pointerType !== 'mouse') leave(); });

  window.addEventListener('resize', resize);
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

  resize();
  start();
}

/* Projecteur lumineux qui suit le doigt sur chaque réponse */
$('#answers').addEventListener('pointermove', (e) => {
  const b = e.target.closest('.answer-btn');
  if (!b) return;
  const r = b.getBoundingClientRect();
  b.style.setProperty('--x', (e.clientX - r.left) + 'px');
  b.style.setProperty('--y', (e.clientY - r.top) + 'px');
}, { passive: true });

/* ---------- Log de démarrage ---------- */
function bootText() {
  const el = $('#boot');
  const lines = ['> chargement du noyau…', '> 10 modules détectés', '> chrono armé : 2.0 s'];
  let l = 0, c = 0;
  (function type() {
    if (l >= lines.length) return;
    el.textContent = lines[l].slice(0, ++c);
    if (c >= lines[l].length) { l++; c = 0; setTimeout(type, 600); }
    else setTimeout(type, 28);
  })();
}

/* ============================================================
   Partie
   ============================================================ */
async function countdown(id) {
  const box = $('#countdown');
  const num = $('#cd-num');
  box.classList.add('on');
  for (const s of ['3', '2', '1', 'GO']) {
    if (id !== runId) break;
    num.textContent = s;
    num.classList.toggle('go', s === 'GO');
    retrigger(num, 'pop');
    await sleep(s === 'GO' ? 420 : 560);
  }
  box.classList.remove('on');
}

async function startGame() {
  const id = ++runId;
  clearTimeout(nextTimeout);
  cancelAnimationFrame(rafId);

  order = shuffle(QUESTIONS).map((item) => {
    const answers = item.a.map((text, i) => ({ text, good: i === 0 }));
    return { ...item, answers: shuffle(answers) };
  });
  currentIndex = 0; score = 0; streak = 0; answered = true;
  updateStreak();
  $('#progress-fill').style.width = '0%';
  $('#timer').textContent = (TIMER_MS / 1000).toFixed(1);
  $('#time-ring').style.strokeDashoffset = 0;
  $('#timer-wrap').classList.remove('warning');

  screens.game.classList.add('pre');
  showScreen('game');
  await sleep(450);
  await countdown(id);
  if (id !== runId) return;
  screens.game.classList.remove('pre');
  showQuestion();
}

function showQuestion() {
  answered = false;
  const item = order[currentIndex];

  $('#q-num').textContent = currentIndex + 1;
  $('#progress-fill').style.width = (currentIndex / order.length * 100) + '%';
  $('#q-category').textContent = item.cat;
  $('#question-text').textContent = item.q;

  const codeBlock = $('#code-block');
  codeBlock.hidden = !item.code;
  $('#code-text').textContent = item.code || '';

  const answersEl = $('#answers');
  answersEl.replaceChildren();
  item.answers.forEach((ans, i) => {
    const btn = document.createElement('button');
    btn.className = 'answer-btn';
    btn.type = 'button';

    const letter = document.createElement('span');
    letter.className = 'answer-letter';
    letter.textContent = String.fromCharCode(65 + i);

    const text = document.createElement('span');
    text.className = 'answer-text';
    text.textContent = ans.text;

    btn.append(letter, text);
    btn.addEventListener('click', () => selectAnswer(i));
    answersEl.appendChild(btn);
  });

  retrigger($('#question-container'), 'enter');
  startTimer();
}

/* Minuteur précis (performance.now) + anneau fluide */
function startTimer() {
  cancelAnimationFrame(rafId);
  deadline = performance.now() + TIMER_MS;
  const timerEl = $('#timer');
  const wrap = $('#timer-wrap');
  const ring = $('#time-ring');
  ring.style.strokeDasharray = RING_LEN;
  wrap.classList.remove('warning');

  const tick = (now) => {
    const left = Math.max(0, deadline - now);
    timerEl.textContent = (left / 1000).toFixed(1);
    ring.style.strokeDashoffset = RING_LEN * (1 - left / TIMER_MS);
    wrap.classList.toggle('warning', left <= WARNING_MS);

    if (left <= 0) {
      if (!answered) selectAnswer(-1);
      return;
    }
    rafId = requestAnimationFrame(tick);
  };
  rafId = requestAnimationFrame(tick);
}

function selectAnswer(index) {
  if (answered) return;
  answered = true;
  cancelAnimationFrame(rafId);
  const id = runId;

  const item = order[currentIndex];
  const buttons = document.querySelectorAll('.answer-btn');
  buttons.forEach((b) => { b.disabled = true; });

  // Aucune correction : on ne révèle jamais la bonne réponse
  const goodIndex = item.answers.findIndex((a) => a.good);
  const ok = index === goodIndex;
  if (index >= 0) buttons[index].classList.add('picked');
  if (ok) { score++; streak++; } else { streak = 0; }
  updateStreak();

  showFeedback(ok, index === -1);
  if (navigator.vibrate) { try { navigator.vibrate(ok ? 12 : [30, 40, 30]); } catch { /* ignoré */ } }

  nextTimeout = setTimeout(() => {
    if (id !== runId) return;
    currentIndex++;
    if (currentIndex < order.length) showQuestion();
    else showScore();
  }, FEEDBACK_DELAY);
}

function updateStreak() {
  $('#streak-num').textContent = streak;
  $('#streak').classList.toggle('hot', streak >= 3);
}

function showFeedback(ok, timeout) {
  const fb = $('#feedback');
  fb.className = 'feedback';
  fb.textContent = timeout ? '⏱ TIMEOUT' : (ok ? '✓ CORRECT' : '✗ FAUX');
  fb.classList.add(ok ? 'correct' : 'wrong');
  void fb.offsetWidth; // relance l'animation
  fb.classList.add('show');
  setTimeout(() => fb.classList.remove('show'), 800);
}

/* ---------- Score ---------- */
const RANKS = [
  { max: 2,  rank: 'Stagiaire',            msg: "Le <strong>compilateur</strong> n'a pas encore tout dit. Retourne lire la doc." },
  { max: 4,  rank: 'Développeur junior',   msg: "Pas encore ça. Les <strong>seniors</strong> vont bien plus vite." },
  { max: 6,  rank: 'Développeur confirmé', msg: "Solide. Tu connais ton <strong>métier</strong>." },
  { max: 8,  rank: 'Ingénieur senior',     msg: "Impressionnant. Tu fais partie de <strong>l'élite</strong>." },
  { max: 9,  rank: 'Architecte',           msg: "Exceptionnel. Presque <strong>parfait</strong>." },
  { max: 10, rank: 'Légende du kernel',    msg: "Score <strong>légendaire</strong>. Zéro bug. 🏆" }
];

function countUp(el, target) {
  if (reduceMotion || target === 0) { el.textContent = target; return; }
  el.textContent = 0;
  const t0 = performance.now(), dur = 900;
  const f = (now) => {
    const p = Math.min(1, (now - t0) / dur);
    el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
    if (p < 1) requestAnimationFrame(f);
  };
  requestAnimationFrame(f);
}

function showScore() {
  answered = true;
  $('#progress-fill').style.width = '100%';

  const r = RANKS.find((x) => score <= x.max);
  $('#rank').textContent = r.rank;

  const meter = $('#meter');
  meter.replaceChildren();
  for (let i = 0; i < order.length; i++) {
    const cell = document.createElement('i');
    if (i < score) {
      cell.className = 'on';
      cell.style.animationDelay = (0.5 + i * 0.07) + 's';
    }
    meter.appendChild(cell);
  }

  const prevBest = getBest();
  let msg = r.msg;
  if (prevBest === null || score > prevBest) {
    setBest(score);
    if (prevBest !== null) msg += ' <br>Nouveau <strong>record personnel</strong> !';
  }
  $('#score-message').innerHTML = msg; // contenu statique maîtrisé
  renderBest();

  showScreen('score');
  countUp($('#score-value'), score);
  countUp($('#points-value'), score * POINTS_PER_Q);
}

function goHome() {
  runId++;                       // annule compte à rebours et timers en attente
  clearTimeout(nextTimeout);
  cancelAnimationFrame(rafId);
  answered = true;
  $('#countdown').classList.remove('on');
  showScreen('home');
}

/* ---------- Clavier ---------- */
document.addEventListener('keydown', (e) => {
  if (e.ctrlKey || e.metaKey || e.altKey) return;
  const screen = currentScreen();

  if (screen === 'home' && e.key === 'Enter') {
    e.preventDefault();
    startGame();
    return;
  }
  if (screen === 'game' && !answered) {
    const k = e.key.toLowerCase();
    const map = { a: 0, b: 1, c: 2, d: 3, 1: 0, 2: 1, 3: 2, 4: 3 };
    if (k in map) selectAnswer(map[k]);
  }
});

/* ---------- Init ---------- */
$('#start-btn').addEventListener('click', startGame);
$('#home-btn').addEventListener('click', () => {
  runId++;                        // annule tout ce qui est en attente
 window.location.href = '../hackathon/index.html#classement';
});
renderBest();
initFx();
bootText();