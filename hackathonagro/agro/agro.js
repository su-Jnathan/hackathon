/* Moteur commun des jeux « Hackathon Agro » :
   - UNE seule partie par jeu (verrou serveur + navigateur)
   - 7 secondes pour TOUT le jeu (un seul minuteur global)
   - à la fin : score envoyé, puis redirection directe vers le classement (pas de rejeu) */
(() => {
  'use strict';
  const BASE = 'php/';
  const CLASSEMENT = '../index.html#classement';   // ← à remplacer par '../classement.php' si cette page existe
  const DUREE = 7000;                              // 7 secondes pour tout le jeu
  const MAX = 10;
  const REDIRECTION_MS = 1400;                     // courte pause pour voir son score, puis classement
  const RANGS = [[2,'Graine'],[5,'Jeune pousse'],[8,'Agronome confirmé'],[10,'Maître agronome']];

  window.addEventListener('pointermove', e => {
    document.documentElement.style.setProperty('--mx', e.clientX + 'px');
    document.documentElement.style.setProperty('--my', e.clientY + 'px');
  }, { passive: true });

  const $ = (s, r = document) => r.querySelector(s);

  window.Agro = {
    DUREE, MAX,
    shuffle: a => a.map(x => [Math.random(), x]).sort((p, q) => p[0] - q[0]).map(x => x[1]),

    init(cfg) {
      const jeu = cfg.jeu;
      const flag = 'agro-joue-' + jeu;
      const app = $('#app');
      let actif = false, fini = false, score = 0, local = false, raf = 0;

      app.innerHTML = `
        <span class="tag">${cfg.niveau}</span>
        <h1>${cfg.titre}</h1>
        <p class="lead">${cfg.lead}</p>
        <div class="rules">
          <span class="rule">⏱ 7 secondes en tout</span>
          <span class="rule">🔒 Une seule partie</span>
          <span class="rule">🏁 Score direct au classement</span>
        </div>
        <div class="card" id="intro"><button class="btn" id="go">🌱 Entrer dans le champ</button><p class="notice" id="note"></p></div>
        <div class="card hidden" id="stage">
          <div class="sun" id="sun"><i id="sun-bar"></i></div>
          <div class="clock"><span>Temps restant</span><b id="clock">7.0</b><span class="sc">Points <b id="pts">0</b>/${MAX}</span></div>
          <div id="arena"></div>
        </div>
        <div class="card end hidden" id="end"></div>`;

      const go = $('#go'), note = $('#note');

      const lock = (pts) => {
        go.disabled = true; go.textContent = '🔒 Déjà joué';
        note.innerHTML = (Number.isInteger(pts) ? `Ton score de <b>${pts}/${MAX}</b> est enregistré. ` : 'Une seule partie par jeu. ') +
          `<a href="${CLASSEMENT}">Voir le classement →</a>`;
      };

      /* Un seul minuteur pour tout le jeu : à 0, la partie s'arrête. */
      function lancerMinuteur() {
        const t0 = performance.now(), bar = $('#sun-bar'), clock = $('#clock'), sun = $('#sun');
        const tick = (now) => {
          const left = Math.max(0, DUREE - (now - t0));
          bar.style.transform = `scaleX(${left / DUREE})`;
          clock.textContent = (left / 1000).toFixed(1);
          sun.classList.toggle('hot', left < 1500);
          if (left <= 0) { terminer(false); return; }
          raf = requestAnimationFrame(tick);
        };
        raf = requestAnimationFrame(tick);
      }

      const ctx = {
        arena: $('#arena'),
        setScore(n) { if (fini) return; score = Math.max(0, Math.min(MAX, Math.round(n))); $('#pts').textContent = score; },
        get score() { return score; },
        get over() { return fini; },
        finish() { terminer(false); }          // fin anticipée (tout est terminé avant 7 s)
      };

      function envoyer() {
        if (local) return;
        const payload = JSON.stringify({ points_obtenus: score });
        const url = BASE + 'enregistrer_score.php?jeu=' + jeu;
        let ok = false;
        try { ok = navigator.sendBeacon && navigator.sendBeacon(url, new Blob([payload], { type: 'application/json' })); } catch (e) {}
        if (!ok) fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true, credentials: 'same-origin' }).catch(() => {});
      }

      function terminer(parti) {
        if (!actif || fini) return;
        fini = true; actif = false;
        cancelAnimationFrame(raf);
        try { localStorage.setItem(flag, String(score)); } catch (e) {}
        envoyer();
        if (parti) return;
        const rang = (RANGS.find(r => score <= r[0]) || RANGS[RANGS.length - 1])[1];
        $('#stage').classList.add('hidden');
        const end = $('#end');
        end.classList.remove('hidden');
        end.innerHTML = `<p>Récolte terminée</p><div class="big">${score}/${MAX}</div><p class="rank">${rang}</p>
          <p class="lead" style="margin:6px 0 0">Score enregistré. Direction le classement…</p>`;
        // replace : le bouton « retour » ne ramène pas dans la partie terminée
        setTimeout(() => { location.replace(CLASSEMENT); }, REDIRECTION_MS);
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
          // Pas de serveur PHP (test en local) : on bloque quand même le rejeu via le navigateur.
          let deja = null; try { deja = localStorage.getItem(flag); } catch (e) {}
          if (deja !== null) { lock(Number(deja)); return; }
          local = true;
        }
        $('#intro').classList.add('hidden');
        $('#stage').classList.remove('hidden');
        actif = true; fini = false; score = 0;
        cfg.play(ctx);
        lancerMinuteur();
      }

      go.addEventListener('click', demarrer);
      window.addEventListener('pagehide', () => terminer(true));
      document.addEventListener('visibilitychange', () => { if (document.hidden) terminer(true); });

      // Déjà joué ?
      try { const d = localStorage.getItem(flag); if (d !== null) lock(Number(d)); } catch (e) {}
      fetch(BASE + 'commencer_partie.php?jeu=' + jeu, { credentials: 'same-origin', cache: 'no-store' })
        .then(r => r.json()).then(d => { if (d.deja_joue) lock(d.points); }).catch(() => {});
    }
  };
})();
