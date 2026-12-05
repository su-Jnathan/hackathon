<?php
/**
 * deconnexion.php — ferme la session puis renvoie à l'accueil.
 *
 * Seul un POST avec jeton déconnecte : un lien ou une image placés sur un
 * autre site ne le peuvent pas. En GET, on demande confirmation.
 */

declare(strict_types=1);

require __DIR__ . '/includes/layout.php';

if (auth_id() === null) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && auth_jeton_valide($_POST['jeton'] ?? null)) {
    auth_deconnecter();
    header('Location: index.php');
    exit;
}

page_entete('Déconnexion');
?>

<div class="page__head">
  <p class="page__kicker">Espace candidat</p>
  <h1 class="page__title">Se <em>déconnecter</em></h1>
  <p class="page__lead">Voulez-vous fermer votre session ?</p>
</div>

<form method="post" action="deconnexion.php">
  <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
  <button class="btn btn--primary" type="submit">Me déconnecter</button>
</form>

<?php page_pied(); ?>
