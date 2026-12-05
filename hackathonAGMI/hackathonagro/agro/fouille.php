<?php
/** Page PHP du jeu Enquête documentaire : session UIYA exigée avant le rendu. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
$etudiant = auth_exiger('../');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#07120a">
  <link rel="icon" type="image/svg+xml" href="../assets/sprout.svg">
  <title>Enquête documentaire — DevSquad Hackathon Agro</title>
  <link rel="stylesheet" href="agro.css">
</head>
<body data-game="fouille">
  <div class="furrow"></div>
  <div class="wrap">
    <div class="top"><a href="../dashboard.php">← Tableau de bord</a><span class="brand"><img class="brand__logo" src="../assets/sprout.svg" alt=""><span class="brand__name">DevSquad <b>Hackathon Agro</b><i>🌱 SOLO</i></span></span></div>
    <div id="app" aria-live="polite"></div>
  </div>
  <script src="agro.js"></script>
  <script src="cours-games.js"></script>
  <script src="boot.js"></script>
</body>
</html>
