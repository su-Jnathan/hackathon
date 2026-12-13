/* Moteur commun des jeux « Hackathon Mine » : temps propre à chaque jeu (cfg.dureeMs),
   une seule partie, score envoyé puis classement */
(() => {
  'use strict';
  const BASE = 'php/';
  const CLASSEMENT = '../../classement-direct.php';
  const DUREE = 7000; // durée par défaut ; chaque jeu donne la sienne (cfg.dureeMs)
  const MAX = 10;
  const RANGS = [[2,'Apprenti mineur'],[5,'Mineur de fond'],[8,'Chef de galerie'],[10,'Maître géologue']];

  window.addEventListener('pointermove', e => {
    document.documentElement.style.setProperty('--mx', e.clientX + 'px');
    document.documentElement.style.setProperty('--my', e.clientY + 'px');
  }, { passive: true });

  const el = (html) => { const d = document.createElement('div'); d.innerHTML = html.trim(); return d.firstChild; };
  const $ = (s, r = document) => r.querySelector(s);

  window.Mine = {
    DUREE, MAX,
    shuffle: a => a.map(x => [Math.random(), x]).sort((p, q) => p[0] - q[0]).map(x => x[1]),

    init(cfg) {
      const jeu = cfg.jeu;
      const flag = 'mine-joue-' + jeu;
      const app = $('#app');
      let actif = false, fini = false, score = 0, local = false, timerRaf = 0;
      const dureeJeu = Number(cfg.dureeMs) || DUREE;
      // Moins d'une minute : « 14.3 » ; au-delà : « 1:30 ».
      const horloge = (ms) => (ms >= 60000
        ? `${Math.floor(ms / 60000)}:${String(Math.floor((ms % 60000) / 1000)).padStart(2, '0')}`
        : (ms / 1000).toFixed(1));

      app.innerHTML = `
        <span class="tag">${cfg.niveau}</span>
        <h1>${cfg.titre}</h1>
        <p class="lead">${cfg.lead}</p>
        <div class="rules">
          <span class="rule">${cfg.regleTemps || '7 secondes'}</span>
          <span class="rule">Une seule partie</span>
          <span class="rule">Score direct au classement</span>
        </div>
        <div class="card" id="intro"><button class="btn" id="go">Descendre dans la mine</button><p class="notice" id="note"></p></div>
        <div class="card hidden" id="stage">
          <div class="fuse" id="fuse"><i id="fuse-bar"></i></div>
          <div class="clock"><span>${cfg.libelleTemps || 'Temps restant'}</span><b id="clock">${horloge(dureeJeu)}</b><span class="sc">Points <b id="pts">0</b>/${MAX}</span></div>
          <div id="arena"></div>
        </div>
        <div class="card end hidden" id="end"></div>`;

      const go = $('#go'), note = $('#note');

      const lock = (pts) => {
        go.disabled = true; go.textContent = 'Déjà joué';
        note.innerHTML = (Number.isInteger(pts) ? `Ton score de <b>${pts}/${MAX}</b> est enregistré. ` : 'Une seule partie par jeu. ') +
          `<a style="color:var(--amber)" href="${CLASSEMENT}">Voir le classement</a>`;
      };

      const ctx = {
        arena: $('#arena'),
        setScore(n) { score = Math.max(0, Math.min(MAX, Math.round(n))); $('#pts').textContent = score; },
        get score() { return score; },
        /* Lance (ou relance) la mèche de `ms` millisecondes */
        timer(ms, onExpire) {
          cancelAnimationFrame(timerRaf);
          const t0 = performance.now(), bar = $('#fuse-bar'), clock = $('#clock'), fuse = $('#fuse');
          const tick = (now) => {
            const left = Math.max(0, ms - (now - t0));
            bar.style.transform = `scaleX(${left / ms})`;
            clock.textContent = horloge(left);
            fuse.classList.toggle('hot', left < Math.min(5000, ms * 0.2)); // les dernières secondes
            if (left <= 0) { if (actif && !fini) onExpire(); return; }
            timerRaf = requestAnimationFrame(tick);
          };
          timerRaf = requestAnimationFrame(tick);
        },
        stopTimer() { cancelAnimationFrame(timerRaf); },
        finish() { terminer(false); }
      };

      function envoyer() {
        const payload = JSON.stringify({ points_obtenus: score });
        const url = BASE + 'enregistrer_score.php?jeu=' + jeu;
        if (local) return;
        let ok = false;
        try { ok = navigator.sendBeacon && navigator.sendBeacon(url, new Blob([payload], { type: 'application/json' })); } catch (e) {}
        if (!ok) fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true, credentials: 'same-origin' }).catch(() => {});
      }

      function terminer(parti) {
        if (!actif || fini) return;
        fini = true; actif = false;
        cancelAnimationFrame(timerRaf);
        try { localStorage.setItem(flag, String(score)); } catch (e) {}
        envoyer();
        if (parti) return;
        const rang = (RANGS.find(r => score <= r[0]) || RANGS[3])[1];
        $('#stage').classList.add('hidden');
        const end = $('#end');
        end.classList.remove('hidden');
        end.innerHTML = `<p>Fin de partie</p><div class="big">${score}/${MAX}</div><p class="rank">${rang}</p>
          <p class="lead" style="margin:6px 0 18px">Score enregistré. Direction le classement…</p>
          <a class="btn" href="${CLASSEMENT}" style="text-decoration:none;display:inline-block">Voir le classement</a>`;
        setTimeout(() => { location.href = CLASSEMENT; }, 3500);
      }

      async function demarrer() {
        go.disabled = true; note.textContent = '';
        let mode = 'ok';
        try {
          const r = await fetch(BASE + 'commencer_partie.php?jeu=' + jeu, { method: 'POST', credentials: 'same-origin', cache: 'no-store' });
          const d = await r.json();
          if (r.status === 409) { lock(d.points); return; }
          if (r.status === 401) { note.textContent = d.message || 'Connecte-toi avant de jouer.'; go.disabled = false; return; }
          if (!r.ok || !d.success) { note.textContent = d.message || 'Impossible de démarrer la partie.'; go.disabled = false; return; }
        } catch (e) { mode = 'local'; }
        if (mode === 'local') {
          // Pas de serveur PHP (test en local) : on bloque quand même la rejouabilité via le navigateur.
          let deja = null; try { deja = localStorage.getItem(flag); } catch (e) {}
          if (deja !== null) { lock(Number(deja)); return; }
          local = true;
        }
        $('#intro').classList.add('hidden');
        $('#stage').classList.remove('hidden');
        actif = true; fini = false; score = 0;
        cfg.play(ctx);
      }

      go.addEventListener('click', demarrer);
      window.addEventListener('pagehide', () => terminer(true));
      document.addEventListener('visibilitychange', () => { if (document.hidden) terminer(true); });

      // Déjà joué ? Seul le serveur fait foi : c'est le compte qui a joué, pas le navigateur
      // (sur un ordinateur partagé, l'étudiant suivant ne doit pas être bloqué).
      fetch(BASE + 'commencer_partie.php?jeu=' + jeu, { credentials: 'same-origin', cache: 'no-store' })
        .then(r => r.json()).then(d => { if (d.deja_joue) lock(d.points); }).catch(() => {});
    }
  };
})();
