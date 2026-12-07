/**
 * tableau.js — mise à jour en direct du tableau de bord.
 *
 * Interroge api/classement.php à intervalle régulier et remplace le corps du
 * tableau. Les lignes sont rendues par le serveur (un seul gabarit, dans
 * includes/classement.php) : ce script ne fait que les poser et tenir à jour
 * les chiffres clés.
 *
 * Le rafraîchissement se met en pause quand l'onglet passe en arrière-plan,
 * et reprend dès qu'il redevient visible.
 */

(() => {
  const panneau = document.querySelector('.tdb');
  if (!panneau) return;

  const corps = document.getElementById('tdb-corps');
  const direct = document.getElementById('tdb-direct');
  const boutons = [...panneau.querySelectorAll('.tdb-filtre')];

  const chiffres = {
    rang: document.getElementById('tdb-rang'),
    total: document.getElementById('tdb-total'),
    mesJeux: document.getElementById('tdb-mes-jeux'),
    enLigne: document.getElementById('tdb-enligne'),
    joueurs: document.getElementById('tdb-joueurs'),
  };

  const INTERVALLE = Number(panneau.dataset.intervalle) || 5000;
  const URL_API = 'api/classement.php';
  const tout = panneau.dataset.tout === '1';

  let vue = panneau.dataset.filtre === 'en_ligne' ? 'en_ligne' : 'tous';
  let dernier = null;      // dernière réponse du serveur
  let etag = null;         // version déjà affichée
  let vueEtag = '';
  let monRang = null;
  let minuteur = null;
  let delaiActuel = 0;
  let echecs = 0;

  /* ---------- Affichage ---------- */

  function poserLignes() {
    if (!dernier || !dernier.html || !corps) return;
    const html = dernier.html[vue];
    if (html === undefined) return;
    // On ne touche au DOM que si quelque chose a réellement changé :
    // pas de clignotement ni de perte de sélection.
    if (corps.dataset.rendu !== html) {
      corps.innerHTML = html; // rendu et échappé par le serveur
      corps.dataset.rendu = html;
    }
  }

  function majChiffres() {
    if (!dernier) return;

    const moi = (dernier.joueurs || []).find((j) => j.moi);
    const nbJeux = (dernier.jeux || []).length;

    if (moi && monRang !== null && moi.rang !== monRang) window.Ux.annoncer(`Votre rang : ${moi.rang}`);
    if (moi) monRang = moi.rang;

    if (chiffres.rang) {
      chiffres.rang.textContent = moi ? String(moi.rang).padStart(2, '0') : '—';
    }
    if (chiffres.total) chiffres.total.textContent = moi ? String(moi.total) : '0';
    if (chiffres.mesJeux) chiffres.mesJeux.textContent = `${moi ? moi.jeux_joues : 0}/${nbJeux}`;
    if (chiffres.enLigne) chiffres.enLigne.textContent = String(dernier.stats.en_ligne);
    if (chiffres.joueurs) chiffres.joueurs.textContent = String(dernier.stats.joueurs);
  }

  function etatDirect(enService, message, reessayer = false) {
    if (!direct) return;
    direct.classList.toggle('is-hs', !enService);
    const texte = direct.querySelector('span:last-of-type');
    if (texte && message) texte.textContent = message;
    direct.querySelector('.ux-action')?.remove();
    if (reessayer) {
      const bouton = document.createElement('button');
      bouton.type = 'button';
      bouton.className = 'ux-action';
      bouton.textContent = 'Réessayer';
      bouton.addEventListener('click', rafraichir);
      direct.appendChild(bouton);
    }
  }

  /* ---------- Filtres ---------- */

  function changerVue(nouvelle) {
    if (nouvelle === vue) return;
    vue = nouvelle;
    boutons.forEach((b) => {
      const actif = b.dataset.vue === vue;
      b.classList.toggle('is-on', actif);
      if (actif) b.setAttribute('aria-current', 'true');
      else b.removeAttribute('aria-current');
    });
    window.history.replaceState(null, '', `?vue=${vue}${tout ? '&tout=1' : ''}`);
    rafraichir();
  }

  boutons.forEach((bouton) => {
    bouton.addEventListener('click', (evenement) => {
      evenement.preventDefault();
      changerVue(bouton.dataset.vue);
    });
  });

  /* ---------- Rafraîchissement ---------- */

  async function rafraichir() {
    const demandee = vue;
    const reponse = await window.Ux.json(`${URL_API}?vue=${demandee}${tout ? '&tout=1' : ''}`, {
      headers: etag && vueEtag === demandee ? { 'If-None-Match': etag } : {},
    });
    if (demandee !== vue) return; // filtre changé entre-temps

    if (reponse.statut === 304) {
      echecs = 0;
      etatDirect(true, `Mis à jour à ${new Date().toISOString().slice(11, 19)}`);
    } else if (reponse.ok && reponse.donnees.ok) {
      dernier = reponse.donnees;
      etag = reponse.etag;
      vueEtag = demandee;
      echecs = 0;
      poserLignes();
      majChiffres();
      etatDirect(true, `Mis à jour à ${dernier.horodatage}`);
    } else {
      echecs++;
      etatDirect(false, echecs > 2 ? 'Mise à jour interrompue' : 'Reconnexion…', echecs > 2);
    }

    // Données reçues (ou échec) : les squelettes laissent place au tableau (js/squelette.js).
    document.dispatchEvent(new Event('classement:charge'));

    if (!document.hidden) demarrer(); // ajuste le rythme si l'état a changé
  }

  function demarrer() {
    // Le délai s'allonge après plusieurs échecs, pour ne pas marteler
    // un serveur qui ne répond plus ; il revient à la normale au retour.
    const delai = echecs > 2 ? Math.min(INTERVALLE * 6, 60000) : INTERVALLE;
    if (minuteur !== null && delai === delaiActuel) return;

    arreter();
    delaiActuel = delai;
    minuteur = window.setInterval(rafraichir, delai);
  }

  function arreter() {
    if (minuteur !== null) {
      window.clearInterval(minuteur);
      minuteur = null;
    }
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      arreter();
    } else {
      rafraichir();
      demarrer();
    }
  });

  rafraichir();
  demarrer();
})();
