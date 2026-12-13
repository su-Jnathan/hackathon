<?php
/** Page du jeu « Fouille au filon » : réservée aux étudiants connectés de la filière Mine. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
auth_exiger('../../');
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><link rel="icon" href="../../assets/mine/crystal.svg"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0e0a07"><title>Fouille au filon — DevSquad Hackathon Mine</title><link rel="stylesheet" href="mine.css"><?php chargement_tete('../../'); ?></head><body>
  <?php chargement_ecran(filiere_du_script(), '../../'); ?><div class="hazard"></div><div class="wrap">
<div class="top"><a href="../../jeux.php">Retour aux jeux</a><span class="brand"><b>Dev</b>Squad<i>MINE</i></span></div><div id="app"></div></div>
<script src="mine.js"></script><script src="fouille.js"></script><?php surveillance_balises(auth_etudiant(), 'epreuve'); ?></body></html>
