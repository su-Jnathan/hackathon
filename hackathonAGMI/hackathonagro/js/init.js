// Active l'intro vidéo avant le premier affichage (sauf si l'utilisateur limite les animations)
document.documentElement.classList.add('js');
// et une seule fois par session de navigation.
(() => {
  let vue = false;
  try {
    vue = window.sessionStorage.getItem('uiya-intro') === '1';
    window.sessionStorage.setItem('uiya-intro', '1');
  } catch (e) {
    // Stockage bloqué : l'intro reste affichée à chaque visite.
  }
  if (!vue && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('is-intro');
  }
})();
