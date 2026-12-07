(() => {
  'use strict';
  const slug=document.body.dataset.game;
  const config=window.CoursGames?.[slug];
  if(config&&window.Agro){window.Agro.init(config);return;}
  const app=document.getElementById('app');
  if(app)app.textContent='Ce jeu ne peut pas être chargé. Recharge la page.';
})();
