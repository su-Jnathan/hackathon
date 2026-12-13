/**
 * surveillance.js — END, l'assistante de surveillance, et le détecteur anti-fraude.
 *
 * Les textes et les fréquences sont dans js/end-messages.js (modifiable).
 *
 * Le navigateur ne fait que REMONTER des événements (api/surveillance.php) :
 * c'est le serveur qui les enregistre, les compte et décide du ton de END
 * (1er incident : bulle orange ; 2e : bulle rouge et l'avatar tremble ;
 * 3e et plus : dernier avertissement, signalement prioritaire à Jonathan).
 *
 * Surveillé uniquement pendant un jeu (contexte « epreuve ») : changement
 * d'onglet ou de fenêtre, sortie du plein écran, copier / couper / coller,
 * clic droit, raccourcis des outils de développement, fenêtre fortement
 * redimensionnée, rafale de réponses après une longue inactivité. Partout :
 * le site ouvert dans un deuxième onglet pendant un jeu.
 * Rien d'autre n'est collecté : ni caméra, ni micro, ni capture d'écran,
 * ni historique de navigation.
 *
 * Les événements attendent dans une file (localStorage) tant que le
 * serveur ne les a pas reçus : une coupure réseau ne les perd pas.
 */

(() => {
  'use strict';

  const conf = document.getElementById('surveillance');
  if (!conf) return;

  const M = window.END_MESSAGES || {};
  const API = conf.dataset.api;
  const JETON = conf.dataset.jeton;
  const JOUEUR = conf.dataset.joueur;
  const APERCU = conf.dataset.contexte === 'apercu'; // administrateur : END parle, rien n'est surveillé
  const EPREUVE = conf.dataset.contexte === 'epreuve';
  const JEU = conf.dataset.jeu || '';
  const FIN = conf.dataset.fin ? Date.parse(conf.dataset.fin) : NaN;
  const BATTEMENT = (Number(conf.dataset.battement) || 20) * 1000;
  const CLE_FILE = 'surveillance-file-' + JOUEUR;
  const DUREE_BULLE = (Number(M.dureeBulleSecondes) || 6) * 1000;
  // Page Jeux : entrée en scène, puis un message aléatoire toutes les 10 secondes.
  const PAGE_JEUX = conf.dataset.page === 'jeux' && !EPREUVE;
  const J = M.pageJeux || {};
  const PRENOM = conf.dataset.prenom || '';
  const FILIERE = conf.dataset.filiereNom || '';
  const CLE_REDUITE = 'surveillance-reduite-' + JOUEUR;
  const mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)');
  const pointeurFin = window.matchMedia('(pointer: fine)');

  /** Temps restant sur les 24 h, en clair (« 7 h », « 25 min »), ou « beaucoup de temps ». */
  function tempsRestant() {
    const reste = FIN - Date.now();
    if (!Number.isFinite(reste) || reste <= 0 || reste > 24 * 3600 * 1000) return 'beaucoup de temps';
    const heures = Math.floor(reste / 3600000);
    return heures >= 1 ? `${heures} h` : `${Math.max(1, Math.round(reste / 60000))} min`;
  }

  /** Remplace {salut}, {X}, {heures}, {texte}, [Prénom], [filière] et [temps] dans un message. */
  function texteDe(modele, valeurs = {}) {
    const heure = new Date().getHours();
    const tout = { salut: heure >= 5 && heure < 18 ? 'Bonjour' : 'Bonsoir', ...valeurs };
    return String(modele || '')
      .replace(/\{(\w+)\}/g, (morceau, cle) => (cle in tout ? tout[cle] : morceau))
      .replace(/\[Prénom\]/g, PRENOM)
      .replace(/\[filière\]/g, FILIERE)
      .replace(/\[temps\]/g, tempsRestant);
  }

  /* ============================================================
     1. END : AVATAR ET BULLE
     ============================================================ */

  const racine = document.createElement('div');
  racine.className = 'mascotte' + (EPREUVE ? ' mascotte--discret' : '') + (PAGE_JEUX ? ' mascotte--jeux' : '');
  racine.dataset.coin = 'bas-droite';
  racine.hidden = true; // apparaît une fois l'écran de chargement parti
  racine.style.setProperty('--accent', conf.dataset.accent || '#3B82F6');
  racine.innerHTML = `
    <div class="mascotte__bulle" id="end-bulle" hidden>
      <p class="mascotte__nom"><b>END</b> · assistante de surveillance</p>
      <p class="mascotte__texte" aria-hidden="true"></p>
      <div class="mascotte__actions"></div>
    </div>
    <p class="mascotte__lecteur" role="status" aria-live="polite"></p>
    <div class="mascotte__corps">
      <button class="mascotte__avatar" type="button" aria-controls="end-bulle" aria-expanded="false"
        aria-label="END, assistante de surveillance : ouvrir ou fermer ses messages">
        <img src="" alt="" width="70" height="70" decoding="async">
      </button>
      <button class="mascotte__reduire" type="button" aria-label="Réduire la mascotte">–</button>
    </div>`;
  racine.querySelector('img').src = conf.dataset.avatar || '';
  document.body.appendChild(racine);

  const bulle = racine.querySelector('.mascotte__bulle');
  const texte = racine.querySelector('.mascotte__texte');
  const actions = racine.querySelector('.mascotte__actions');
  const lecteur = racine.querySelector('.mascotte__lecteur');
  const avatar = racine.querySelector('.mascotte__avatar');
  const boutonReduire = racine.querySelector('.mascotte__reduire');
  boutonReduire.setAttribute('aria-label', M.reduire || 'Réduire la mascotte');

  const file = [];          // messages en attente d'affichage
  let enCours = null;       // message affiché
  let dernierMessage = null;
  let minuteurFermeture = 0;
  let minuteurFrappe = 0;

  /**
   * Fait parler END.
   * niveau : 'info' | 'orange' | 'rouge'
   * persistant : reste jusqu'au clic sur « J'ai compris » (puis apresOk()).
   * boutons : [{ libelle, action }] affichés sous le texte.
   */
  function dire(message, { niveau = 'info', persistant = false, apresOk = null, cle = null, boutons = [], trembler: secouer = false, duree = DUREE_BULLE, aleatoire = false } = {}) {
    if (!message) return;
    if (cle && (enCours?.cle === cle || file.some((m) => m.cle === cle))) return;
    const element = { message, niveau, persistant, apresOk, cle, boutons, secouer, duree, aleatoire };
    if (niveau !== 'info') {
      // Avertissement ou alerte : passe devant tout, et coupe la bulle en cours.
      const premierOrdinaire = file.findIndex((m) => m.niveau === 'info');
      if (niveau === 'rouge' || premierOrdinaire === -1) file.splice(niveau === 'rouge' ? 0 : file.length, 0, element);
      else file.splice(premierOrdinaire, 0, element);
      // Les messages aléatoires en attente n'ont plus lieu d'être.
      for (let i = file.length - 1; i >= 0; i--) if (file[i].aleatoire) file.splice(i, 1);
      if (enCours && !enCours.persistant) {
        fermer(true);
        return;
      }
    } else {
      file.push(element);
    }
    if (!enCours) suivant();
  }

  function suivant() {
    if (racine.hidden) return;
    enCours = file.shift() || null;
    if (enCours) afficher(enCours, true);
  }

  function afficher(element, ecrire) {
    dernierMessage = element;
    window.clearTimeout(minuteurFermeture);
    window.clearInterval(minuteurFrappe);

    bulle.dataset.niveau = element.niveau;
    racine.dataset.niveau = element.niveau;
    racine.classList.add('is-parle');
    actions.replaceChildren();
    element.boutons.forEach(({ libelle, action }) => {
      const bouton = document.createElement('button');
      bouton.type = 'button';
      bouton.className = 'mascotte__bouton';
      bouton.textContent = libelle;
      bouton.addEventListener('click', (evenement) => {
        evenement.stopPropagation();
        action();
        fermer();
      });
      actions.appendChild(bouton);
    });
    if (element.persistant) {
      const ok = document.createElement('button');
      ok.type = 'button';
      ok.className = 'mascotte__bouton mascotte__bouton--ok';
      ok.textContent = M.compris || 'J’ai compris';
      ok.addEventListener('click', (evenement) => {
        evenement.stopPropagation();
        fermer();
      });
      actions.appendChild(ok);
    }
    actions.hidden = !actions.childElementCount;
    bulle.hidden = false;
    avatar.setAttribute('aria-expanded', 'true');
    lecteur.setAttribute('aria-live', element.niveau === 'rouge' ? 'assertive' : 'polite');
    lecteur.textContent = element.message; // lu d'un coup par les lecteurs d'écran
    if (element.secouer) trembler();
    placer();

    const fini = () => {
      // Une bulle ordinaire se ferme seule ; pendant un jeu, END ne prend jamais le focus.
      if (!element.persistant && !element.boutons.length) minuteurFermeture = window.setTimeout(fermer, element.duree || DUREE_BULLE);
      else if (!EPREUVE) actions.lastElementChild?.focus({ preventScroll: true });
    };

    if (!ecrire || mouvementReduit.matches) {
      texte.textContent = element.message;
      fini();
      return;
    }
    // Effet machine à écrire : le texte s'écrit lettre par lettre.
    let i = 0;
    texte.textContent = '';
    minuteurFrappe = window.setInterval(() => {
      i += 1;
      texte.textContent = element.message.slice(0, i);
      if (i >= element.message.length) {
        window.clearInterval(minuteurFrappe);
        fini();
      }
    }, 28);
  }

  let apresFermeture = null; // rappel du rythme de la page Jeux (alerte comprise → minuteur à zéro)
  function fermer(aussitot = false) {
    window.clearTimeout(minuteurFermeture);
    window.clearInterval(minuteurFrappe);
    bulle.hidden = true;
    avatar.setAttribute('aria-expanded', 'false');
    racine.classList.remove('is-parle');
    delete racine.dataset.niveau;
    const fini = enCours;
    enCours = null;
    if (fini?.persistant && fini.apresOk) fini.apresOk();
    if (apresFermeture) apresFermeture(fini);
    if (aussitot) suivant();
    else window.setTimeout(suivant, 250);
  }

  // Au clic sur l'avatar, la bulle s'ouvre ou se ferme (réduite : la mascotte revient).
  avatar.addEventListener('click', () => {
    if (racine.classList.contains('is-reduite')) {
      reduire(false);
      return;
    }
    if (enCours) {
      fermer();
      return;
    }
    if (dernierMessage && !dernierMessage.persistant) {
      enCours = { ...dernierMessage, boutons: [] };
      afficher(enCours, false);
    } else {
      dire(PAGE_JEUX ? messagePageJeux() : messageAleatoire(), { duree: PAGE_JEUX ? dureeMessage() : DUREE_BULLE });
    }
  });

  /* ---------- Bouton « – » : la mascotte devient une simple pastille ----------
     Réduite, elle ne dit plus de messages aléatoires ; les avertissements
     et les alertes de fraude s'affichent toujours. */
  function reduire(oui) {
    racine.classList.toggle('is-reduite', oui);
    boutonReduire.hidden = oui;
    avatar.setAttribute('aria-label', oui
      ? (M.agrandir || 'Afficher la mascotte')
      : 'END, assistante de surveillance : ouvrir ou fermer ses messages');
    try { window.sessionStorage.setItem(CLE_REDUITE, oui ? '1' : '0'); } catch (erreur) { /* sans mémoire */ }
    if (oui && enCours && enCours.niveau === 'info' && !enCours.persistant) fermer();
    placerBientot();
  }
  boutonReduire.addEventListener('click', (evenement) => {
    evenement.stopPropagation();
    reduire(true);
  });
  try {
    if (window.sessionStorage.getItem(CLE_REDUITE) === '1') reduire(true);
  } catch (erreur) { /* sans mémoire */ }

  function trembler() {
    if (mouvementReduit.matches) return;
    racine.classList.remove('is-tremble');
    void racine.offsetWidth; // relance l'animation
    racine.classList.add('is-tremble');
    window.setTimeout(() => racine.classList.remove('is-tremble'), 700);
  }

  /* ---------- Ne jamais cacher un bouton ni un jeu ----------
     END choisit un coin libre : rien de cliquable (bouton, lien, champ,
     zone de jeu) sous son avatar. Recalculé au défilement, au
     redimensionnement et quand la page change. */
  const COINS = ['bas-droite', 'bas-gauche', 'milieu-droite', 'milieu-gauche', 'haut-droite', 'haut-gauche'];
  const INTERACTIF = 'a[href], button, input, select, textarea, label, summary, video, iframe, canvas, '
    + '[role="button"], [role="link"], [role="option"], [role="radio"], [role="checkbox"], '
    + '[tabindex]:not([tabindex="-1"]), [contenteditable=""], [contenteditable="true"]';

  /** Un élément cliquable se trouve-t-il sous cette zone ? (toute la surface est balayée) */
  function occupe(rect) {
    const pasX = Math.max(12, rect.width / Math.ceil(rect.width / 24));
    const pasY = Math.max(12, rect.height / Math.ceil(rect.height / 24));
    for (let y = rect.top + 4; y <= rect.bottom - 4; y += pasY) {
      for (let x = rect.left + 4; x <= rect.right - 4; x += pasX) {
        if (x < 0 || y < 0 || x > window.innerWidth || y > window.innerHeight) continue;
        const dessous = document.elementsFromPoint(x, y)
          .some((el) => !racine.contains(el) && el.closest(INTERACTIF) && getComputedStyle(el).visibility !== 'hidden');
        if (dessous) return true;
      }
    }
    return false;
  }

  /**
   * Essaie un coin pour de vrai (sans transition) et mesure où tombent
   * l'avatar et la bulle : { avatar: gêne ?, bulle: gêne ? }.
   */
  function essayer(coin) {
    const avant = racine.dataset.coin;
    racine.classList.add('is-mesure');
    racine.dataset.coin = coin;
    const zoneAvatar = avatar.getBoundingClientRect();
    const zoneBulle = bulle.hidden ? null : bulle.getBoundingClientRect();
    racine.dataset.coin = avant;
    void racine.offsetWidth;
    racine.classList.remove('is-mesure');
    return {
      avatar: occupe(zoneAvatar),
      bulle: zoneBulle !== null && occupe(zoneBulle),
    };
  }
  const gene = (coin) => {
    const essai = essayer(coin);
    return essai.avatar || essai.bulle;
  };

  /**
   * Choisit le coin : d'abord un coin où ni l'avatar ni la bulle ouverte ne
   * couvrent un élément cliquable, sinon un coin où l'avatar seul est libre.
   * Renvoie true si la bulle ouverte ne couvre rien.
   */
  function choisirCoin() {
    const actuel = racine.dataset.coin;
    if (!gene(actuel)) {
      racine.classList.remove('is-gene');
      return true;
    }
    const libre = COINS.find((coin) => coin !== actuel && !gene(coin));
    const avatarLibre = libre || COINS.find((coin) => !essayer(coin).avatar);
    if (avatarLibre) racine.dataset.coin = avatarLibre;
    racine.classList.toggle('is-gene', !avatarLibre); // aucun coin libre : END se fait toute petite
    return Boolean(libre) || bulle.hidden;
  }

  let placementPrevu = 0;
  function placer() {
    if (racine.hidden) return;
    window.cancelAnimationFrame(placementPrevu);
    placementPrevu = window.requestAnimationFrame(() => {
      const bulleLibre = choisirCoin();
      // Un message aléatoire ne doit jamais recouvrir un bouton : s'il n'a pas
      // de place, il cède son tour (avertissements et alertes restent affichés).
      if (!bulleLibre && enCours?.aleatoire) fermer(true);
    });
  }

  let placementMinuteur = 0;
  const placerBientot = () => {
    window.clearTimeout(placementMinuteur);
    placementMinuteur = window.setTimeout(placer, 300);
  };
  window.addEventListener('resize', placerBientot);
  document.addEventListener('scroll', placerBientot, { capture: true, passive: true });
  new MutationObserver((changements) => {
    if (changements.some((c) => !racine.contains(c.target))) placerBientot();
  }).observe(document.body, { childList: true, subtree: true });

  /* ---------- Messages aléatoires : toutes les 5 à 10 minutes ---------- */
  let precedent = '';
  function messageAleatoire() {
    const choix = [...(M.encouragements || []), ...(M.avertissements || [])];
    const reste = FIN - Date.now();
    if (Number.isFinite(reste) && reste > 0 && reste <= 24 * 3600 * 1000) {
      if (reste < 3600 * 1000) {
        choix.push(M.temps?.derniereHeure);
      } else {
        const x = Math.floor(reste / 3600000);
        choix.push(texteDe(M.temps?.restant, { X: x, heures: x > 1 ? 'heures' : 'heure' }));
      }
    }
    // Jamais deux fois de suite le même message.
    const possibles = choix.filter((message) => message && message !== precedent);
    precedent = possibles[Math.floor(Math.random() * possibles.length)] || precedent;
    return precedent;
  }

  /* ---------- Page Jeux : un message toutes les 10 secondes ----------
     Liste mélangée puis parcourue dans l'ordre : tous les messages passent
     avant qu'un message ne revienne, jamais deux fois de suite le même. */
  let paquet = [];
  let dernierTire = '';
  function messagePageJeux() {
    if (!paquet.length) {
      paquet = [...(J.messages || [])];
      for (let i = paquet.length - 1; i > 0; i--) {
        const k = Math.floor(Math.random() * (i + 1));
        [paquet[i], paquet[k]] = [paquet[k], paquet[i]];
      }
      // Le premier du nouveau tour n'est pas le dernier de l'ancien.
      if (paquet.length > 1 && paquet[0] === dernierTire) paquet.push(paquet.shift());
    }
    dernierTire = paquet.shift() || '';
    return texteDe(dernierTire);
  }

  const dureeMessage = () => (Number(J.dureeMessageSecondes) || 6) * 1000;
  let minuteurJeux = 0;
  let tirages = 0;

  function tickJeux() {
    // Suspendus : onglet caché, mascotte réduite, ou bulle déjà ouverte
    // (présentation, avertissement, alerte rouge en attente de « J'ai compris »).
    if (document.hidden || racine.hidden || racine.classList.contains('is-reduite')) return;
    if (enCours || file.length) return;
    tirages += 1;
    // En niveau orange, un message sur trois devient un rappel de surveillance.
    const message = racine.dataset.etat === 'orange' && tirages % 3 === 0 && J.rappelOrange
      ? texteDe(J.rappelOrange)
      : messagePageJeux();
    dire(message, { duree: dureeMessage(), aleatoire: true });
  }

  function lancerRythme() {
    window.clearInterval(minuteurJeux);
    minuteurJeux = window.setInterval(tickJeux, (Number(J.intervalleSecondes) || 10) * 1000);
  }

  function arreterRythme() {
    window.clearInterval(minuteurJeux);
    minuteurJeux = 0;
  }

  if (PAGE_JEUX) {
    // Alerte ou message persistant compris : le minuteur de 10 s repart à zéro.
    apresFermeture = (fini) => {
      if (fini?.persistant && minuteurJeux) lancerRythme();
    };
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) arreterRythme();
      else if (racine.dataset.rythme === '1') lancerRythme();
    });
    window.addEventListener('pagehide', arreterRythme); // pas de doublon au retour sur la page
  }

  /** Entrée en scène sur la page Jeux, puis présentation (ou « Rebonjour »), puis le rythme. */
  function entrerPageJeux() {
    racine.classList.add('is-entree');
    window.setTimeout(() => racine.classList.remove('is-entree'), 1200);
    const cle = 'surveillance-jeux-presente-' + JOUEUR;
    let dejaVu = false;
    try {
      dejaVu = window.sessionStorage.getItem(cle) === '1';
      window.sessionStorage.setItem(cle, '1');
    } catch (erreur) { /* stockage indisponible : présentation complète */ }
    const message = texteDe(dejaVu ? J.rebonjour : J.presentation) + (APERCU && M.apercuAdmin ? ' ' + M.apercuAdmin : '');
    const duree = dejaVu ? dureeMessage() : (Number(J.dureePresentationSecondes) || 8) * 1000;
    // La bulle s'ouvre une fois la mascotte arrivée (0,6 s) et son anneau allumé.
    window.setTimeout(() => {
      if (!racine.classList.contains('is-reduite')) dire(message, { duree });
      // Les messages aléatoires commencent après la présentation.
      window.setTimeout(() => {
        racine.dataset.rythme = '1';
        if (!document.hidden) lancerRythme();
      }, racine.classList.contains('is-reduite') ? 0 : duree + 400);
    }, mouvementReduit.matches ? 0 : 900);
  }

  function programmerMessage() {
    if (PAGE_JEUX) return; // la page Jeux a son propre rythme
    const min = Number(M.frequence?.minMinutes) || 5;
    const max = Math.max(min, Number(M.frequence?.maxMinutes) || 10);
    window.setTimeout(() => {
      const permis = !EPREUVE || M.frequence?.pendantLesJeux === true;
      if (permis && !document.hidden && !enCours) dire(messageAleatoire());
      programmerMessage();
    }, (min + Math.random() * (max - min)) * 60 * 1000);
  }

  /* ---------- Présentation, une fois l'écran de chargement parti ---------- */
  function presenter() {
    if (conf.dataset.accueil !== '1') return;
    // Dashboard : une fois par session de navigateur. Jeu : au début de chaque jeu.
    if (!EPREUVE) {
      const cle = 'surveillance-accueil-' + JOUEUR;
      try {
        if (window.sessionStorage.getItem(cle) === '1') return;
        window.sessionStorage.setItem(cle, '1');
      } catch (erreur) { /* stockage indisponible : END se présente quand même */ }
    }
    const boutons = [];
    const pleinEcranPossible = EPREUVE && document.fullscreenEnabled && !document.fullscreenElement;
    if (pleinEcranPossible) {
      boutons.push({
        libelle: M.pleinEcran?.bouton || 'Passer en plein écran',
        action: () => document.documentElement.requestFullscreen?.().catch(() => {}),
      });
    }
    const message = texteDe(M.presentation)
      + (pleinEcranPossible && M.pleinEcran?.proposition ? ' ' + M.pleinEcran.proposition : '')
      + (APERCU && M.apercuAdmin ? ' ' + M.apercuAdmin : '');
    dire(message, { boutons });
  }

  function apparaitre() {
    racine.hidden = false;
    placer();
    if (PAGE_JEUX) entrerPageJeux();
    else window.setTimeout(presenter, 400);
    suivant();
  }

  // END n'apparaît jamais par-dessus l'écran de chargement du phénix.
  const chargement = document.getElementById('chargement');
  if (!chargement || chargement.classList.contains('is-fini')) {
    apparaitre();
  } else {
    let fait = false;
    const une = () => {
      if (fait) return;
      fait = true;
      window.setTimeout(apparaitre, 300);
    };
    new MutationObserver(() => chargement.classList.contains('is-fini') && une())
      .observe(chargement, { attributes: true, attributeFilter: ['class'] });
    window.setTimeout(une, 9000); // au pire, après le délai maximal du chargement
  }
  programmerMessage();

  // Aperçu administrateur : END parle, mais rien n'est surveillé ni envoyé.
  if (APERCU) return;

  /* ============================================================
     2. ENVOI AU SERVEUR (file d'attente)
     ============================================================ */

  function lireFile() {
    try {
      const contenu = JSON.parse(window.localStorage.getItem(CLE_FILE) || '[]');
      return Array.isArray(contenu) ? contenu : [];
    } catch (erreur) {
      return [];
    }
  }

  let attente = lireFile();
  function ecrireFile() {
    attente = attente.slice(-50); // jamais plus de 50 événements en attente
    try { window.localStorage.setItem(CLE_FILE, JSON.stringify(attente)); } catch (erreur) { /* mémoire seule */ }
  }

  function signaler(type, duree = null, details = {}) {
    attente.push({ type, timestamp: Date.now(), duree, details: JEU ? { jeu: JEU, ...details } : details });
    ecrireFile();
    envoyer();
  }

  const accuse = { alerte: false, messages: [] };
  let empreinteEnvoyee = false;
  let envoiEnCours = false;
  let arret = false;

  function empreinte() {
    let fuseau = '';
    try { fuseau = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (erreur) { /* inconnu */ }
    return {
      langue: navigator.language || '',
      ecran: [window.screen.width, window.screen.height].sort((a, b) => a - b).join('x'),
      fuseau,
    };
  }

  function corps(lot) {
    const donnees = { jeton: JETON, evenements: lot };
    if (!empreinteEnvoyee) donnees.empreinte = empreinte();
    if (accuse.alerte || accuse.messages.length) donnees.accuse = { ...accuse };
    return donnees;
  }

  async function envoyer() {
    if (envoiEnCours || arret) return;
    envoiEnCours = true;
    const lot = attente.slice(0, 20);
    const donnees = corps(lot);
    try {
      const reponse = await fetch(API, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(donnees),
      });
      if (reponse.status === 401 || reponse.status === 403) {
        arret = true; // session fermée ou page expirée : plus rien à envoyer d'ici
        return;
      }
      if (!reponse.ok) return; // réessai au prochain battement
      const resultat = await reponse.json();
      attente = attente.slice(lot.length); // reçus : retirés de la file
      ecrireFile();
      empreinteEnvoyee = true;
      if (donnees.accuse) {
        accuse.alerte = false;
        accuse.messages = accuse.messages.filter((id) => !donnees.accuse.messages.includes(id));
      }
      traiter(resultat);
    } catch (erreur) {
      // Hors ligne : la file attend le retour du réseau.
    } finally {
      envoiEnCours = false;
      if (attente.length && !arret) window.setTimeout(envoyer, 1500);
    }
  }

  /** Texte de END pour un incident, selon son type. */
  function messageIncident(type) {
    const cle = type === 'absence_courte' || type === 'absence_longue' ? 'absence' : type;
    return M.incidents?.[cle] || M.incidents?.autre || 'Incident noté.';
  }

  let pauseAnnoncee = false;
  function traiter(resultat) {
    if (!resultat || !resultat.ok) return;
    racine.dataset.etat = resultat.niveau || 'vert';
    const notes = resultat.notes || [];
    const alerte = notes.find((note) => note.genre === 'alerte');
    let dernierAvertissementDit = false;

    notes.forEach((note) => {
      if (note.genre === 'avertissement') {
        const n = Number(note.n) || 1;
        const base = messageIncident(note.type);
        if (n >= 3) {
          // 3e incident et plus : dernier avertissement, dossier transmis à Jonathan.
          dernierAvertissementDit = true;
          dire(`${base} ${M.dernierAvertissement || ''}`.trim(), {
            niveau: 'rouge', persistant: true, trembler: true, cle: 'incident-' + note.id,
            apresOk: () => {
              if (alerte) {
                accuse.alerte = true;
                envoyer();
              }
            },
          });
        } else {
          // 1er incident : bulle orange. 2e : bulle rouge, et l'avatar tremble.
          dire(base, { niveau: n === 1 ? 'orange' : 'rouge', trembler: n >= 2, cle: 'incident-' + note.id });
        }
      } else if (note.genre === 'alerte' && !dernierAvertissementDit) {
        dire(M.dernierAvertissement || 'Dernier avertissement.', {
          niveau: 'rouge', persistant: true, trembler: true, cle: 'alerte-' + note.id,
          apresOk: () => { accuse.alerte = true; envoyer(); },
        });
      } else if (note.genre === 'message') {
        dire(texteDe(M.messageOrganisation || '{texte}', { texte: note.texte }), {
          niveau: 'info', persistant: true, cle: 'message-' + note.id,
          apresOk: () => { accuse.messages.push(note.id); envoyer(); },
        });
      }
    });

    if (resultat.pause && !pauseAnnoncee) {
      pauseAnnoncee = true;
      dire(M.pause || 'Ta session est en pause.', { niveau: 'orange', persistant: true, cle: 'pause' });
    } else if (!resultat.pause) {
      pauseAnnoncee = false;
    }
  }

  // Signe de vie régulier (et relève des messages de l'organisation).
  envoyer();
  window.setInterval(envoyer, BATTEMENT);
  window.addEventListener('online', envoyer);

  /** Dernière chance avant de quitter la page : la file part par sendBeacon. */
  function envoyerAvantDepart() {
    if (!attente.length || !navigator.sendBeacon) return;
    const ok = navigator.sendBeacon(API, new Blob([JSON.stringify(corps(attente.slice(0, 20)))], { type: 'application/json' }));
    if (ok) {
      attente = attente.slice(20);
      ecrireFile();
    }
  }

  /* ============================================================
     3. LE SITE OUVERT DANS UN AUTRE ONGLET
     ============================================================ */

  const moi = Math.random().toString(36).slice(2) + Date.now().toString(36);
  const signales = new Set();
  const contexte = EPREUVE ? 'epreuve' : 'tableau';
  let poster = () => {};

  function recu(message) {
    if (!message || message.id === moi) return;
    if (message.quoi === 'bonjour') poster({ quoi: 'present' });
    // C'est l'onglet du jeu qui signale (un seul des deux si les deux sont des jeux).
    if (EPREUVE && !signales.has(message.id) && (message.contexte !== 'epreuve' || moi > message.id)) {
      signales.add(message.id);
      signaler('deuxieme_onglet', null, { autre: message.contexte === 'epreuve' ? 'jeu' : 'espace joueur' });
    }
  }

  if ('BroadcastChannel' in window) {
    const canal = new BroadcastChannel('surveillance-' + JOUEUR);
    canal.onmessage = (evenement) => recu(evenement.data);
    poster = (message) => canal.postMessage({ ...message, id: moi, contexte });
  } else {
    const cle = 'surveillance-onglet-' + JOUEUR;
    window.addEventListener('storage', (evenement) => {
      if (evenement.key !== cle || !evenement.newValue) return;
      try { recu(JSON.parse(evenement.newValue)); } catch (erreur) { /* ignoré */ }
    });
    poster = (message) => {
      try { window.localStorage.setItem(cle, JSON.stringify({ ...message, id: moi, contexte, n: Math.random() })); } catch (erreur) { /* ignoré */ }
    };
  }
  poster({ quoi: 'bonjour' });

  /* ============================================================
     4. PENDANT UN JEU
     ============================================================ */

  if (!EPREUVE) {
    window.addEventListener('pagehide', envoyerAvantDepart);
    return;
  }

  // Un signalement par rafale et par type.
  const derniers = {};
  function signalerUneFois(type, details = {}, delai = 5000) {
    if (Date.now() - (derniers[type] || 0) < delai) return;
    derniers[type] = Date.now();
    signaler(type, null, details);
  }

  // --- Onglet ou fenêtre quitté : une absence = du départ au retour ---
  let depart = null;
  let via = '';
  const partir = (raison) => {
    if (depart === null) {
      depart = Date.now();
      via = raison;
    }
  };
  const revenir = () => {
    if (depart === null || document.hidden || !document.hasFocus()) return;
    const duree = Date.now() - depart;
    depart = null;
    if (duree >= 1000) signaler('absence', duree, { via });
  };
  document.addEventListener('visibilitychange', () => (document.hidden ? partir('onglet') : revenir()));
  window.addEventListener('blur', () => {
    window.setTimeout(() => {
      // Clic dans un cadre intégré à la page : pas une sortie.
      if (document.activeElement && document.activeElement.tagName === 'IFRAME') return;
      if (!document.hasFocus()) partir(document.hidden ? 'onglet' : 'fenetre');
    }, 0);
  });
  window.addEventListener('focus', revenir);

  // --- Sortie du plein écran (seulement si le jeu y était) ---
  let pleinEcran = Boolean(document.fullscreenElement);
  document.addEventListener('fullscreenchange', () => {
    const maintenant = Boolean(document.fullscreenElement);
    if (pleinEcran && !maintenant) signaler('plein_ecran_quitte');
    pleinEcran = maintenant;
    placerBientot();
  });

  // --- Copier / couper sur la page, coller dans un champ ---
  ['copy', 'cut', 'paste'].forEach((type) => {
    document.addEventListener(type, (evenement) => {
      const cible = evenement.target instanceof Element ? evenement.target : null;
      const champ = cible?.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"]');
      if (type === 'paste' && !champ) return;
      signalerUneFois('copier_coller', {
        action: { copy: 'copier', cut: 'couper', paste: 'coller' }[type],
        zone: champ ? 'réponse' : 'page',
      });
    }, true);
  });

  // --- Clic droit : désactivé pendant l'épreuve ---
  document.addEventListener('contextmenu', (evenement) => {
    if (racine.contains(evenement.target)) return;
    evenement.preventDefault();
    signalerUneFois('clic_droit');
  }, true);

  // --- Raccourcis des outils de développement : F12, Ctrl+Maj+I/J/C, Ctrl+U ---
  document.addEventListener('keydown', (evenement) => {
    const touche = (evenement.key || '').toLowerCase();
    const ctrl = evenement.ctrlKey || evenement.metaKey;
    const inspection = evenement.key === 'F12'
      || (ctrl && (evenement.shiftKey || evenement.altKey) && ['i', 'j', 'c'].includes(touche))
      || (ctrl && !evenement.shiftKey && !evenement.altKey && touche === 'u');
    if (!inspection) return;
    evenement.preventDefault();
    signalerUneFois('outils_dev', {
      touche: evenement.key === 'F12' ? 'F12' : (evenement.shiftKey ? 'Ctrl+Maj+' : 'Ctrl+') + touche.toUpperCase(),
    });
  }, true);

  // --- Fenêtre fortement réduite (écran partagé), à la souris seulement ---
  let largeurRef = window.innerWidth;
  let minuteurTaille = 0;
  window.addEventListener('resize', () => {
    window.clearTimeout(minuteurTaille);
    minuteurTaille = window.setTimeout(() => {
      const apres = window.innerWidth;
      const ecran = window.screen.availWidth || apres;
      if (pointeurFin.matches && apres < largeurRef * 0.75 && apres < ecran * 0.7) {
        signalerUneFois('redimensionnement', { avant: largeurRef, apres, ecran }, 30000);
      }
      largeurRef = apres;
    }, 400);
  });

  // --- Inactivité : rappel après 15 min (jamais signalé) ; rafale après une longue pause ---
  let derniereAction = Date.now();
  let rappelFait = false;
  let rafale = null;
  const agir = (evenement) => {
    const maintenant = Date.now();
    const inactif = maintenant - derniereAction;
    derniereAction = maintenant;
    rappelFait = false;
    if (evenement.type === 'pointermove') return;
    if (inactif >= 90000) rafale = { debut: maintenant, n: 0, inactif };
    if (!rafale) return;
    if (maintenant - rafale.debut > 10000) {
      rafale = null;
      return;
    }
    // Une « réponse » : clic sur un bouton ou une option, ou touche Entrée / Espace.
    const cible = evenement.target instanceof Element ? evenement.target : null;
    const reponse = evenement.type === 'keydown'
      ? evenement.key === 'Enter' || evenement.key === ' '
      : Boolean(cible?.closest('button, [role="button"], input[type="radio"], input[type="checkbox"], label'));
    if (reponse) rafale.n++;
    if (rafale.n >= 5) {
      signaler('rafale_apres_inactivite', maintenant - rafale.debut, {
        inactif_s: Math.round(rafale.inactif / 1000),
        actions: rafale.n,
      });
      rafale = null;
    }
  };
  document.addEventListener('pointerdown', agir, true);
  document.addEventListener('keydown', agir, true);
  document.addEventListener('pointermove', agir, { capture: true, passive: true });
  const INACTIVITE = (Number(M.inactiviteMinutes) || 15) * 60 * 1000;
  window.setInterval(() => {
    if (!rappelFait && !document.hidden && Date.now() - derniereAction >= INACTIVITE) {
      rappelFait = true;
      dire(M.inactivite || 'Tu es toujours là ?');
    }
  }, 30000);

  // Page quittée pendant une absence : l'absence est comptée jusque-là.
  window.addEventListener('pagehide', () => {
    if (depart !== null) {
      attente.push({
        type: 'absence', timestamp: Date.now(), duree: Date.now() - depart,
        details: { via, fermeture: true, ...(JEU ? { jeu: JEU } : {}) },
      });
      depart = null;
      ecrireFile();
    }
    envoyerAvantDepart();
  });
})();
