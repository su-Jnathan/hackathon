<?php
/**
 * changer-filiere.php — « Changer de filière ».
 *
 *   - Visiteur sans compte : retour à l'écran « Choisis ta filière ».
 *   - Étudiant connecté : sa filière est FIXÉE dès l'inscription. Seul un
 *     administrateur peut la changer (admin.php) ; la page le lui explique.
 */

declare(strict_types=1);

const ESPACE_LIBRE = true;   // joignable depuis n'importe quel espace

require __DIR__ . '/includes/layout.php';

$etudiant = auth_etudiant();

if ($etudiant === null) {
    espace_oublier();
    header('Location: ' . site_racine() . '?choix=1');
    exit;
}

page_entete('Filière fixée');
?>

<div class="page__head">
  <p class="page__kicker">Espace <?= e(filiere_nom((string) $etudiant['filiere'])) ?></p>
  <h1 class="page__title">Ta filière est <em>fixée</em></h1>
  <p class="page__lead">
    Ton compte appartient à la filière <strong><?= e(filiere_nom((string) $etudiant['filiere'], true)) ?></strong> :
    tes jeux, tes scores et ton classement y sont rattachés. Seul un administrateur peut changer ta filière.
    Si tu t'es trompé à l'inscription, adresse-toi à l'organisation.
  </p>
</div>

<p><a class="btn btn--primary" href="dashboard">Retour à mon dashboard</a></p>

<?php page_pied(); ?>
