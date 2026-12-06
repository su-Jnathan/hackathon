// Fond animé : braises orange et mots de pseudocode qui montent. Couleur lue dans style.css (--accent-rgb).
(() => {
  const cv = document.getElementById('fond'), g = cv.getContext('2d');
  const rgb = (getComputedStyle(document.documentElement).getPropertyValue('--accent-rgb').trim() || '247 125 39').split(/[\s,]+/).join(',');
  const mots = ['Pour', 'Si', 'FinSi', 'Tant que', 'MOD', 'DIV', '<=', '>=', 'T[i]', 'nb = nb + 1', 'Afficher', 'FinPour', 'i', '0', '1'];
  const reduit = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let w, h, ps = [], dernier = 0;
  const neuf = (init) => ({ x: Math.random() * w, y: init ? Math.random() * h : h + 20, v: 0.25 + Math.random() * 0.5, ph: Math.random() * 6.28,
    t: Math.random() < 0.55 ? mots[(Math.random() * mots.length) | 0] : null, r: 1 + Math.random() * 2, a: 0.1 + Math.random() * 0.25 });
  const taille = () => {
    const dpr = Math.min(devicePixelRatio || 1, 2);
    w = innerWidth; h = innerHeight; cv.width = w * dpr; cv.height = h * dpr; g.setTransform(dpr, 0, 0, dpr, 0, 0);
    ps = Array.from({ length: Math.round(Math.min(70, (w * h) / 20000)) }, () => neuf(true));
  };
  const dessiner = (now) => {
    const dt = Math.min(50, now - dernier) / 16.7; dernier = now;
    const jeu = document.querySelector('#s-jeu.is-on'), k = jeu ? 0.5 : 1;
    const col = jeu && document.querySelector('.cc-timer.urgent') ? '255,59,48' : rgb;
    g.clearRect(0, 0, w, h); g.font = '13px Consolas, monospace';
    for (let i = 0; i < ps.length; i++) {
      const p = ps[i];
      p.y -= p.v * dt * (jeu ? 0.6 : 1); p.x += Math.sin(now / 1500 + p.ph) * 0.2;
      if (p.y < -20) { ps[i] = neuf(false); continue; }
      g.fillStyle = `rgba(${col},${(p.a * k * Math.min(1, p.y / (h * 0.3))).toFixed(3)})`;
      if (p.t) g.fillText(p.t, p.x, p.y); else { g.beginPath(); g.arc(p.x, p.y, p.r, 0, 6.283); g.fill(); }
    }
  };
  const boucle = (now) => { requestAnimationFrame(boucle); if (!document.hidden) dessiner(now); };
  addEventListener('resize', taille); taille();
  reduit ? dessiner(0) : requestAnimationFrame(boucle);
})();
