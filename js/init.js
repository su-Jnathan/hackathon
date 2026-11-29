// Active l'intro vidéo avant le premier affichage (sauf si l'utilisateur limite les animations)
document.documentElement.classList.add('js');
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  document.documentElement.classList.add('is-intro');
}
