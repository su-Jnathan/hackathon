<?php
/**
 * 404.php — page introuvable. Appelée par .htaccess pour toute adresse
 * inconnue, à n'importe quelle profondeur : les liens partent de la racine du site.
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';

http_response_code(404);
$racine = e(rtrim(str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME'])), '/') . '/');
$connecte = auth_etudiant() !== null;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Page introuvable — Hackathon UIYA</title>
  <link rel="icon" type="image/webp" href="<?= $racine ?>assets/phoenix.webp">
  <link href="https://fonts.googleapis.com/css2?family=Black+Ops+One&family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="<?= $racine . asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= $racine . asset('css/pages.css') ?>">
  <link rel="stylesheet" href="<?= $racine . asset('css/ux.css') ?>">
<?php chargement_tete(); ?>
</head>

<body>
  <?php chargement_ecran(filiere_courante()); ?>
  <main class="page" id="main">
    <div class="page__head">
      <p class="page__kicker">Erreur 404</p>
      <h1 class="page__title">Page <em>introuvable</em></h1>
      <p class="page__lead">Cette adresse n'existe pas ou a été déplacée.</p>
    </div>
    <a class="btn btn--primary" href="<?= $racine . ($connecte ? 'dashboard.php' : 'index.php') ?>">
      <?= $connecte ? 'Retour au dashboard' : 'Retour à l\'accueil' ?>
    </a>
  </main>
</body>

</html>
