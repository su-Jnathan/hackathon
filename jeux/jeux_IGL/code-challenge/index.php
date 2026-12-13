<?php
// Page du jeu : exige un étudiant connecté, puis affiche le HTML.
// Sans session, on renvoie vers connexion.php puis on revient ici automatiquement.
require __DIR__ . '/config.php';
$etudiant = auth_exiger('../../../');
$nomComplet = htmlspecialchars($etudiant['prenoms'] . ' ' . $etudiant['nom'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<link rel="icon" href="../../../assets/phoenix.webp">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Code Challenge Evolution</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600&display=swap">
<link rel="stylesheet" href="<?= asset('../../../css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('../../../css/ux.css') ?>">
<link rel="stylesheet" href="<?= asset('game.css') ?>">
<?php chargement_tete('../../../'); ?>
</head>
<body class="cc">
  <?php chargement_ecran(filiere_du_script(), '../../../'); ?>
<canvas id="fond" class="cc-fond" aria-hidden="true"></canvas>
<button id="son" class="cc-son" type="button">Son : oui</button>

<div id="s-consignes" class="cc-screen is-on">
  <img class="cc-phenix" src="image/phenix.jpeg" alt="Phénix" width="257" height="257">
  <h1 class="cc-title">Code Challenge Evolution</h1>
  <p class="cc-muted">Phase éliminatoire · L1 Informatique</p>
  <ul class="cc-rules">
    <li>10 questions, une à la fois : complétez les trous du code (pseudocode).</li>
    <li>Temps par question : 30 secondes.</li>
    <li>1 point par bonne réponse (tous les trous justes). Pas de réponse = 0.</li>
    <li>Saisie : <code>=</code> affectation · <code>&lt;=</code> <code>&gt;=</code> <code>&lt;&gt;</code> comparaisons · <code>MOD</code> reste · <code>DIV</code> division entière.</li>
    <li>Les tableaux commencent à l'indice 1. Entrée = trou suivant / valider.</li>
    <li>Quitter la page est surveillé : 1er et 2e avertissement, 3e sortie = fin de l'épreuve.</li>
  </ul>
  <noscript><p class="cc-muted"><strong>Active JavaScript dans ton navigateur pour jouer.</strong></p></noscript>
  <p class="cc-muted">Candidat : <?= $nomComplet ?></p>
  <input id="nom" type="hidden" value="<?= $nomComplet ?>">
  <div class="cc-row">
    <button id="b-essai" class="cc-btn ghost" type="button">Mode essai</button>
    <button id="b-start" class="cc-btn" type="button">Démarrer l'épreuve</button>
  </div>
  <p class="cc-muted"><a href="../../../dashboard.php">Retour au dashboard</a> · <a href="../../../jeux.php">Mes jeux</a></p>
</div>

<div id="s-decompte" class="cc-screen"><div id="cpt" class="cc-big">3</div></div>

<div id="s-jeu" class="cc-screen">
  <div class="cc-top">
    <span id="num" class="cc-muted"></span>
    <div class="cc-timer"><svg viewBox="0 0 120 120"><circle class="bg" cx="60" cy="60" r="54"/><circle id="arc" class="fg" cx="60" cy="60" r="54"/></svg><b id="sec"></b></div>
  </div>
  <p id="consigne" class="cc-consigne"></p>
  <div id="code" class="cc-ed"></div>
  <div class="cc-row"><div id="fb" class="cc-fb"></div><button id="b-ok" class="cc-btn" type="button">Valider</button></div>
</div>

<div id="s-resultat" class="cc-screen">
  <img class="cc-phenix" src="image/phenix.jpeg" alt="Phénix" width="257" height="257">
  <h2 id="r-score" class="cc-title"></h2>
  <p id="r-detail" class="cc-muted"></p>
  <ul id="r-liste" class="cc-liste"></ul>
  <div class="cc-row">
    <button id="b-retour" class="cc-btn ghost" type="button">Retour</button>
    <a id="b-classement" class="cc-btn" href="../../../classement-direct.php">Voir le classement</a>
  </div>
</div>

<div id="alerte" class="cc-alerte"><div role="alertdialog" aria-labelledby="a-t" aria-describedby="a-p"><h2 id="a-t"></h2><p id="a-p"></p><button id="a-ok" class="cc-btn" type="button">Reprendre</button></div></div>

<script src="<?= asset('../../../js/ux.js') ?>"></script>
<script src="<?= asset('api_client.js') ?>"></script>
<script src="<?= asset('fond.js') ?>"></script>
<script src="<?= asset('script.js') ?>"></script>
<?php surveillance_balises(auth_etudiant(), 'epreuve'); ?></body>
</html>
