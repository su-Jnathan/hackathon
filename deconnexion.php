<?php
/**
 * deconnexion.php — ferme la session puis renvoie à l'accueil.
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';

auth_deconnecter();

header('Location: index.php');
exit;
