/**
 * dashboard.js — interactions du tableau de bord « DevSquad Hackathon Agro ».
 *
 *   1. Carrousel de la bannière : défilement automatique toutes les 5 s,
 *      clic sur les indicateurs, flèches du clavier.
 *   2. Recherche : filtre les cartes de la section « Nos jeux ».
 *
 * Aucune dépendance : JavaScript natif.
 */

/* ============================================================
   1. Carrousel de la bannière
   ============================================================ */
(() => {
  const heros = document.getElementById('heros');
  const puces = [...document.querySelectorAll('#puces .puce')];
  const diapos = [...document.querySelectorAll('.heros__diapo')];

  if (!heros || diapos.length === 0) return;

  const DELAI = Number(heros.dataset.intervalle) || 5000; // entre deux jeux
  let enPause = false; // demandé par le bouton pause
  const mouvementReduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let index = 0;
  let minuteur = null;

  function afficher(nouvel) {
    index = (nouvel + diapos.length) % diapos.length;

    diapos.forEach((diapo, i) => diapo.classList.toggle('is-actif', i === index));
    puces.forEach((puce, i) => {
      const actif = i === index;
      puce.classList.toggle('is-actif', actif);
      puce.setAttribute('aria-selected', String(actif));
      puce.tabIndex = actif ? 0 : -1;
    });
  }

  function demarrer() {
    arreter();
    // On ne fait rien défiler tout seul si la personne a demandé
    // à limiter les animations.
    if (!mouvementReduit && !enPause) {
      minuteur = window.setInterval(() => afficher(index + 1), DELAI);
    }
  }

  function arreter() {
    if (minuteur !== null) {
      window.clearInterval(minuteur);
      minuteur = null;
    }
  }

  puces.forEach((puce, i) => {
    puce.addEventListener('click', () => {
      afficher(i);
      demarrer(); // on repart pour 5 s après un choix manuel
    });
  });

  // Flèches gauche/droite quand les indicateurs ont le focus
  const groupePuces = document.getElementById('puces');
  if (groupePuces) {
    groupePuces.addEventListener('keydown', (evenement) => {
      if (evenement.key !== 'ArrowLeft' && evenement.key !== 'ArrowRight') return;
      evenement.preventDefault();
      afficher(index + (evenement.key === 'ArrowRight' ? 1 : -1));
      demarrer();
      puces[index].focus();
    });
  }

  // Pause pendant la lecture (survol ou navigation au clavier)
  heros.addEventListener('mouseenter', arreter);
  heros.addEventListener('mouseleave', demarrer);
  heros.addEventListener('focusin', arreter);
  heros.addEventListener('focusout', demarrer);

  // Pause quand l'onglet passe en arrière-plan
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      arreter();
    } else {
      demarrer();
    }
  });

  if (!mouvementReduit && diapos.length > 1) {
    const pause = document.createElement('button');
    pause.type = 'button';
    pause.className = 'ux-pause';
    const majPause = () => {
      pause.textContent = enPause ? '▶' : '❚❚';
      pause.setAttribute('aria-label', enPause ? 'Reprendre le défilement' : 'Mettre le défilement en pause');
    };
    pause.addEventListener('click', () => {
      enPause = !enPause;
      majPause();
      if (enPause) arreter();
    });
    majPause();
    heros.appendChild(pause);
  }

  afficher(0);
  demarrer();
})();

/* ============================================================
   2. Rangée de vignettes : flèches de défilement
   ============================================================ */
(() => {
  const rangee = document.getElementById('rangee');
  const piste = document.getElementById('piste');
  if (!rangee || !piste) return;

  const fleches = [...rangee.querySelectorAll('.rangee__fleche')];

  // Les flèches n'apparaissent que si la rangée déborde vraiment.
  function majFleches() {
    const deborde = piste.scrollWidth > piste.clientWidth + 4;
    const debut = piste.scrollLeft <= 2;
    const fin = piste.scrollLeft + piste.clientWidth >= piste.scrollWidth - 2;

    fleches.forEach((fleche) => {
      const avant = fleche.dataset.sens === '-1';
      fleche.hidden = !deborde || (avant ? debut : fin);
    });
  }

  fleches.forEach((fleche) => {
    fleche.addEventListener('click', () => {
      const sens = Number(fleche.dataset.sens) || 1;
      piste.scrollBy({ left: sens * Math.round(piste.clientWidth * 0.8), behavior: 'smooth' });
    });
  });

  piste.addEventListener('scroll', majFleches, { passive: true });
  window.addEventListener('resize', majFleches);
  majFleches();
})();

/* ============================================================
   3. Recherche dans « Nos jeux »
   ============================================================ */
(() => {
  const champ = document.getElementById('recherche');
  const cartes = [...document.querySelectorAll('.jeux__grille .carte')];

  if (!champ || cartes.length === 0) return;

  // Texte de référence de chaque carte : nom + catégorie + difficulté.
  const index = cartes.map((carte) => ({
    carte,
    texte: (carte.textContent || '')
      .normalize('NFD')
      .replace(/[̀-ͯ]/g, '') // on ignore les accents
      .toLowerCase(),
  }));

  // Aucun résultat : on le dit, et on propose d'effacer.
  const vide = document.createElement('p');
  vide.className = 'ux-vide';
  vide.setAttribute('role', 'status');
  const texteVide = document.createElement('span');
  const effacer = document.createElement('button');
  effacer.type = 'button';
  effacer.className = 'ux-action';
  effacer.textContent = 'Effacer la recherche';
  effacer.addEventListener('click', () => {
    champ.value = '';
    champ.dispatchEvent(new Event('input'));
    champ.focus();
  });

  champ.addEventListener('input', () => {
    const terme = champ.value
      .trim()
      .normalize('NFD')
      .replace(/[̀-ͯ]/g, '')
      .toLowerCase();

    index.forEach(({ carte, texte }) => {
      const visible = terme === '' || texte.includes(terme);
      carte.style.display = visible ? '' : 'none';
    });

    if (terme !== '' && cartes.every((carte) => carte.style.display === 'none')) {
      texteVide.textContent = `Aucun jeu ne correspond à « ${champ.value.trim()} ».`;
      vide.replaceChildren(texteVide, effacer);
      cartes[0].parentElement.appendChild(vide);
    } else {
      vide.remove();
    }
  });

  // Échap vide la recherche
  champ.addEventListener('keydown', (evenement) => {
    if (evenement.key === 'Escape') {
      champ.value = '';
      champ.dispatchEvent(new Event('input'));
    }
  });
})();

/* La recherche filtre sur place : le formulaire ne s'envoie pas. */
document.querySelectorAll('form[data-sans-envoi]').forEach((formulaire) => {
  formulaire.addEventListener('submit', (evenement) => evenement.preventDefault());
});
