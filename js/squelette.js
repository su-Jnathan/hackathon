/**
 * squelette.js — remplace les squelettes par le vrai contenu dès qu'il est prêt.
 *
 * Chaque zone [data-squelette].is-squelette (voir css/squelette.css) attend :
 *   - data-squelette=""            : les images qu'elle contient (cartes, avatars) ;
 *   - data-squelette="classement"  : la première réponse du classement en direct
 *                                     (événement « classement:charge » de js/tableau.js).
 * Au plus tard après 5 secondes, le contenu s'affiche quoi qu'il arrive.
 */

(() => {
  'use strict';

  const MAXIMUM = 5000;
  const zones = [...document.querySelectorAll('[data-squelette].is-squelette')];

  const reveler = (zone) => {
    zone.classList.remove('is-squelette');
    zone.removeAttribute('aria-busy');
  };

  zones.forEach((zone) => {
    zone.setAttribute('aria-busy', 'true');
    window.setTimeout(() => reveler(zone), MAXIMUM);

    if (zone.dataset.squelette === 'classement') {
      document.addEventListener('classement:charge', () => reveler(zone), { once: true });
      return;
    }

    const enAttente = [...zone.querySelectorAll('img')].filter((img) => !img.complete);
    if (enAttente.length === 0) {
      reveler(zone);
      return;
    }

    let reste = enAttente.length;
    const une = () => {
      reste -= 1;
      if (reste === 0) reveler(zone);
    };
    enAttente.forEach((img) => {
      img.addEventListener('load', une, { once: true });
      img.addEventListener('error', une, { once: true });
    });
  });
})();
