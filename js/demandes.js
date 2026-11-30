/**
 * demandes.js — page admin-demandes.php : confirmations et sélection du lien.
 * Sans ce fichier, PHP contrôle quand même la case et les droits.
 */
(() => {
  // Placé sous document : passe avant le verrou de double envoi de ux.js.
  document.querySelector('[data-confirmations]')?.addEventListener('submit', (evenement) => {
    const question = evenement.target.dataset.confirme;
    if (question && !window.confirm(question)) evenement.preventDefault();
  });

  // Message de la case à cocher en français, quelle que soit la langue du navigateur.
  document.querySelectorAll('input[name=identite]').forEach((coche) => {
    coche.addEventListener('invalid', () => coche.setCustomValidity('Cochez cette case avant d’approuver.'));
    coche.addEventListener('change', () => coche.setCustomValidity(''));
  });

  // Le lien est sélectionné en entier, prêt à copier.
  const lien = document.querySelector('[data-selection]');
  if (lien) {
    lien.addEventListener('focus', () => lien.select());
    lien.focus();
  }
})();
