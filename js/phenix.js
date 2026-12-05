/**
 * phenix.js — le phénix du podium s'embrase quand un joueur prend une place.
 *
 * Le serveur pose déjà le bon phénix (or, argent, bronze) devant chaque nom
 * du top 3. Ce script retient le rang de chaque joueur, puis déclenche les
 * flammes quand l'un d'eux ENTRE sur le podium ou y MONTE :
 *   - en direct, à chaque rafraîchissement du tableau (js/tableau.js) ;
 *   - au chargement, si le podium a changé depuis la dernière visite.
 *
 * Le dernier état connu est gardé dans le navigateur (localStorage). Lors de la
 * toute première visite, rien ne s'enflamme : il n'y a encore rien à comparer.
 */

(() => {
  const tableaux = [...document.querySelectorAll('tbody[data-podium]')];
  if (tableaux.length === 0) return;

  const CLE = 'uiya-podium-v1';
  const DUREE = 3200; // durée de l'embrasement, en ms (voir css/phenix.css)

  let memoire = {};
  let connu = false;

  try {
    const brut = window.localStorage.getItem(CLE);
    if (brut) {
      memoire = JSON.parse(brut) || {};
      connu = true;
    }
  } catch (e) {
    memoire = {};
  }

  function sauver() {
    try {
      window.localStorage.setItem(CLE, JSON.stringify(memoire));
    } catch (e) {
      /* navigation privée ou stockage bloqué : l'animation marche quand même en direct */
    }
  }

  function embraser(ligne) {
    const phenix = ligne.querySelector('.phenix');
    if (!phenix) return;

    // Relancer proprement si l'animation était déjà en cours.
    phenix.classList.remove('is-flamme');
    ligne.classList.remove('is-sacre');
    void phenix.offsetWidth;
    phenix.classList.add('is-flamme');
    ligne.classList.add('is-sacre');

    window.setTimeout(() => {
      phenix.classList.remove('is-flamme');
      ligne.classList.remove('is-sacre');
    }, DUREE);
  }

  function verifier(corps) {
    // Seules les lignes affichées comptent : avec le filtre « En ligne », un
    // joueur absent de la liste garde simplement son rang mémorisé.
    corps.querySelectorAll('tr[data-id][data-rang]').forEach((ligne) => {
      const id = ligne.dataset.id;
      const rang = Number(ligne.dataset.rang);
      const avant = memoire[id];

      const surPodium = rang >= 1 && rang <= 3 && ligne.querySelector('.phenix');
      const nouvellePlace = avant === undefined || avant > rang;

      if (connu && surPodium && nouvellePlace) {
        embraser(ligne);
      }

      memoire[id] = rang;
    });

    connu = true;
    sauver();
  }

  tableaux.forEach((corps) => {
    verifier(corps);

    // js/tableau.js remplace le contenu du <tbody> à chaque mise à jour.
    new MutationObserver(() => verifier(corps)).observe(corps, { childList: true });
  });
})();
