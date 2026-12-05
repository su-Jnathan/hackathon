// api_client.js — appels au serveur (api.php). Chaque fonction renvoie une promesse avec les données JSON.
(() => {
  const appel = async (action, donnees) => {
    const r = await window.Ux.json('api.php?action=' + action, {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(donnees || {})
    });
    if (!r.ok || !r.donnees || r.donnees.erreur) {
      const e = new Error(r.message || 'Erreur serveur');
      e.statut = r.statut; // 0 = réseau coupé ou délai dépassé
      throw e;
    }
    return r.donnees;
  };
  window.CCE_API = {
    demarrer: () => appel('demarrer'),                                  // crée ou reprend la tentative
    question: () => appel('question'),                                  // question en cours, sans les réponses
    repondre: (saisies) => appel('repondre', { saisies }),              // envoie les trous remplis
    evenement: (absence_s) => appel('evenement', { absence_s })         // sortie de page (anti-triche)
  };
})();
