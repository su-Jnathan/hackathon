/**
 * chargement.js — efface l'écran de chargement (includes/chargement.php).
 *
 *   - quand la page est entièrement chargée (window.onload) ;
 *   - mais jamais avant 1 seconde d'affichage, pour éviter un clignotement ;
 *   - et au plus tard après 8 secondes, même si la page charge encore.
 */

(() => {
  'use strict';

  const ecran = document.getElementById('chargement');
  if (!ecran) return;

  const MINIMUM = 1000;   // ms d'affichage au moins
  const MAXIMUM = 8000;   // ms au plus, quoi qu'il arrive
  const video = ecran.querySelector('video');
  let fini = false;

  // Animations réduites : la vidéo reste sur sa première image.
  if (video && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    video.removeAttribute('autoplay');
    video.pause();
  }

  const masquer = () => {
    if (fini) return;
    fini = true;
    ecran.classList.add('is-fini');
    ecran.setAttribute('aria-hidden', 'true');
    ecran.removeAttribute('role');
    window.setTimeout(() => {
      if (video) video.pause();   // libère le décodeur une fois le fondu terminé
      ecran.hidden = true;
    }, 700);
  };

  // performance.now() compte depuis le début de la navigation.
  const apresChargement = () => {
    window.setTimeout(masquer, Math.max(0, MINIMUM - performance.now()));
  };

  if (document.readyState === 'complete') {
    apresChargement();
  } else {
    window.addEventListener('load', apresChargement, { once: true });
  }

  window.setTimeout(masquer, Math.max(0, MAXIMUM - performance.now()));
})();
