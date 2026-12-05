/**
 * epreuve.js — appels au moteur serveur des quiz (includes/epreuve.php).
 * Le navigateur n'envoie que le choix du joueur, jamais de score.
 */
'use strict';

window.Epreuve = (() => {
  const API = 'api.php';

  async function appel(corps, essais = 1) {
    for (let essai = 1; ; essai += 1) {
      const reponse = await window.Ux.json(API, {
        method: corps ? 'POST' : 'GET',
        delai: 8000,
        headers: corps ? { 'Content-Type': 'application/json' } : {},
        body: corps ? JSON.stringify(corps) : undefined
      });
      if (reponse.donnees) return { ...reponse.donnees, statut: reponse.statut };
      if (essai >= essais) return { succes: false, statut: 0, message: `${reponse.message} Réessaie.` };
      await new Promise((suite) => window.setTimeout(suite, 300));
    }
  }

  return {
    statut: () => appel(null),
    demarrer: () => appel({ action: 'demarrer' }),
    question: () => appel({ action: 'question' }, 3),
    // Renvoyer la même réponse est sans effet côté serveur : on peut réessayer.
    repondre: (numero, choix) => appel({ action: 'repondre', numero, choix }, 3),
    // Sortie de page : le message part même si la page se ferme.
    terminer: () => {
      const corps = JSON.stringify({ action: 'terminer' });
      try {
        if (navigator.sendBeacon(API, new Blob([corps], { type: 'application/json' }))) return;
      } catch (erreur) {
        // Repli ci-dessous.
      }
      fetch(API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: corps,
        keepalive: true,
        credentials: 'same-origin'
      }).catch(() => {});
    }
  };
})();
