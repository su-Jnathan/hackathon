document.documentElement.classList.add('js');

// À MODIFIER : date et heure de lancement du hackathon
const EVENT_DATE = new Date('2026-11-21T09:30:00');

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, min = 0, max = 1) => Math.min(max, Math.max(min, v));

/* ---------- Intro vidéo ---------- */
const intro = document.getElementById('intro');
const introVideo = document.getElementById('intro-video');
const introBar = document.getElementById('intro-bar');
let introDone = true;
let introSafety = 0;
const tickBar = () => {
  if (introDone) return;
  if (introVideo.duration) introBar.style.transform = `scaleX(${introVideo.currentTime / introVideo.duration})`;
  requestAnimationFrame(tickBar);
};
const endIntro = () => {
  if (introDone) return;
  introDone = true;
  clearTimeout(introSafety);
  intro.classList.add('is-leaving');
  // Libère le site : les animations du hero démarrent pendant le fondu
  document.documentElement.classList.remove('is-intro');
  setTimeout(() => { introVideo.pause(); intro.classList.remove('is-leaving'); }, 1200);
};
const playIntro = () => {
  introDone = false;
  intro.classList.remove('is-leaving');
  document.documentElement.classList.add('is-intro');
  introBar.style.transform = 'scaleX(0)';
  introVideo.currentTime = 0;
  requestAnimationFrame(tickBar);
  const playing = introVideo.play();
  if (playing && playing.catch) playing.catch(endIntro);
  // Filet de sécurité : si la vidéo ne démarre pas, on affiche directement le site
  introSafety = setTimeout(() => { if (introVideo.currentTime === 0) endIntro(); }, 4000);
};
introVideo.addEventListener('ended', endIntro);
introVideo.addEventListener('error', endIntro);
document.getElementById('intro-skip').addEventListener('click', endIntro);
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') endIntro(); });
if (document.documentElement.classList.contains('is-intro')) playIntro();
// Bouton « Revoir l'intro » du hero
document.getElementById('replay-intro').addEventListener('click', playIntro);

/* ---------- Compte à rebours ---------- */
const countdown = document.getElementById('countdown');
const cells = {};
countdown.querySelectorAll('[data-unit]').forEach((el) => { cells[el.dataset.unit] = el; });
const pad = (n) => String(n).padStart(2, '0');
let timer;
const tick = () => {
  const diff = EVENT_DATE - Date.now();
  if (diff <= 0) {
    clearInterval(timer);
    document.getElementById('countdown-line').textContent = 'Le hackathon est lancé !';
    return;
  }
  const s = Math.floor(diff / 1000);
  cells.days.textContent = pad(Math.floor(s / 86400));
  cells.hours.textContent = pad(Math.floor((s % 86400) / 3600));
  cells.minutes.textContent = pad(Math.floor((s % 3600) / 60));
  cells.seconds.textContent = pad(s % 60);
};
tick();
timer = setInterval(tick, 1000);

/* ---------- Menu plein écran ---------- */
const menu = document.getElementById('menu');
const menuBtn = document.getElementById('menu-btn');
const menuClose = document.getElementById('menu-close');
const setMenu = (open) => {
  menu.classList.toggle('is-open', open);
  menu.setAttribute('aria-hidden', String(!open));
  menuBtn.setAttribute('aria-expanded', String(open));
  document.body.style.overflow = open ? 'hidden' : '';
  if (open) menuClose.focus();
};
menuBtn.addEventListener('click', () => setMenu(true));
menuClose.addEventListener('click', () => { setMenu(false); menuBtn.focus(); });
menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu.classList.contains('is-open')) { setMenu(false); menuBtn.focus(); } });

/* ---------- Section active (menu + indicateur) ---------- */
// Chaque groupe souligne le lien de la section visible, ou aucun si la section n'y figure pas
const spyGroups = [...document.querySelectorAll('.nav__links, .indicator')];
const spy = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (!entry.isIntersecting) return;
    const hash = '#' + entry.target.id;
    spyGroups.forEach((group) => {
      group.querySelectorAll('a').forEach((a) => a.classList.toggle('is-active', a.getAttribute('href') === hash));
    });
  });
}, { rootMargin: '-45% 0px -50% 0px' });
document.querySelectorAll('main section[id]').forEach((s) => spy.observe(s));

/* ---------- Apparitions au défilement ---------- */
document.querySelectorAll('[data-stagger]').forEach((group) => {
  [...group.children].forEach((child, i) => child.style.setProperty('--d', (i * 0.12) + 's'));
});
document.querySelectorAll('[data-reveal="lines"]').forEach((title) => {
  title.querySelectorAll('.line').forEach((line, i) => line.style.setProperty('--i', i));
});
const revealEls = document.querySelectorAll('[data-reveal]');
if (reduceMotion || !('IntersectionObserver' in window)) {
  revealEls.forEach((el) => el.classList.add('is-in'));
} else {
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-in');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });
  revealEls.forEach((el) => io.observe(el));
}

/* ---------- Effets liés au défilement ---------- */
const nav = document.getElementById('nav');
const progress = document.getElementById('progress');
const hero = document.getElementById('top');
const marquee = document.getElementById('marquee');
const ctaStage = document.getElementById('cta-stage');
const ctaRing = document.getElementById('cta-ring');
const RING_LENGTH = 1106;

let ticking = false;
const update = () => {
  ticking = false;
  const y = window.scrollY;
  const vh = window.innerHeight;
  const max = document.documentElement.scrollHeight - vh;

  nav.classList.toggle('is-scrolled', y > 30);
  progress.style.transform = `scaleX(${max > 0 ? y / max : 0})`;
  if (reduceMotion) return;

  // Hero : l'anneau s'agrandit, le phénix et le titre bougent à des vitesses différentes
  hero.style.setProperty('--p', clamp(y / hero.offsetHeight).toFixed(4));

  // Bandeau : glisse horizontalement au rythme du défilement
  const m = marquee.parentElement.getBoundingClientRect();
  const mp = clamp((vh - m.top) / (vh + m.height));
  marquee.style.transform = `translate3d(${(-mp * 38).toFixed(2)}%, 0, 0)`;

  // Inscription : l'anneau se dessine pendant le défilement
  const c = ctaStage.getBoundingClientRect();
  const cp = clamp((vh - c.top) / (vh * 0.7));
  ctaRing.style.strokeDashoffset = (RING_LENGTH * (1 - cp)).toFixed(1);
};
const requestUpdate = () => {
  if (!ticking) { ticking = true; requestAnimationFrame(update); }
};
window.addEventListener('scroll', requestUpdate, { passive: true });
window.addEventListener('resize', requestUpdate);
update();

/* ---------- Phénix volant ----------
   Au défilement, le phénix quitte le hero, suit la lecture en faisant des allers-retours
   d'un côté à l'autre, puis se pose dans l'anneau de l'inscription. En remontant, il refait
   le chemin inverse et reprend sa place dans le hero.
   Sans aucune action de l'utilisateur pendant 3 s, il s'envole seul pour un tour en huit
   à travers l'écran, puis revient à sa place ; au moindre mouvement, il rentre aussitôt. */
const flyer = document.getElementById('flyer');
const heroPhoenix = document.querySelector('.hero__phoenix');
const ctaPhoenix = ctaStage.querySelector('img');

if (flyer && heroPhoenix && ctaPhoenix && !reduceMotion) {
  const root = document.documentElement;
  const BASE_W = 849;                    // taille réelle de l'image : le phénix est seulement réduit, jamais agrandi
  const BASE_H = 804;
  const mix = (a, b, t) => a + (b - a) * t;
  const smooth = (a, b, x) => { const t = clamp((x - a) / (b - a)); return t * t * (3 - 2 * t); };
  const centerOf = (el) => {
    const r = el.getBoundingClientRect();
    return { x: r.left + r.width / 2, y: r.top + r.height / 2, w: r.width };
  };

  const cur = { x: 0, y: 0, w: 0, rot: 0, flap: 0, phase: 0, opacity: 1 };
  let mode = '';                         // 'hero' | 'cta' | 'flying'
  let raf = 0;
  let lastT = 0;
  let lastY = window.scrollY;
  let scrollVel = 0;                     // vitesse de défilement lissée (px par image)

  // Vol libre quand personne ne touche à la page
  const IDLE_DELAY = 3000;               // inactivité avant le décollage (ms)
  const TOUR_DURATION = 6500;            // durée d'un tour complet (ms)
  const RETURN_DURATION = 700;           // retour à la place quand l'utilisateur bouge (ms)
  let lastActivity = performance.now();
  let tour = null;                       // { start, dir, abortAt, weightAtAbort }

  // Poids du vol libre (0 = trajet normal, 1 = tour complet), avec départ et retour en douceur
  const tourWeight = (now) => {
    if (!tour) return 0;
    const u = (now - tour.start) / TOUR_DURATION;
    let wgt = smooth(0, 0.16, u) * (1 - smooth(0.8, 1, u));
    if (tour.abortAt) wgt = Math.min(wgt, tour.weightAtAbort * (1 - smooth(0, RETURN_DURATION, now - tour.abortAt)));
    if (u >= 1 || (tour.abortAt && now - tour.abortAt >= RETURN_DURATION)) {
      tour = null;
      lastActivity = now;                // le prochain tour attendra à nouveau 3 s
      return 0;
    }
    return wgt;
  };

  // Tour en huit à travers l'écran, en restant sous la barre de navigation
  const tourPoint = (now) => {
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const w = clamp(vw * 0.14, 110, 220);
    const a = ((now - tour.start) / TOUR_DURATION) * Math.PI * 2 * tour.dir;
    return {
      x: vw / 2 + Math.max(0, vw / 2 - w * 0.7 - 24) * Math.sin(a),
      y: vh * 0.54 + vh * 0.24 * Math.sin(2 * a),
      w,
    };
  };

  // Où le phénix doit se trouver pour la position de défilement actuelle
  const target = () => {
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const y = window.scrollY;
    const max = Math.max(1, document.documentElement.scrollHeight - vh);
    const p = y / max;

    // Trajet de vol : allers-retours droite ↔ gauche, avec des paliers sur les côtés pour moins gêner la lecture
    const w = clamp(vw * 0.11, 90, 170);
    const side = Math.max(w * 0.65, vw * 0.09);
    const tri = 1 - Math.abs(((p * 4) % 2) - 1);
    const fly = {
      x: mix(vw - side, side, smooth(0.25, 0.75, tri)),
      y: vh * (0.52 + 0.06 * Math.sin(p * Math.PI * 6)) - clamp(scrollVel * 2.5, -50, 50),
      w,
    };

    // Atterrissage dans l'anneau de l'inscription, au rythme où l'anneau se dessine
    const c = ctaStage.getBoundingClientRect();
    const t2 = smooth(0.4, 0.95, (vh - c.top) / (vh * 0.7));
    const land = centerOf(ctaPhoenix);
    const air = { x: mix(fly.x, land.x, t2), y: mix(fly.y, land.y, t2), w: mix(fly.w, land.w, t2) };

    // Décollage depuis le hero
    const t1 = smooth(0, hero.offsetHeight * 0.55, y);
    const home = centerOf(heroPhoenix);
    return {
      x: mix(home.x, air.x, t1),
      y: mix(home.y, air.y, t1),
      w: mix(home.w, air.w, t1),
      t1, t2,
      // Pendant son apparition, le phénix du hero est encore en fondu : on reprend son opacité
      opacity: mix(parseFloat(getComputedStyle(heroPhoenix).opacity) || 1, 1, t1),
    };
  };

  const render = (bob = 0) => {
    const s = cur.w / BASE_W;
    const f = cur.flap * (0.5 - 0.5 * Math.cos(cur.phase));   // battement d'ailes
    flyer.style.opacity = cur.opacity.toFixed(3);
    flyer.style.transform =
      `translate3d(${(cur.x - BASE_W / 2).toFixed(2)}px, ${(cur.y - BASE_H / 2 + bob).toFixed(2)}px, 0) ` +
      `rotate(${cur.rot.toFixed(2)}deg) scale(${(s * (1 - 0.1 * f)).toFixed(4)}, ${(s * (1 - 0.14 * f)).toFixed(4)})`;
  };

  const setMode = (m) => {
    mode = m;
    root.classList.toggle('flyer-at-hero', m === 'hero');
    root.classList.toggle('flyer-at-cta', m === 'cta');
    root.classList.toggle('flyer-flying', m === 'flying');
  };

  // Le phénix du hero ou de l'inscription s'envole : le phénix volant prend sa place exacte
  const takeOff = (fromEl) => {
    const from = centerOf(fromEl);
    Object.assign(cur, { x: from.x, y: from.y, w: from.w, rot: 0, flap: 0 });
    cur.opacity = fromEl === heroPhoenix ? (parseFloat(getComputedStyle(heroPhoenix).opacity) || 1) : 1;
    render();
    setMode('flying');
    start();
  };

  const frame = (now) => {
    raf = 0;
    const dt = Math.min(64, now - (lastT || now)) || 16;
    lastT = now;

    const y = window.scrollY;
    scrollVel = mix(scrollVel, ((y - lastY) / dt) * 16, 0.25);
    lastY = y;

    const tg = target();
    const wgt = tourWeight(now);
    if (wgt > 0) {
      const tp = tourPoint(now);
      tg.x = mix(tg.x, tp.x, wgt);
      tg.y = mix(tg.y, tp.y, wgt);
      tg.w = mix(tg.w, tp.w, wgt);
      tg.opacity = mix(tg.opacity, 1, wgt);
    }
    // Suivi avec un léger retard ; il se resserre à l'approche de l'atterrissage
    const k = mix(1 - Math.exp(-dt / 110), 0.55, tg.t2 * (1 - wgt));
    const prevX = cur.x;
    cur.x += (tg.x - cur.x) * k;
    cur.y += (tg.y - cur.y) * k;
    cur.w += (tg.w - cur.w) * k;
    cur.opacity += (tg.opacity - cur.opacity) * k;

    // En plein vol seulement : inclinaison dans les virages, battement d'ailes et léger flottement
    const airborne = Math.max(smooth(0.5, 0.9, tg.t1) * (1 - tg.t2), wgt);
    const vx = ((cur.x - prevX) / dt) * 16;
    cur.rot += (clamp(vx * 1.6, -22, 22) * airborne - cur.rot) * (1 - Math.exp(-dt / 140));
    const flapTarget = Math.max(Math.abs(scrollVel) > 1.2 ? airborne : 0, wgt);
    cur.flap += (flapTarget - cur.flap) * (1 - Math.exp(-dt / 160));
    cur.phase += (dt / 360) * Math.PI * 2;
    render(Math.sin(now / 450) * 7 * airborne);

    // Posé : on rend la main au phénix d'origine, exactement au même endroit
    const dist = Math.abs(tg.x - cur.x) + Math.abs(tg.y - cur.y) + Math.abs(tg.w - cur.w);
    if (!tour && y <= 1 && dist < 1.5 && Math.abs(cur.rot) < 0.2) { setMode('hero'); return; }
    if (!tour && tg.t2 >= 1 && dist < 1.5 && Math.abs(cur.rot) < 0.2) { setMode('cta'); return; }
    raf = requestAnimationFrame(frame);
  };

  const start = () => {
    if (!raf) { lastT = 0; raf = requestAnimationFrame(frame); }
  };

  const onScroll = () => {
    if (mode === 'hero' && window.scrollY > 1) takeOff(heroPhoenix);
    else if (mode === 'cta' && target().t2 < 1) takeOff(ctaPhoenix);
    else if (mode === 'flying') start();
  };

  root.classList.add('has-flyer');
  // Position de départ (la page peut s'ouvrir déjà défilée, par exemple après un rechargement)
  const initial = target();
  if (window.scrollY <= 1) setMode('hero');
  else if (initial.t2 >= 1) setMode('cta');
  else {
    Object.assign(cur, { x: initial.x, y: initial.y, w: initial.w, opacity: initial.opacity });
    render();
    setMode('flying');
    start();
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);

  // Toute action de l'utilisateur relance le compte de 3 s et fait rentrer le phénix s'il est en vol libre
  const onActivity = () => {
    const now = performance.now();
    lastActivity = now;
    if (tour && !tour.abortAt) {
      const w = tourWeight(now);
      if (tour) { tour.weightAtAbort = w; tour.abortAt = now; }
    }
  };
  ['pointermove', 'pointerdown', 'wheel', 'keydown', 'touchstart', 'scroll'].forEach((type) =>
    window.addEventListener(type, onActivity, { passive: true }));

  const menuEl = document.getElementById('menu');
  setInterval(() => {
    const now = performance.now();
    // Pas de vol libre pendant l'intro, menu ouvert ou onglet caché : le compte repart de zéro
    if (document.hidden || root.classList.contains('is-intro') || menuEl.classList.contains('is-open')) {
      lastActivity = now;
      return;
    }
    if (tour || now - lastActivity < IDLE_DELAY) return;
    tour = { start: now, dir: target().x > window.innerWidth / 2 ? -1 : 1, abortAt: 0, weightAtAbort: 0 };
    if (mode === 'hero') takeOff(heroPhoenix);
    else if (mode === 'cta') takeOff(ctaPhoenix);
    else start();
  }, 200);
}
