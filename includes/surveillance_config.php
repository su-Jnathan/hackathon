<?php
/**
 * includes/surveillance_config.php — réglages de la surveillance anti-fraude.
 *
 * Tout se règle ici : poids de chaque comportement, seuils des niveaux,
 * vitesse à laquelle le score redescend. Le score n'est calculé que par le
 * serveur (includes/surveillance.php) ; le navigateur du joueur ne le voit
 * jamais et ne peut pas le modifier.
 *
 * AUCUNE sanction automatique : le système signale, l'administration décide
 * (page admin-surveillance.php).
 */

declare(strict_types=1);

const SURVEILLANCE = [
    // Points ajoutés au score de risque (0 à 100) pour chaque comportement.
    'poids' => [
        'absence_courte'          => 3,   // onglet ou fenêtre quitté moins de 10 s
        'absence_longue'          => 8,   // onglet ou fenêtre quitté 10 s ou plus
        'plein_ecran_quitte'      => 5,   // sortie du plein écran pendant une épreuve
        'copier_coller'           => 6,   // copier, couper ou coller pendant une épreuve
        'clic_droit'              => 2,   // clic droit pendant une épreuve (menu bloqué)
        'outils_dev'              => 8,   // F12, Ctrl+Maj+I/J/C, Ctrl+U pendant une épreuve
        'deuxieme_onglet'         => 10,  // un autre onglet de la plateforme est ouvert
        'redimensionnement'       => 4,   // fenêtre brusquement réduite (écran partagé)
        'rafale_apres_inactivite' => 6,   // longue inactivité puis réponses en rafale
        'changement_ip'           => 15,  // l'adresse IP change en cours de session
        'changement_empreinte'    => 20,  // navigateur, langue, écran ou fuseau différents
        'sessions_simultanees'    => 30,  // le compte est ouvert sur un autre appareil
    ],

    // Au-delà, une absence compte comme « longue ».
    'absence_longue_s' => 10,

    // Le score baisse d'un point toutes les N minutes sans incident.
    'decroissance_minutes' => 5,

    // Niveaux : 0–29 vert, 30–59 orange, 60–100 rouge.
    'seuil_orange' => 30,
    'seuil_rouge'  => 60,
    'score_max'    => 100,

    // Une autre session du même compte est « active » si elle a servi
    // pendant ces dernières minutes.
    'session_active_minutes' => 5,

    // Au plus N événements comptés par joueur sur la période (en minutes) :
    // au-delà, ils sont ignorés (protection de la base).
    'limite_evenements' => 60,
    'limite_minutes'    => 5,

    // Le navigateur du joueur donne signe de vie toutes les N secondes.
    'battement_s' => 20,

    // Seul ce compte administrateur (l'organisateur, Jonathan) voit la page
    // de surveillance (/admin/surveillance) et reçoit les signalements.
    // Vide : tous les administrateurs y ont accès.
    'organisateur_email' => 'jonathansidibe43@gmail.com',

    // À partir de ce nombre d'incidents, END envoie son « dernier
    // avertissement » et le joueur est signalé en priorité à l'organisateur.
    'incidents_prioritaires' => 3,

    // Rafraîchissement automatique de la page de surveillance (secondes).
    'rafraichissement_admin_s' => 30,
];
