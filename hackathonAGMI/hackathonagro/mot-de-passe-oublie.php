<?php
/**
 * mot-de-passe-oublie.php — demande de réinitialisation, transmise à l'admin.
 *
 * La réponse est la même que le compte existe ou non.
 */

declare(strict_types=1);

require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/demandes.php';

auth_session();

$erreur = '';
$erreurs = [];
$code = 422;
$identifiant = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debut = microtime(true);
    $identifiant = champ_texte($_POST['identifiant'] ?? null);

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
        $code = 403;
    } elseif ($identifiant === '') {
        $erreurs['identifiant'] = 'Ce champ est obligatoire.';
    } elseif (mb_strlen($identifiant) > EMAIL_MAX) {
        $erreurs['identifiant'] = EMAIL_MAX . ' caractères maximum.';
    } elseif (str_contains($identifiant, '@')) {
        $erreurs = array_filter(['identifiant' => email_refus($identifiant)]);
    }

    if ($erreur === '' && $erreurs === []) {
        try {
            if (!limite_consommer('mdp-oublie', securite_ip(), DEMANDES_MAX_PAR_IP, 60)) {
                $erreur = 'Trop de demandes depuis cette connexion. Réessayez plus tard.';
                $code = 429;
            } else {
                demande_creer($identifiant);

                // Durée plancher : le temps de réponse ne trahit pas l'existence du compte.
                usleep((int) max(0, 400000 - (microtime(true) - $debut) * 1000000));
                flash_poser('succes', 'Si ce compte existe, votre demande a été transmise à l’administrateur.');
                rediriger('mot-de-passe-oublie.php');
            }
        } catch (PDOException $e) {
            error_log('[mot-de-passe-oublie] ' . $e->getMessage());
            $code = 503;
            $erreur = 'Le service est momentanément indisponible. Réessayez plus tard.';
        }
    }
}

if ($erreurs !== []) {
    $erreur = 'Corrigez les champs signalés ci-dessous.';
}
if ($erreur !== '') {
    http_response_code($code);
}
[$flashType, $flashTexte] = flash_prendre();

page_entete('Mot de passe oublié', 'Demandez la réinitialisation de votre mot de passe.');
?>

<div class="page__head">
  <p class="page__kicker">Espace candidat</p>
  <h1 class="page__title">Mot de passe <em>oublié</em></h1>
  <p class="page__lead">
    Un administrateur vérifiera votre identité, puis vous transmettra un lien
    pour choisir un nouveau mot de passe.
  </p>
</div>

<section class="panel panel--form">
  <h2 class="panel__title">Ma demande</h2>
  <p class="panel__hint">Avec l'adresse e-mail ou le pseudo de votre compte.</p>

  <?php page_message('erreur', $erreur); ?>
  <?php page_message($flashType ?: 'succes', $flashTexte); ?>

  <form method="post" action="mot-de-passe-oublie.php" novalidate data-ux-form>
    <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">

    <div class="champ">
      <label for="identifiant">Adresse e-mail ou pseudo</label>
      <input type="text" id="identifiant" name="identifiant" maxlength="<?= EMAIL_MAX ?>" required
             autocomplete="username" value="<?= e($identifiant) ?>"<?= champ_attributs($erreurs, 'identifiant') ?>>
      <?= champ_erreur($erreurs, 'identifiant') ?>
    </div>

    <div class="form__actions">
      <button class="btn btn--primary" type="submit">Envoyer ma demande</button>
    </div>
  </form>

  <p class="panel__foot"><a href="connexion.php">Retour à la connexion</a></p>
</section>

<?php page_pied(); ?>
