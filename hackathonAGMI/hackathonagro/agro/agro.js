/* Moteur commun des jeux « Hackathon Agro » :
   - une tentative par jeu et par joueur dans le navigateur
   - un minuteur de 10 secondes par partie du jeu
   - le score est gardé localement puis affiché sur le tableau de bord */
(() => {
  'use strict';
  const DASHBOARD = '../dashboard.html';
  const MAX = 10;
  const REDIRECTION_MS = 1400;                     // courte pause pour voir son score, puis classement
  const RANGS = [[2,'Débutant'],[5,'Apprenti'],[8,'Confirmé'],[10,'Expert']];

  window.addEventListener('pointermove', e => {
    document.documentElement.style.setProperty('--mx', e.clientX + 'px');
    document.documentElement.style.setProperty('--my', e.clientY + 'px');
  }, { passive: true });

  const $ = (s, r = document) => r.querySelector(s);
  const formatDuree = secondes => {
    if (secondes < 60) return `${secondes} s`;
    const minutes = Math.floor(secondes / 60);
    const reste = secondes % 60;
    return reste ? `${minutes} min ${reste} s` : `${minutes} min`;
  };
  const formatHorloge = millisecondes => {
    const secondes = Math.ceil(millisecondes / 1000);
    return `${String(Math.floor(secondes / 60)).padStart(2, '0')}:${String(secondes % 60).padStart(2, '0')}`;
  };

  window.Agro = {
    MAX,
    shuffle: a => a.map(x => [Math.random(), x]).sort((p, q) => p[0] - q[0]).map(x => x[1]),

    init(cfg) {
      const jeu = cfg.jeu;
      if (!window.DevSquad?.currentUser()) {
        const retour = encodeURIComponent(`agro/${jeu}.html`);
        window.location.replace(`../connexion.html?retour=${retour}`);
        return;
      }

      const dureeSecondes = Math.max(1, Math.floor(Number(cfg.dureeSecondes) || 180));
      const DUREE = dureeSecondes * 1000;
      const nombreParties = Math.max(1, Math.floor(Number(cfg.partCount) || 1));
      const nomPartie = String(cfg.partName || 'Partie');
      const app = $('#app');
      let actif = false, fini = false, score = 0, raf = 0, partieCourante = 1;
      const etiquettePartie = () => nombreParties > 1
        ? `${nomPartie} ${partieCourante}/${nombreParties} · temps restant`
        : `Temps restant · ${nomPartie.toLocaleLowerCase('fr')}`;

      app.innerHTML = `
        <span class="tag">${cfg.niveau}</span>
        <h1>${cfg.titre}</h1>
        <p class="lead">${cfg.lead}</p>
        <div class="rules">
          <span class="rule">⏱ ${formatDuree(dureeSecondes)} par ${nomPartie.toLocaleLowerCase('fr')}</span>
          <span class="rule">🔒 Une seule partie</span>
          <span class="rule">💾 Score gardé sur cet appareil</span>
        </div>
        <div class="card" id="intro"><button class="btn" id="go">▶ Lancer le jeu</button><p class="notice" id="note"></p></div>
        <div class="card hidden" id="stage">
          <div class="sun" id="sun"><i id="sun-bar"></i></div>
          <div class="clock"><span id="part-label">${etiquettePartie()}</span><b id="clock">${formatHorloge(DUREE)}</b><span class="sc">Points <b id="pts">0</b>/${MAX}</span></div>
          <div id="arena"></div>
        </div>
        <div class="card end hidden" id="end"></div>`;

      const go = $('#go'), note = $('#note');

      const lock = (record) => {
        go.disabled = true; go.textContent = '🔒 Déjà joué';
        const points = Math.max(0, Math.min(MAX, Math.round(Number(record?.score) || 0)));
        note.textContent = record
          ? `Ton essai est déjà utilisé (${points}/${MAX} points). `
          : 'Une seule partie par jeu. ';
        const link = document.createElement('a');
        link.href = DASHBOARD;
        link.textContent = 'Voir mon tableau de bord →';
        note.append(link);
      };

      /* Chaque étape possède son propre minuteur ; à 0, la tentative s'arrête. */
      function lancerMinuteur() {
        cancelAnimationFrame(raf);
        const t0 = performance.now(), bar = $('#sun-bar'), clock = $('#clock'), sun = $('#sun');
        bar.style.transform = 'scaleX(1)';
        clock.textContent = formatHorloge(DUREE);
        sun.classList.remove('hot');
        const tick = (now) => {
          const left = Math.max(0, DUREE - (now - t0));
          bar.style.transform = `scaleX(${left / DUREE})`;
          clock.textContent = formatHorloge(left);
          sun.classList.toggle('hot', left < Math.min(15000, DUREE / 10));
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
        nextPart() {
          if (!actif || fini || partieCourante >= nombreParties) return false;
          partieCourante++;
          $('#part-label').textContent = etiquettePartie();
          lancerMinuteur();
          return true;
        },
        finish() { terminer(false); }          // fin anticipée (tout est terminé avant la fin du chrono)
      };

      function terminer(parti) {
        if (!actif || fini) return;
        fini = true; actif = false;
        cancelAnimationFrame(raf);
        window.DevSquad.finishGame(jeu, score, parti);
        if (parti) return;
        const rang = (RANGS.find(r => score <= r[0]) || RANGS[RANGS.length - 1])[1];
        $('#stage').classList.add('hidden');
        const end = $('#end');
        end.classList.remove('hidden');
        end.innerHTML = `<p>Partie terminée</p><div class="big">${score}/${MAX}</div><p class="rank">${rang}</p>
          <p class="lead" style="margin:6px 0 0">Score enregistré. Retour au tableau de bord…</p>`;
        // replace : revenir en arrière ne relance pas la partie terminée
        setTimeout(() => { location.replace(DASHBOARD); }, REDIRECTION_MS);
      }

      function demarrer() {
        go.disabled = true; note.textContent = '';
        try {
          if (!window.DevSquad.reserveGame(jeu, dureeSecondes, nombreParties)) {
            lock(window.DevSquad.gameRecord(jeu));
            return;
          }
        } catch (error) {
          note.textContent = 'Le navigateur ne peut pas enregistrer cet essai. Ouvre le site sur localhost et réessaie.';
          go.disabled = false;
          return;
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

      const existingRecord = window.DevSquad.gameRecord(jeu);
      if (existingRecord) lock(existingRecord);
    }
  };
})();
