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
  const heure = document.getElementById('tdb-heure');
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

  let vue = panneau.dataset.filtre === 'en_ligne' ? 'en_ligne' : 'tous';
  let dernier = null;      // dernière réponse du serveur
  let minuteur = null;
  let delaiActuel = 0;
  let echecs = 0;

  /* ---------- Affichage ---------- */

  function poserLignes() {
    if (!dernier || !dernier.html || !corps) return;
    const html = dernier.html[vue] || dernier.html.tous || '';
    // On ne touche au DOM que si quelque chose a réellement changé :
    // pas de clignotement ni de perte de sélection.
    if (corps.innerHTML !== html) corps.innerHTML = html;
  }

  function majChiffres() {
    if (!dernier) return;

    const moi = (dernier.joueurs || []).find((j) => j.moi);
    const nbJeux = (dernier.jeux || []).length;

    if (chiffres.rang) {
      chiffres.rang.textContent = moi ? String(moi.rang).padStart(2, '0') : '—';
    }
    if (chiffres.total) chiffres.total.textContent = moi ? String(moi.total) : '0';
    if (chiffres.mesJeux) chiffres.mesJeux.textContent = `${moi ? moi.jeux_joues : 0}/${nbJeux}`;
    if (chiffres.enLigne) chiffres.enLigne.textContent = String(dernier.stats.en_ligne);
    if (chiffres.joueurs) chiffres.joueurs.textContent = String(dernier.stats.joueurs);
    if (heure) heure.textContent = dernier.horodatage;
  }

  function etatDirect(enService, message) {
    if (!direct) return;
    direct.classList.toggle('is-hs', !enService);
    const texte = direct.querySelector('span:last-child');
    if (texte && message) texte.textContent = message;
  }

  /* ---------- Filtres ---------- */

  function changerVue(nouvelle) {
    if (nouvelle === vue) return;
    vue = nouvelle;
    boutons.forEach((b) => {
      const actif = b.dataset.vue === vue;
      b.classList.toggle('is-on', actif);
      b.setAttribute('aria-pressed', String(actif));
    });
    poserLignes();
  }

  boutons.forEach((bouton) => {
    bouton.addEventListener('click', () => changerVue(bouton.dataset.vue));
  });

  /* ---------- Rafraîchissement ---------- */

  async function rafraichir() {
    try {
      const reponse = await fetch(URL_API, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
      });
      const donnees = await reponse.json();

      if (!reponse.ok || !donnees.ok) {
        throw new Error(donnees.message || 'Service indisponible');
      }

      dernier = donnees;
      echecs = 0;
      poserLignes();
      majChiffres();
      etatDirect(true, `Mis à jour à ${donnees.horodatage}`);
    } catch (erreur) {
      echecs++;
      etatDirect(false, echecs > 2 ? 'Mise à jour interrompue' : 'Reconnexion…');
    }

    demarrer(); // ajuste le rythme si l'état a changé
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
