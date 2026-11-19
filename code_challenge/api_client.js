// api_client.js — appels au serveur (api.php). Chaque fonction renvoie une promesse avec les données JSON.
(() => {
  const appel = async (action, donnees) => {
    const reponse = await fetch('api.php?action=' + action, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(donnees || {})
    });
    const d = await reponse.json().catch(() => ({ erreur: 'Réponse invalide du serveur' }));
    if (!reponse.ok || d.erreur) throw new Error(d.erreur || 'Erreur serveur');
    return d;
  };
  window.CCE_API = {
    demarrer: () => appel('demarrer'),                                  // crée ou reprend la tentative
    question: () => appel('question'),                                  // question en cours, sans les réponses
    repondre: (saisies) => appel('repondre', { saisies }),              // envoie les trous remplis
    evenement: (absence_s) => appel('evenement', { absence_s })         // sortie de page (anti-triche)
  };
})();
