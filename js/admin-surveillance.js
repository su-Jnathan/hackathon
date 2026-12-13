/**
 * admin-surveillance.js — liste de surveillance en direct (admin-surveillance.php).
 *
 * Interroge api/surveillance-admin.php toutes les 30 secondes : lignes du
 * tableau (rendues par le serveur), compteurs, et passages au rouge
 * survenus depuis la dernière fois, annoncés par une notification et un
 * son. Tri par joueur, score ou incidents, sans requête. Pause quand
 * l'onglet est en arrière-plan.
 */

(() => {
  'use strict';

  const table = document.getElementById('surv-table');
  if (!table) return;

  const corps = document.getElementById('surv-corps');
  const heure = document.getElementById('surv-heure');
  const toasts = document.getElementById('surv-toasts');
  const caseSon = document.getElementById('surv-son');
  const badge = document.getElementById('menu-surveillance');
  const compteurs = {
    vert: document.getElementById('surv-n-vert'),
    orange: document.getElementById('surv-n-orange'),
    rouge: document.getElementById('surv-n-rouge'),
  };
  const INTERVALLE = Number(table.dataset.intervalle) || 30000;
  const incidents = document.getElementById('surv-incidents');
  const filtreNom = document.getElementById('surv-filtre-nom');
  const filtreType = document.getElementById('surv-filtre-type');
  const API = table.dataset.api;
  let derniere = Number(table.dataset.derniere) || 0;
  let minuteur = 0;

  /* ---------- Tri ---------- */
  const tri = { cle: 'incidents', sens: -1 };
  const boutonsTri = [...table.querySelectorAll('.surv-tri')];

  function trier() {
    const lignes = [...corps.querySelectorAll('tr[data-score]')];
    const texte = tri.cle === 'nom';
    lignes.sort((a, b) => {
      const va = texte ? a.dataset.nom : Number(a.dataset[tri.cle]);
      const vb = texte ? b.dataset.nom : Number(b.dataset[tri.cle]);
      const ordre = texte ? va.localeCompare(vb, 'fr') : va - vb;
      return ordre * tri.sens || Number(b.dataset.incidents) - Number(a.dataset.incidents)
        || Number(b.dataset.score) - Number(a.dataset.score);
    });
    lignes.forEach((ligne) => corps.appendChild(ligne));
  }

  boutonsTri.forEach((bouton) => {
    bouton.addEventListener('click', () => {
      const cle = bouton.dataset.tri;
      tri.sens = tri.cle === cle ? -tri.sens : (cle === 'nom' ? 1 : -1);
      tri.cle = cle;
      boutonsTri.forEach((b) => {
        b.classList.toggle('is-on', b === bouton);
        b.closest('th').removeAttribute('aria-sort');
      });
      bouton.closest('th').setAttribute('aria-sort', tri.sens === 1 ? 'ascending' : 'descending');
      trier();
    });
  });

  /* ---------- Filtres de la liste des incidents : étudiant et type ---------- */
  function filtrer() {
    if (!incidents) return;
    const nom = (filtreNom?.value || '').trim().toLowerCase();
    const type = filtreType?.value || '';
    incidents.querySelectorAll('tr[data-type]').forEach((ligne) => {
      ligne.hidden = (nom !== '' && !ligne.dataset.nom.includes(nom)) || (type !== '' && ligne.dataset.type !== type);
    });
  }
  filtreNom?.addEventListener('input', filtrer);
  filtreType?.addEventListener('change', filtrer);

  /* ---------- Son : débloqué au premier geste de l'administrateur ---------- */
  let audio = null;
  const debloquer = () => {
    if (!audio && (window.AudioContext || window.webkitAudioContext)) {
      audio = new (window.AudioContext || window.webkitAudioContext)();
    }
    audio?.resume?.();
  };
  document.addEventListener('pointerdown', debloquer, { once: true });
  document.addEventListener('keydown', debloquer, { once: true });

  function bip() {
    if (!caseSon?.checked || !audio) return;
    [0, 0.22].forEach((decalage) => {
      const osc = audio.createOscillator();
      const gain = audio.createGain();
      osc.frequency.value = 880;
      gain.gain.setValueAtTime(0.0001, audio.currentTime + decalage);
      gain.gain.exponentialRampToValueAtTime(0.25, audio.currentTime + decalage + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + decalage + 0.16);
      osc.connect(gain).connect(audio.destination);
      osc.start(audio.currentTime + decalage);
      osc.stop(audio.currentTime + decalage + 0.18);
    });
  }

  /* ---------- Notifications ---------- */
  function notifier(alerte) {
    const toast = document.createElement('div');
    toast.className = 'surv-toast';
    const texte = document.createElement('p');
    texte.textContent = `${alerte.nom} (${alerte.filiere}) signalé en priorité à ${alerte.heure} : ${alerte.motif}.`;
    const lien = document.createElement('a');
    lien.href = 'admin/surveillance?joueur=' + encodeURIComponent(alerte.joueur);
    lien.textContent = 'Voir la fiche';
    const fermer = document.createElement('button');
    fermer.type = 'button';
    fermer.textContent = 'Fermer';
    fermer.addEventListener('click', () => toast.remove());
    toast.append(texte, lien, fermer);
    toasts.appendChild(toast);
    window.setTimeout(() => toast.remove(), 15000);
  }

  /* ---------- Rafraîchissement ---------- */
  async function rafraichir() {
    window.clearTimeout(minuteur);
    if (document.hidden) return; // reprend au retour sur l'onglet
    const separateur = API.includes('?') ? '&' : '?';
    const reponse = await window.Ux.json(`${API}${separateur}apres=${derniere}`);
    if (reponse.ok && reponse.donnees?.ok) {
      const d = reponse.donnees;
      corps.innerHTML = d.html; // HTML échappé par le serveur (includes/surveillance_admin.php)
      trier();
      if (incidents && typeof d.incidents === 'string') {
        incidents.innerHTML = d.incidents;
        filtrer();
      }
      Object.entries(compteurs).forEach(([niveau, element]) => {
        if (element) element.textContent = d.compte[niveau] ?? 0;
      });
      if (heure) heure.textContent = d.horodatage;
      if (badge) {
        badge.textContent = d.rouges_total;
        badge.hidden = d.rouges_total === 0;
      }
      if (d.alertes.length) {
        d.alertes.forEach(notifier);
        bip();
      }
      derniere = d.derniere;
    } else if (reponse.statut === 401) {
      return; // session expirée : plus de rafraîchissement
    }
    minuteur = window.setTimeout(rafraichir, INTERVALLE);
  }

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) rafraichir();
  });
  minuteur = window.setTimeout(rafraichir, INTERVALLE);
})();
