<?php
/**
 * reinitialisation.php — choix d'un nouveau mot de passe avec un lien à usage unique.
 *
 * Ouvrir la page ne consomme pas le lien (aperçus des messageries) : seul
 * l'enregistrement du nouveau mot de passe le fait.
 */

declare(strict_types=1);

// Lien reçu par message : il doit s'ouvrir tel quel, espace ou pas.
const ESPACE_LIBRE = true;

require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/demandes.php';

auth_session();

// Le lien est dans l'adresse : ni cache, ni fuite vers un autre site.
header('Cache-Control: no-store, max-age=0');
header('Referrer-Policy: same-origin');

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$lien = ($post ? $_POST : $_GET)['lien'] ?? '';
$lien = is_string($lien) ? $lien : '';

$erreur = '';
$erreurs = [];
$code = 422;
$utilisable = false;

try {
    ['erreur' => $erreur, 'demande' => $demande] = lien_verifier($lien);
    $utilisable = $demande !== null;
    if (!$utilisable) {
        $code = 410;
    } elseif ($post && !auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
        $code = 403;
    } elseif ($post) {
        $nouveau = champ_mdp($_POST['nouveau'] ?? null);
        $erreurs = mdp_erreurs(
            $nouveau,
            champ_mdp($_POST['confirmation'] ?? null),
            'nouveau',
            [$demande['nom'], $demande['prenoms'], $demande['email']]
        );

        if ($erreurs === []) {
            // Le lien est contrôlé une seconde fois, ligne verrouillée.
            $erreur = lien_consommer($lien, $nouveau);
            if ($erreur === '') {
                try {
                    // Le titulaire peut se connecter tout de suite, même après plusieurs essais ratés.
                    limite_rendre('connexion', mb_strtolower((string) $demande['email']) . '|' . securite_ip());
                } catch (PDOException $e) {
                    error_log('[reinitialisation] ' . $e->getMessage());
                }
                flash_poser('succes', 'Mot de passe modifié. Vous pouvez vous connecter.');
                rediriger(espace_url(strtolower((string) $demande['filiere']), 'connexion'));
            }
            $utilisable = false;
            $code = 410;
        }
    }
} catch (PDOException $e) {
    error_log('[reinitialisation] ' . $e->getMessage());
    $code = 503;
    $erreur = 'Le service est momentanément indisponible. Réessayez plus tard.';
}

if ($erreurs !== []) {
    $erreur = 'Corrigez les champs signalés ci-dessous.';
}
if ($erreur !== '') {
    http_response_code($code);
}

page_entete('Nouveau mot de passe');
?>

<div class="page__head">
  <p class="page__kicker">Espace candidat</p>
  <h1 class="page__title">Nouveau <em>mot de passe</em></h1>
</div>

<section class="panel panel--form">
  <h2 class="panel__title">Réinitialisation</h2>

  <?php page_message('erreur', $erreur); ?>

  <?php if ($utilisable): ?>
  <p class="panel__hint">Vos sessions ouvertes seront fermées sur tous vos appareils.</p>

  <form method="post" action="reinitialisation.php" novalidate data-ux-form>
    <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
    <input type="hidden" name="lien" value="<?= e($lien) ?>">

    <div class="champ">
      <label for="nouveau">Nouveau mot de passe</label>
      <input type="password" id="nouveau" name="nouveau" required
             minlength="<?= PASSWORD_MIN_LENGTH ?>" pattern="<?= e(PASSWORD_MOTIF) ?>"
               data-ux-motif="<?= e(PASSWORD_COMPOSITION) ?>" autocomplete="new-password"<?= champ_attributs($erreurs, 'nouveau', 'nouveau-aide') ?>>
      <?= champ_erreur($erreurs, 'nouveau') ?>
      <span class="champ__aide" id="nouveau-aide"><?= e(PASSWORD_AIDE) ?></span>
    </div>

    <div class="champ">
      <label for="confirmation">Confirmer le nouveau mot de passe</label>
      <input type="password" id="confirmation" name="confirmation" required
             data-ux-egal="nouveau" autocomplete="new-password"<?= champ_attributs($erreurs, 'confirmation') ?>>
      <?= champ_erreur($erreurs, 'confirmation') ?>
    </div>

    <div class="form__actions">
      <button class="btn btn--primary" type="submit">Enregistrer</button>
    </div>
  </form>
  <?php else: ?>
  <p class="panel__foot"><a href="mot-de-passe-oublie.php">Faire une nouvelle demande</a></p>
  <?php endif; ?>
</section>

<?php page_pied(); ?>
