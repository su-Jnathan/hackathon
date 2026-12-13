/**
 * end-messages.js — tout ce que dit END, l'assistante de surveillance.
 *
 * Ce fichier ne contient QUE des textes et des réglages : modifiez-le
 * librement (gardez les guillemets et les virgules). Il est lu par
 * js/surveillance.js.
 *
 * Variables remplacées automatiquement :
 *   {salut}  → « Bonjour » (de 5 h à 17 h 59) ou « Bonsoir » (de 18 h à 4 h 59)
 *   {X}      → nombre d'heures restantes
 *   {heures} → « heure » ou « heures » selon {X}
 */

window.END_MESSAGES = {
  /* ---------- Réglages ---------- */
  frequence: {
    minMinutes: 5,           // un message aléatoire toutes les 5 à 10 minutes
    maxMinutes: 10,
    pendantLesJeux: false,   // true : messages aléatoires aussi pendant un jeu (false : silence, sauf incident)
  },
  dureeBulleSecondes: 6,     // une bulle ordinaire se ferme seule au bout de ce délai
  inactiviteMinutes: 15,     // pendant un jeu, rappel « Tu es toujours là ? » (jamais signalé)

  /* ---------- Présentation : première connexion et début de chaque jeu ---------- */
  presentation: '{salut}, je suis END, votre assistante de surveillance. Mon créateur, Jonathan, vous observe. Tout cas possible de fraude lui sera rapporté.',

  /* ---------- Plein écran, proposé au lancement d'un jeu ---------- */
  pleinEcran: {
    proposition: 'Pour l’épreuve, passe en plein écran.',
    bouton: 'Passer en plein écran',
  },

  /* ---------- Messages aléatoires (jamais deux fois de suite le même) ---------- */
  encouragements: [
    'Concentration. Le sommet ne se gagne pas en regardant ailleurs.',
    'Tu avances bien. Continue, le classement bouge.',
    'Le silence est ton allié. Reste focalisé.',
    'Chaque défi réussi te rapproche de la finale.',
    'Les aînés t’attendent en salle. Montre-leur ce que tu vaux.',
    'Pas d’équipe, pas d’excuse. Juste toi et ton savoir.',
    'Une erreur n’est pas une défaite. Recommence.',
  ],

  avertissements: [
    'Rappel : toute aide extérieure est interdite.',
    'Je surveille chaque action. Jonathan aussi.',
    'Reste sur cette page. Je note chaque sortie.',
    'Le copier-coller ne te mènera pas au sommet.',
    'La discipline fait la différence entre un participant et un finaliste.',
  ],

  // Rappels de temps, d'après la fin des 24 h (si elle est connue).
  temps: {
    restant: 'Il te reste {X} {heures}. Gère ton temps.',
    derniereHeure: 'Dernière heure. Tout se joue maintenant.',
  },

  /* ---------- Réactions aux incidents (pendant un jeu) ---------- */
  incidents: {
    absence: 'Tu as quitté la page. Cet incident a été signalé à Jonathan.',
    plein_ecran_quitte: 'Retour en plein écran, s’il te plaît. Incident noté.',
    copier_coller: 'Copier-coller détecté. Jonathan sera informé.',
    clic_droit: 'Le clic droit est désactivé pendant l’épreuve.',
    outils_dev: 'Tentative d’inspection détectée. Incident signalé.',
    deuxieme_onglet: 'Le site est ouvert dans un autre onglet. Ferme-le.',
    redimensionnement: 'Fenêtre modifiée. Incident noté.',
    rafale_apres_inactivite: 'Rythme de réponses inhabituel. Incident noté.',
    changement_ip: 'Changement d’adresse IP détecté. Jonathan sera informé.',
    changement_empreinte: 'Changement d’appareil ou de navigateur détecté. Jonathan sera informé.',
    sessions_simultanees: 'Ton compte a été ouvert sur un autre appareil. Jonathan sera informé.',
    autre: 'Comportement inhabituel détecté. Incident noté.',
  },

  // 3e incident et plus (et passage au rouge du score de risque).
  dernierAvertissement: 'Dernier avertissement. Ton dossier est transmis à Jonathan.',

  inactivite: 'Tu es toujours là ?',

  /* ---------- Messages de l'organisation et pause ---------- */
  messageOrganisation: 'Message de Jonathan : {texte}',
  pause: 'Ta session est en pause : Jonathan va te contacter. Aucune partie ne peut être lancée pour le moment.',
  apercuAdmin: '(Aperçu administrateur : rien n’est surveillé sur ce compte.)',
  compris: 'J’ai compris',

  /* ---------- Page Jeux : entrée en scène et messages toutes les 10 secondes ----------
     Variables : [Prénom], [filière], [temps] (temps restant sur les 24 h,
     ou « beaucoup de temps » s'il n'est pas connu). */
  pageJeux: {
    presentation: 'Bonjour [Prénom]. Je suis votre assistant IA. Mon créateur, Jonathan, vous regarde. Je surveille le bon déroulement de l’épreuve : tout potentiel cas de fraude sera signalé. Que la réussite soit avec vous.',
    rebonjour: 'Rebonjour [Prénom]. Je vous surveille toujours.',
    dureePresentationSecondes: 8,   // la présentation reste affichée 8 s (ou jusqu'au clic)
    intervalleSecondes: 10,         // un message aléatoire toutes les 10 s
    dureeMessageSecondes: 6,        // chaque message reste visible 6 s
    // En niveau orange, un message aléatoire sur trois est remplacé par ce rappel.
    rappelOrange: 'Je garde un œil sur votre session, [Prénom].',
    // Tirés dans un ordre mélangé : tous passent avant qu'un message ne revienne.
    messages: [
      'Je suis votre assistant. Je vous surveille.',
      'Que la réussite soit avec vous, [Prénom].',
      'Attention : tout changement de fenêtre est enregistré.',
      'Votre adresse IP est sous surveillance.',
      'Concentration maximale. Je veille.',
      'Il vous reste [temps]. Gardez le rythme.',
      'La [filière] compte sur vous.',
      'Un seul onglet, un seul joueur. Je vérifie.',
      'Le copier-coller ne passe pas inaperçu.',
      'Je ne dors jamais.',
      'Votre logique est votre meilleure arme.',
      'Rappel : toute fraude est signalée à l’administration.',
      'Je vois tout. Restez concentré.',
      'Chaque point compte. Ne lâchez rien.',
      'Le sommet du classement vous attend.',
      'Analyse de session en cours... Tout est en ordre.',
      'Respirez. Relisez. Validez.',
      'Je suis votre assistant. La réussite se mérite.',
    ],
  },

  reduire: 'Réduire la mascotte',
  agrandir: 'Afficher la mascotte',
};
