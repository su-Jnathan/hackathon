/**
 * admin.js — supervision en direct (page admin.php).
 *
 * Interroge api/admin.php toutes les 5 secondes et remplace le bandeau des
 * connectés, le corps du tableau et les chiffres clés. Les lignes sont
 * rendues par le serveur (includes/admin.php) : un seul gabarit.
 *
 * Filtres (Tous / En ligne / Ont joué / Suspendus) et recherche s'appliquent
 * sans requête supplémentaire. Pause quand l'onglet est en arrière-plan.
 */

(() => {
  const barre = document.querySelector('.adm-barre');
  if (!barre) return;

  const corps = document.getElementById('adm-corps');
  const live = document.getElementById('adm-live');
  const liveNb = document.getElementById('adm-live-nb');
  const direct = document.getElementById('adm-direct');
  const recherche = document.getElementById('adm-recherche');
  const boutons = [...barre.querySelectorAll('.adm-filtre')];

  const chiffres = {
    joueurs: document.getElementById('adm-joueurs'),
    en_ligne: document.getElementById('adm-enligne'),
    parties: document.getElementById('adm-parties'),
    bannis: document.getElementById('adm-bannis'),
    admins: document.getElementById('adm-admins'),
    demandes: document.getElementById('menu-demandes'), // badge du menu
  };

  const INTERVALLE = Number(barre.dataset.intervalle) || 5000;
  const URL_API = 'api/admin.php';

  let vue = barre.dataset.filtre || 'tous';
  let dernier = null;
  let minuteur = null;
  let delaiActuel = 0;
  let echecs = 0;

  /* ---------- Affichage ---------- */

  function filtrerRecherche() {
    if (!corps) return;
    const terme = (recherche?.value || '').trim().toLowerCase();
    let visibles = 0;

    corps.querySelectorAll('tr[data-recherche]').forEach((ligne) => {
      const ok = terme === '' || ligne.dataset.recherche.includes(terme);
      ligne.hidden = !ok;
      if (ok) visibles++;
    });

    let vide = corps.querySelector('.adm-vide--recherche');
    if (terme !== '' && visibles === 0 && corps.querySelector('tr[data-recherche]')) {
      if (!vide) {
        vide = document.createElement('tr');
        vide.className = 'adm-vide adm-vide--recherche';
        const td = document.createElement('td');
        td.colSpan = corps.closest('table').tHead.rows[0].cells.length;
        vide.appendChild(td);
        corps.appendChild(vide);
      }
      vide.firstChild.textContent = `Aucun joueur ne correspond à « ${recherche.value.trim()} ».`;
    } else if (vide) {
      vide.remove();
    }
  }

  function poserLignes() {
    if (!dernier || !corps) return;
    const html = dernier.html[vue];
    if (html === undefined) return;
    // Ne pas remplacer le tableau pendant qu'on clique sur « Suspendre ».
    if (corps.contains(document.activeElement) && document.activeElement.tagName === 'BUTTON') return;
    if (corps.dataset.rendu !== html) {
      corps.innerHTML = html;
      corps.dataset.rendu = html;
    }
    filtrerRecherche();
  }

  function majChiffres() {
    if (!dernier) return;
    Object.entries(chiffres).forEach(([cle, el]) => {
      if (el && dernier.stats[cle] !== undefined) el.textContent = String(dernier.stats[cle]);
    });
    if (chiffres.demandes) chiffres.demandes.hidden = dernier.stats.demandes === 0;
    if (liveNb) {
      const avant = liveNb.textContent;
      liveNb.textContent = String(dernier.stats.en_ligne);
      if (avant !== liveNb.textContent) window.Ux.annoncer(`${dernier.stats.en_ligne} joueur(s) connecté(s)`);
    }
    if (live && live.innerHTML !== dernier.html.enligne) live.innerHTML = dernier.html.enligne;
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

  // Confirmation avant suspension ou réintégration (lignes remplacées en direct).
  corps?.addEventListener('submit', (evenement) => {
    const question = evenement.target.dataset.confirme;
    if (question && !window.confirm(question)) evenement.preventDefault();
  });

  /* ---------- Filtres et recherche ---------- */

  function changerVue(nouvelle) {
    if (nouvelle === vue) return;
    vue = nouvelle;
    boutons.forEach((b) => {
      const actif = b.dataset.vue === vue;
      b.classList.toggle('is-on', actif);
      if (actif) b.setAttribute('aria-current', 'true');
      else b.removeAttribute('aria-current');
    });
    majAdresse();
    rafraichir();
  }

  // Filtre et recherche restent dans l'adresse : rechargement et partage possibles.
  function majAdresse() {
    const params = new URLSearchParams({ vue });
    const terme = (recherche?.value || '').trim();
    if (terme) params.set('q', terme);
    window.history.replaceState(null, '', `?${params}`);
    const champVue = barre.querySelector('input[name=vue]');
    if (champVue) champVue.value = vue;
  }

  boutons.forEach((b) => b.addEventListener('click', (evenement) => {
    evenement.preventDefault();
    changerVue(b.dataset.vue);
  }));
  recherche?.addEventListener('input', () => {
    filtrerRecherche();
    majAdresse();
  });
  recherche?.form?.addEventListener('submit', (evenement) => evenement.preventDefault());

  /* ---------- Rafraîchissement ---------- */

  async function rafraichir() {
    const demandee = vue;
    const reponse = await window.Ux.json(`${URL_API}?vue=${demandee}&filiere=${encodeURIComponent(barre.dataset.filiere || '')}`);

    if (reponse.statut === 401 || reponse.statut === 403) {
      window.location.href = 'connexion.php?suite=' + encodeURIComponent(location.pathname);
      return;
    }
    if (demandee !== vue) return; // filtre changé entre-temps

    if (reponse.ok && reponse.donnees.ok) {
      dernier = reponse.donnees;
      echecs = 0;
      poserLignes();
      majChiffres();
      etatDirect(true, `Mis à jour à ${dernier.horodatage}`);
    } else {
      echecs++;
      etatDirect(false, echecs > 2 ? 'Mise à jour interrompue' : 'Reconnexion…', echecs > 2);
    }

    if (!document.hidden) demarrer();
  }

  function demarrer() {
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

  // La page peut arriver déjà filtrée par PHP : on recharge la liste complète.
  rafraichir();
  demarrer();
})();
