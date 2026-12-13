/**
 * choix.js — écran « Choisis ta filière » (accueil/choix.php).
 *
 * Au clic sur une carte, elle reste en vert (état « choisie ») pendant
 * 300 ms, puis le navigateur part vers l'espace de la filière.
 * Sans JavaScript, le lien fonctionne directement.
 */

(() => {
  'use strict';

  const DELAI = 300; // ms d'affichage de l'état « choisie »
  const cartes = [...document.querySelectorAll('.frise .carte')];

  cartes.forEach((carte) => {
    carte.addEventListener('click', (evenement) => {
      // Nouvel onglet, nouvelle fenêtre… : on laisse faire le navigateur.
      if (evenement.button !== 0 || evenement.metaKey || evenement.ctrlKey || evenement.shiftKey || evenement.altKey) {
        return;
      }
      evenement.preventDefault();
      if (carte.classList.contains('is-choisie')) return; // double clic

      cartes.forEach((autre) => autre.classList.remove('is-choisie'));
      carte.classList.add('is-choisie');
      window.setTimeout(() => { window.location.href = carte.href; }, DELAI);
    });
  });

  // Retour arrière (page servie depuis le cache) : plus aucune carte choisie,
  // ni carte restée « au focus » après le toucher.
  window.addEventListener('pageshow', () => {
    cartes.forEach((carte) => carte.classList.remove('is-choisie'));
    if (cartes.includes(document.activeElement)) document.activeElement.blur();
  });

  // Safari iOS n'applique :active au toucher que si la page écoute touchstart.
  document.addEventListener('touchstart', () => {}, { passive: true });
})();
