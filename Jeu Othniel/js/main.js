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
const spyGroups = [...document.querySelectorAll('.indicator')];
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

