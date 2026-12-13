/**
 * ux.js — ergonomie commune : appels réseau, formulaires, double envoi.
 * Amélioration progressive : sans ce fichier, les formulaires s'envoient
 * normalement et PHP vérifie tout.
 */
'use strict';

window.Ux = (() => {
  const DELAI = 10000;

  /**
   * Appel JSON commun : délai maximal, code HTTP contrôlé, jamais d'exception.
   * Renvoie { ok, statut, donnees, message }. statut 0 = réseau ou délai dépassé.
   */
  async function json(url, options = {}) {
    const { delai = DELAI, ...reste } = options;
    const controle = new AbortController();
    const minuteur = window.setTimeout(() => controle.abort(), delai);

    try {
      const reponse = await fetch(url, {
        credentials: 'same-origin',
        cache: 'no-store',
        ...reste,
        headers: { Accept: 'application/json', ...(reste.headers || {}) },
        signal: controle.signal,
      });
      const etag = reponse.headers.get('ETag');
      if (reponse.status === 304) return { ok: true, statut: 304, donnees: null, message: '', etag };

      const donnees = await reponse.json().catch(() => null);
      if (donnees === null) {
        return { ok: false, statut: reponse.status, donnees: null, message: 'Réponse illisible du serveur.', etag };
      }
      return { ok: reponse.ok, statut: reponse.status, donnees, message: donnees.message || '', etag };
    } catch (erreur) {
      const message = erreur && erreur.name === 'AbortError'
        ? 'Le serveur met trop de temps à répondre.'
        : 'Connexion au serveur impossible.';
      return { ok: false, statut: 0, donnees: null, message, etag: null };
    } finally {
      window.clearTimeout(minuteur);
    }
  }

  /* ---------- Validation des champs ---------- */
  function messageDe(champ) {
    const v = champ.validity;
    const jumeau = champ.dataset.uxEgal ? document.getElementById(champ.dataset.uxEgal) : null;

    if (champ.type === 'file') {
      const fichier = champ.files[0];
      if (!fichier) return '';
      if (champ.accept && !champ.accept.split(',').includes(fichier.type)) return 'Format de fichier non accepté.';
      if (champ.dataset.uxPoids && fichier.size > Number(champ.dataset.uxPoids)) return 'Ce fichier est trop lourd.';
      return '';
    }

    if (champ.required && champ.value.trim() === '') return 'Ce champ est obligatoire.';
    if (v.typeMismatch) return 'Cette adresse e-mail n’est pas valide.';
    // validity.tooShort ignore les valeurs posées par script : on compte nous-mêmes.
    if (champ.minLength > 0 && champ.value !== '' && [...champ.value].length < champ.minLength) {
      return `${champ.minLength} caractères minimum.`;
    }
    // Espaces autour ignorés, comme le fait PHP.
    if (champ.dataset.uxMotif && champ.value.trim() !== '' && !new RegExp(`^(?:${champ.pattern})$`, 'u').test(champ.value.trim())) {
      return champ.dataset.uxMotif;
    }
    if (jumeau && champ.value !== jumeau.value) return 'Les deux mots de passe ne sont pas identiques.';
    return '';
  }

  function verifier(champ) {
    const message = messageDe(champ);
    let zone = document.getElementById(`${champ.id}-erreur`);

    if (!zone && message) {
      zone = document.createElement('span');
      zone.id = `${champ.id}-erreur`;
      zone.className = 'ux-erreur';
      champ.insertAdjacentElement('afterend', zone);
      champ.setAttribute('aria-describedby', [champ.getAttribute('aria-describedby'), zone.id].filter(Boolean).join(' '));
    }
    if (zone) zone.textContent = message;
    if (message) champ.setAttribute('aria-invalid', 'true');
    else champ.removeAttribute('aria-invalid');
    return message === '';
  }

  document.querySelectorAll('form[data-ux-form]').forEach((formulaire) => {
    const champs = [...formulaire.querySelectorAll('input:not([type=hidden]):not([type=checkbox]), select')];

    champs.forEach((champ) => {
      champ.addEventListener('blur', () => { if (champ.value !== '' || champ.hasAttribute('aria-invalid')) verifier(champ); });
      champ.addEventListener('input', () => { if (champ.hasAttribute('aria-invalid')) verifier(champ); });
    });

    formulaire.addEventListener('submit', (evenement) => {
      const faux = champs.filter((champ) => !verifier(champ));
      if (faux.length) {
        evenement.preventDefault();
        faux[0].focus();
      }
    });
  });

  // Après une erreur renvoyée par PHP : on place le curseur sur le premier champ fautif.
  document.querySelector('form[data-ux-form] [aria-invalid="true"]')?.focus();

  /* ---------- Double envoi ---------- */
  // Écouté sur document : passe après les contrôles propres à chaque formulaire.
  document.addEventListener('submit', (evenement) => {
    const formulaire = evenement.target;
    if (evenement.defaultPrevented || formulaire.method !== 'post') return;
    if (formulaire.dataset.uxEnvoi) {
      evenement.preventDefault();
      return;
    }
    formulaire.dataset.uxEnvoi = '1';
    formulaire.querySelectorAll('button[type=submit], button:not([type])').forEach((bouton) => {
      bouton.setAttribute('aria-busy', 'true');
    });
  });

  // Retour par le bouton « Précédent » : le formulaire redevient utilisable.
  window.addEventListener('pageshow', (evenement) => {
    if (!evenement.persisted) return;
    document.querySelectorAll('form[data-ux-envoi]').forEach((formulaire) => {
      delete formulaire.dataset.uxEnvoi;
      formulaire.querySelectorAll('[aria-busy]').forEach((bouton) => bouton.removeAttribute('aria-busy'));
    });
  });

  /* ---------- Menu burger de l'application (téléphone, < 768 px) ---------- */
  const lateral = document.querySelector('.lateral');
  const boutonMenu = document.getElementById('lateral-menu-btn');
  if (lateral && boutonMenu) {
    const basculer = (ouvert) => {
      lateral.classList.toggle('is-ouvert', ouvert);
      boutonMenu.setAttribute('aria-expanded', String(ouvert));
      boutonMenu.textContent = ouvert ? 'Fermer' : 'Menu';
    };
    boutonMenu.addEventListener('click', () => basculer(!lateral.classList.contains('is-ouvert')));
    document.addEventListener('keydown', (evenement) => {
      if (evenement.key === 'Escape' && lateral.classList.contains('is-ouvert')) {
        basculer(false);
        boutonMenu.focus();
      }
    });
    // Un lien choisi ferme le menu ; repasser en grand écran aussi.
    lateral.querySelectorAll('.lateral__liens a').forEach((lien) => lien.addEventListener('click', () => basculer(false)));
    window.matchMedia('(min-width: 768px)').addEventListener('change', (requete) => {
      if (requete.matches) basculer(false);
    });
  }

  /* ---------- Annonce discrète pour les lecteurs d'écran ---------- */
  let zoneAnnonce = null;
  function annoncer(texte) {
    if (!zoneAnnonce) {
      zoneAnnonce = document.createElement('p');
      zoneAnnonce.className = 'ux-lecteur';
      zoneAnnonce.setAttribute('role', 'status');
      document.body.appendChild(zoneAnnonce);
    }
    zoneAnnonce.textContent = texte;
  }

  return { json, verifier, annoncer };
})();
