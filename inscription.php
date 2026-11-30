<?php
/**
 * inscription.php — création d'un compte étudiant.
 *
 * Un compte = un candidat au classement. Le mot de passe n'est jamais
 * stocké en clair : seule son empreinte password_hash() est enregistrée.
 */

declare(strict_types=1);

require __DIR__ . '/includes/layout.php';

auth_session();

// Déjà connecté : inutile de s'inscrire deux fois.
if (auth_id() !== null) {
    header('Location: dashboard.php');
    exit;
}

$erreur = '';
$erreurs = [];
$code = 422;
$valeurs = ['nom' => '', 'prenoms' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs['nom']     = trim((string) ($_POST['nom'] ?? ''));
    $valeurs['prenoms'] = trim((string) ($_POST['prenoms'] ?? ''));
    $valeurs['email']   = trim((string) ($_POST['email'] ?? ''));
    $motDePasse         = (string) ($_POST['mot_de_passe'] ?? '');
    $confirmation       = (string) ($_POST['confirmation'] ?? '');

    // Chaque champ a son message, affiché juste en dessous.
    if ($valeurs['nom'] === '') {
        $erreurs['nom'] = 'Ce champ est obligatoire.';
    } elseif (mb_strlen($valeurs['nom']) > 50) {
        $erreurs['nom'] = '50 caractères maximum.';
    }
    if ($valeurs['prenoms'] === '') {
        $erreurs['prenoms'] = 'Ce champ est obligatoire.';
    } elseif (mb_strlen($valeurs['prenoms']) > 100) {
        $erreurs['prenoms'] = '100 caractères maximum.';
    }
    if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($valeurs['email']) > 100) {
        $erreurs['email'] = 'Cette adresse e-mail n’est pas valide.';
    }
    $refus = mdp_refus($motDePasse, AUTH_MDP_MIN, [$valeurs['nom'], $valeurs['prenoms'], $valeurs['email']]);
    if ($refus !== '') {
        $erreurs['mot_de_passe'] = $refus;
    } elseif ($motDePasse !== $confirmation) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
        $erreurs = [];
        $code = 403;
    } elseif ($erreurs !== []) {
        $erreur = 'Corrigez les champs signalés ci-dessous.';
    } else {
        try {
            if (!limite_consommer('inscription', securite_ip(), 100, 60)) {
                throw new RuntimeException('Trop d’inscriptions depuis cette connexion. Réessayez plus tard.');
            }

            $stmt = db()->prepare(
                'INSERT INTO etudiants (nom, prenoms, email, mot_de_passe, filiere)
                 VALUES (:nom, :prenoms, :email, :mdp, :filiere)'
            );
            $stmt->execute([
                ':nom'     => $valeurs['nom'],
                ':prenoms' => $valeurs['prenoms'],
                ':email'   => mb_strtolower($valeurs['email']),
                ':mdp'     => password_hash($motDePasse, PASSWORD_DEFAULT),
                ':filiere' => FILIERE,
            ]);

            auth_connecter((int) db()->lastInsertId());
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $erreur = 'Corrigez les champs signalés ci-dessous.';
                $erreurs['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
            } else {
                error_log('[inscription] ' . $e->getMessage());
                $code = 503;
                $erreur = 'Le service est momentanément indisponible. Réessayez plus tard.';
            }
        } catch (RuntimeException $e) {
            $code = 429;
            $erreur = $e->getMessage();
        }
    }
}

if ($erreur !== '') {
    http_response_code($code);
}

page_entete('Inscription', 'Créez votre compte pour participer aux épreuves du Hackathon UIYA.');
?>

<div class="page__head">
  <p class="page__kicker">Candidat</p>
  <h1 class="page__title">Créer mon <em>compte</em></h1>
  <p class="page__lead">
    Un seul compte par étudiant : c'est lui qui porte vos points sur les cinq épreuves
    et qui vous place au classement général.
  </p>
</div>

<section class="panel panel--form">
  <h2 class="panel__title">Inscription</h2>
  <p class="panel__hint">Tous les champs sont obligatoires.</p>

  <?php page_message('erreur', $erreur); ?>

  <form method="post" action="inscription.php" novalidate data-ux-form>
    <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">

    <div class="form__grid">
      <div class="champ">
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" maxlength="50" required
               autocomplete="family-name" value="<?= e($valeurs['nom']) ?>"<?= champ_attributs($erreurs, 'nom') ?>>
        <?= champ_erreur($erreurs, 'nom') ?>
      </div>

      <div class="champ">
        <label for="prenoms">Prénoms</label>
        <input type="text" id="prenoms" name="prenoms" maxlength="100" required
               autocomplete="given-name" value="<?= e($valeurs['prenoms']) ?>"<?= champ_attributs($erreurs, 'prenoms') ?>>
        <?= champ_erreur($erreurs, 'prenoms') ?>
      </div>

      <div class="champ champ--large">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" maxlength="100" required
               autocomplete="email" placeholder="prenom.nom@uiya.ci" value="<?= e($valeurs['email']) ?>"<?= champ_attributs($erreurs, 'email') ?>>
        <?= champ_erreur($erreurs, 'email') ?>
      </div>

      <div class="champ">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required
               minlength="<?= AUTH_MDP_MIN ?>" autocomplete="new-password"<?= champ_attributs($erreurs, 'mot_de_passe', 'mdp-aide') ?>>
        <?= champ_erreur($erreurs, 'mot_de_passe') ?>
        <span class="champ__aide" id="mdp-aide"><?= AUTH_MDP_MIN ?> caractères minimum.</span>
      </div>

      <div class="champ">
        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" required
               data-ux-egal="mot_de_passe" autocomplete="new-password"<?= champ_attributs($erreurs, 'confirmation') ?>>
        <?= champ_erreur($erreurs, 'confirmation') ?>
      </div>
    </div>

    <div class="form__actions">
      <button class="btn btn--primary" type="submit">Créer mon compte</button>
    </div>
  </form>

  <p class="panel__foot">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
</section>

<?php page_pied(); ?>
