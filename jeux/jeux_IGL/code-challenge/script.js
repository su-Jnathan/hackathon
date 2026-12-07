(() => {
  const RETOUR_IMMEDIAT = true; // true : image + son juste/faux pendant l'épreuve (réglage organisateurs)
  const $ = (s) => document.querySelector(s);
  const $$ = (s) => [...document.querySelectorAll(s)];
  const API = window.CCE_API || null; // défini par api_client.js (version serveur)
  const norm = (s) => s.toLowerCase().replace(/\s+/g, '');
  const ESSAI = { n: 0, consigne: 'Essai : complétez pour afficher 6.', code: ['x = 2', 'y = {1}', 'Afficher x * y'], reponses: [['3']], temps: 30 };

  /* ----- Sons : fichiers de son/ (valide.mp3, fahhh.mp3). Musique de fond facultative :
     déposer le fichier dans son/ puis indiquer son nom dans FICHIERS.musique. ----- */
  let muet = false, ctx;
  const FICHIERS = { ok: 'valide.mp3', ko: 'fahhh.mp3', musique: '' }; // noms exacts des fichiers dans son/ ('' = pas de musique)
  const aud = (f) => { const a = new Audio('son/' + f); a.addEventListener('error', () => console.warn('Son introuvable : son/' + f)); return a; };
  const silence = { play: () => Promise.resolve(), pause: () => {} }; // tient lieu de musique absente
  const sons = { ok: aud(FICHIERS.ok), ko: aud(FICHIERS.ko), musique: FICHIERS.musique ? aud(FICHIERS.musique) : silence };
  sons.musique.loop = true; sons.musique.volume = 0.25;
  const jouer = (a, ms = 2400) => { if (muet) return; a.currentTime = 0; a.play().catch(() => {}); clearTimeout(a.arret); a.arret = setTimeout(() => a.pause(), ms); };
  const bip = (f, d = 0.08, v = 0.08) => {
    if (muet) return;
    try { ctx = ctx || new AudioContext(); const o = ctx.createOscillator(), g = ctx.createGain(); o.frequency.value = f; g.gain.value = v; o.connect(g); g.connect(ctx.destination); o.start(); o.stop(ctx.currentTime + d); } catch (e) {}
  };

  /* ----- État ----- */
  let liste, essai, i, res, ev, sorties, t0, duree, tm = 0, lastS, enCours = false, absent = 0, total = 0;
  const show = (id) => $$('.cc-screen').forEach((s) => s.classList.toggle('is-on', s.id === id));

  const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  const rendre = (lignes) => lignes.map((l) => '<div class="ln">' + esc(l).replace(
    /\{(\d+)\}|("[^"]*")|\b(Pour|Tant que|FinTantQue|FinPour|Si|Alors|FinSi|Afficher|MOD|DIV|Enregistrement)\b|\b(\d+)\b/g,
    (m, h, s, k, n) => h ? `<input data-k="${h - 1}" autocomplete="off" spellcheck="false">` : s ? `<i class="st">${s}</i>` : k ? `<i class="kw">${k}</i>` : `<i class="nu">${n}</i>`
  ) + '</div>').join('');

  /* ----- Déroulement ----- */
  const lancer = (modeEssai) => {
    essai = modeEssai; liste = essai ? [ESSAI] : (API ? [] : DataLayer.questions());
    i = 0; res = []; ev = []; sorties = 0; enCours = true;
    if (!muet) sons.musique.play().catch(() => {});
    const go = () => {
      let c = 3; $('#cpt').textContent = c; show('s-decompte'); bip(440);
      const t = setInterval(() => {
        c--;
        if (c === 0) { clearInterval(t); question(); } else { $('#cpt').textContent = c; bip(440); }
      }, 1000);
    };
    // Version serveur : on crée (ou reprend) la tentative avant le décompte
    (API && !essai) ? API.demarrer().then(go).catch((e) => { enCours = false; sons.musique.pause(); erreur(e); }) : go();
  };

  // Version serveur : la question (sans les réponses) vient du serveur, qui lance aussi le chrono
  const question = async () => {
    if (API && !essai) {
      const d = await API.question().catch((e) => erreur(e, question));
      if (!d) return;
      if (d.fini) return bilanServeur(d.resultat);
      liste = [{ n: d.numero, consigne: d.consigne, code: d.code, temps: d.temps }]; i = 0; total = d.total;
    } else total = liste.length;
    afficher();
  };

  const afficher = () => {
    const q = liste[i];
    show('s-jeu');
    $('#num').textContent = essai ? 'ESSAI' : `Question ${q.n} / ${total}`;
    $('#consigne').textContent = q.consigne;
    $('#code').innerHTML = rendre(q.code);
    $('#fb').textContent = '';
    const champs = $$('#code input');
    champs.forEach((el, k) => {
      el.addEventListener('paste', (e) => e.preventDefault());
      el.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        champs[k + 1] ? champs[k + 1].focus() : terminer();
      });
    });
    champs[0].focus();
    duree = q.temps * 1000; lastS = null; t0 = performance.now();
    clearInterval(tm); tm = setInterval(tick, 100); tick();
  };

  const tick = () => {
    const reste = duree - (performance.now() - t0), s = Math.max(0, Math.ceil(reste / 1000));
    $('#sec').textContent = s;
    $('#arc').style.strokeDashoffset = (339.3 * (1 - Math.max(0, reste) / duree)).toFixed(1);
    $('.cc-timer').classList.toggle('urgent', s <= 3);
    if (s !== lastS) { lastS = s; if (s > 0 && s <= 3) bip(880, 0.1, 0.1); }
    if (reste <= 0) terminer();
  };

  const terminer = () => {
    if (!tm) return;
    clearInterval(tm); tm = 0;
    const q = liste[i], dt = Math.min((performance.now() - t0) / 1000, q.temps);
    const saisies = $$('#code input').map((e) => e.value);
    if (API && !essai) return repondreServeur(saisies); // le serveur corrige et chronomètre
    const ok = q.reponses.every((acc, k) => acc.map(norm).includes(norm(saisies[k] || '')));
    res.push({ n: q.n, ok, temps: +dt.toFixed(2), saisies });
    $$('#code input').forEach((e) => { e.disabled = true; });
    const retour = essai || RETOUR_IMMEDIAT;
    if (retour) {
      $('#fb').innerHTML = `<img src="image/${ok ? 'juste' : 'faux'}.jpeg" alt=""><b>${ok ? 'Bonne réponse' : 'Mauvaise réponse'}</b>`;
      jouer(ok ? sons.ok : sons.ko);
    } else { $('#fb').textContent = 'Réponse enregistrée'; bip(660, 0.06); }
    setTimeout(() => { if (!enCours) return; (++i < liste.length) ? question() : bilan(); }, retour ? 2500 : 600);
  };

  const bilan = () => {
    enCours = false; clearInterval(tm); tm = 0; sons.musique.pause();
    const bonnes = res.filter((r) => r.ok), somme = (a) => a.reduce((t, r) => t + r.temps, 0);
    const statut = sorties >= 3 ? 'à vérifier' : sorties >= 2 ? 'suspect' : 'normal';
    const resultat = {
      jeu: 'code-challenge', candidat: $('#nom').value.trim() || 'Candidat test',
      score: bonnes.length, scoreMax: liste.length, tempsTotal: +somme(res).toFixed(1),
      departage: { bonnes8a10: bonnes.filter((r) => r.n >= 8).length, tempsBonnes: +somme(bonnes).toFixed(1) },
      statut, evenements: ev
    };
    $('#r-score').textContent = essai ? 'Essai terminé' : `${resultat.score} / ${resultat.scoreMax}`;
    $('#r-detail').textContent = essai ? 'Tout est prêt : lancez l\'épreuve quand vous voulez.'
      : `Temps total : ${resultat.tempsTotal} s · Statut : ${statut} · Sorties de page : ${sorties}`;
    $('#r-liste').innerHTML = essai ? '' : res.map((r) => `<li><img src="image/${r.ok ? 'juste' : 'faux'}.jpeg" alt=""> Q${r.n} · ${r.ok ? 'juste' : 'faux'} · ${r.temps.toFixed(1)} s</li>`).join('');
    show('s-resultat');
    [523, 659, 784].forEach((f, k) => setTimeout(() => bip(f, 0.2, 0.1), k * 180));
    if (!essai) { res.forEach((r, k) => setTimeout(() => jouer(r.ok ? sons.ok : sons.ko, 800), 1200 + k * 900)); DataLayer.envoyer(resultat); }
  };

  /* ----- Version serveur ----- */
  // reprise : action relancée par le bouton « Réessayer »
  const erreur = (e, reprise) => { alerte('Erreur', e && e.message ? e.message : 'Connexion impossible', reprise); };

  // Envoie les saisies au serveur, qui vérifie le délai, corrige et enregistre
  const repondreServeur = async (saisies) => {
    $$('#code input').forEach((e) => { e.disabled = true; });
    const d = await API.repondre(saisies).catch((e) => {
      // 409 : le serveur avait déjà reçu cette réponse, on passe à la suite.
      if (e.statut === 409) question();
      else erreur(e, () => repondreServeur(saisies));
    });
    if (!d) return;
    const retour = d.correcte !== undefined; // le serveur n'envoie juste/faux que si RETOUR_IMMEDIAT = true (config.php)
    if (retour) {
      $('#fb').innerHTML = `<img src="image/${d.correcte ? 'juste' : 'faux'}.jpeg" alt=""><b>${d.correcte ? 'Bonne réponse' : 'Mauvaise réponse'}</b>`;
      jouer(d.correcte ? sons.ok : sons.ko);
    } else { $('#fb').textContent = 'Réponse enregistrée'; bip(660, 0.06); }
    setTimeout(() => { if (enCours) d.fini ? bilanServeur(d.resultat) : question(); }, retour ? 2500 : 600);
  };

  // Affiche le résultat calculé par le serveur
  const bilanServeur = (r) => {
    enCours = false; apresAlerte = null; clearInterval(tm); tm = 0; sons.musique.pause();
    const libelle = { termine: 'normal', suspect: 'suspect', a_verifier: 'à vérifier' };
    $('#r-score').textContent = `${r.score} / ${r.scoreMax}`;
    $('#r-detail').textContent = `Temps total : ${r.tempsTotal} s · Statut : ${libelle[r.statut] || r.statut} · Sorties de page : ${r.sorties}`;
    $('#r-liste').innerHTML = r.details.map((x) => `<li><img src="image/${x.correcte ? 'juste' : 'faux'}.jpeg" alt=""> Q${x.n} · ${x.correcte ? 'juste' : 'faux'} · ${Number(x.temps).toFixed(1)} s</li>`).join('');
    show('s-resultat');
    [523, 659, 784].forEach((f, k) => setTimeout(() => bip(f, 0.2, 0.1), k * 180));
    r.details.forEach((x, k) => setTimeout(() => jouer(x.correcte ? sons.ok : sons.ko, 800), 1200 + k * 900));
  };

  /* ----- Anti-triche : sorties de la page ----- */
  let apresAlerte = null;
  const alerte = (t, p, reprise = null) => {
    $('#a-t').textContent = t; $('#a-p').textContent = p;
    // Un avertissement ne doit pas faire perdre une reprise en attente.
    apresAlerte = reprise || apresAlerte;
    $('#a-ok').textContent = apresAlerte ? 'Réessayer' : 'Reprendre';
    $('#alerte').classList.add('on'); $('#a-ok').focus();
  };
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { absent = performance.now(); return; }
    if (!enCours || essai) return;
    if (API) { // version serveur : c'est le serveur qui compte les sorties et décide de la fin
      API.evenement(+((performance.now() - absent) / 1000).toFixed(1)).then((d) => {
        if (d.fini) { alerte('Épreuve terminée', 'Trop de sorties : tentative marquée « à vérifier » pour les organisateurs.'); bilanServeur(d.resultat); }
        else if (d.sorties === 1) alerte('Avertissement', 'Vous avez quitté la page. Le chronomètre continue.');
        else alerte('Dernier avertissement', "Sortie signalée comme suspecte. Une 3e sortie met fin à l'épreuve.");
      }).catch(erreur);
      return;
    }
    sorties++;
    ev.push({ type: 'sortie_page', question: liste[i] ? liste[i].n : null, rang: sorties, absence_s: +((performance.now() - absent) / 1000).toFixed(1), heure: new Date().toISOString() });
    if (sorties === 1) alerte('Avertissement', 'Vous avez quitté la page. Le chronomètre continue.');
    else if (sorties === 2) alerte('Dernier avertissement', 'Sortie signalée comme suspecte. Une 3e sortie met fin à l\'épreuve.');
    else { alerte('Épreuve terminée', 'Trop de sorties : tentative marquée « à vérifier » pour les organisateurs.'); bilan(); }
  });

  /* ----- Boutons ----- */
  $('#b-essai').onclick = () => lancer(true);
  $('#b-start').onclick = () => lancer(false);
  $('#b-ok').onclick = terminer;
  $('#b-retour').onclick = () => show('s-consignes');
  $('#a-ok').onclick = () => {
    $('#alerte').classList.remove('on');
    const suite = apresAlerte; apresAlerte = null;
    if (suite) suite();
  };
  $('#son').onclick = () => {
    muet = !muet; $('#son').textContent = muet ? 'Son : non' : 'Son : oui';
    muet ? sons.musique.pause() : (enCours && sons.musique.play().catch(() => {}));
  };
})();
