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
$valeurs = ['nom' => '', 'prenoms' => '', 'email' => '', 'filiere' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs['nom']     = trim((string) ($_POST['nom'] ?? ''));
    $valeurs['prenoms'] = trim((string) ($_POST['prenoms'] ?? ''));
    $valeurs['email']   = trim((string) ($_POST['email'] ?? ''));
    $valeurs['filiere'] = (string) ($_POST['filiere'] ?? '');
    $motDePasse         = (string) ($_POST['mot_de_passe'] ?? '');
    $confirmation       = (string) ($_POST['confirmation'] ?? '');

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
    } elseif ($valeurs['nom'] === '' || $valeurs['prenoms'] === '') {
        $erreur = 'Le nom et les prénoms sont obligatoires.';
    } elseif (mb_strlen($valeurs['nom']) > 50 || mb_strlen($valeurs['prenoms']) > 100) {
        $erreur = 'Le nom ou les prénoms sont trop longs.';
    } elseif (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($valeurs['email']) > 100) {
        $erreur = 'Cette adresse e-mail n’est pas valide.';
    } elseif (!in_array($valeurs['filiere'], FILIERES, true)) {
        $erreur = 'Choisissez votre filière dans la liste.';
    } elseif (mb_strlen($motDePasse) < AUTH_MDP_MIN) {
        $erreur = 'Le mot de passe doit contenir au moins ' . AUTH_MDP_MIN . ' caractères.';
    } elseif ($motDePasse !== $confirmation) {
        $erreur = 'Les deux mots de passe ne sont pas identiques.';
    } else {
        try {
            $stmt = db()->prepare(
                'INSERT INTO etudiants (nom, prenoms, email, mot_de_passe, filiere)
                 VALUES (:nom, :prenoms, :email, :mdp, :filiere)'
            );
            $stmt->execute([
                ':nom'     => $valeurs['nom'],
                ':prenoms' => $valeurs['prenoms'],
                ':email'   => mb_strtolower($valeurs['email']),
                ':mdp'     => password_hash($motDePasse, PASSWORD_DEFAULT),
                ':filiere' => $valeurs['filiere'],
            ]);

            auth_connecter((int) db()->lastInsertId());
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $erreur = 'Un compte existe déjà avec cette adresse e-mail.';
            } else {
                error_log('[inscription] ' . $e->getMessage());
                $erreur = 'La base de données n’est pas accessible. Avez-vous importé db/schema.sql ?';
            }
        }
    }
}

page_entete('Inscription', 'Créez votre compte pour participer aux épreuves du Hackathon UIYA.');
?>

<div class="page__head">
  <p class="page__kicker">Candidat</p>
  <h1 class="page__title">Créer mon <em>compte</em></h1>
  <p class="page__lead">
    Un seul compte par étudiant : c'est lui qui porte vos points sur les quatre épreuves
    et qui vous place au classement général.
  </p>
</div>

<section class="panel panel--form">
  <h2 class="panel__title">Inscription</h2>
  <p class="panel__hint">Tous les champs sont obligatoires.</p>

  <?php page_message('erreur', $erreur); ?>

  <form method="post" action="inscription.php" novalidate>
    <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">

    <div class="form__grid">
      <div class="champ">
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" maxlength="50" required
               autocomplete="family-name" value="<?= e($valeurs['nom']) ?>">
      </div>

      <div class="champ">
        <label for="prenoms">Prénoms</label>
        <input type="text" id="prenoms" name="prenoms" maxlength="100" required
               autocomplete="given-name" value="<?= e($valeurs['prenoms']) ?>">
      </div>

      <div class="champ champ--large">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" maxlength="100" required
               autocomplete="email" placeholder="prenom.nom@uiya.ci" value="<?= e($valeurs['email']) ?>">
      </div>

      <div class="champ champ--large">
        <label for="filiere">Filière</label>
        <select id="filiere" name="filiere" required>
          <option value="">— Choisir —</option>
          <?php foreach (FILIERES as $filiere): ?>
            <option value="<?= e($filiere) ?>"<?= $valeurs['filiere'] === $filiere ? ' selected' : '' ?>>
              <?= e($filiere) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="champ">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required
               minlength="<?= AUTH_MDP_MIN ?>" autocomplete="new-password">
        <span class="champ__aide"><?= AUTH_MDP_MIN ?> caractères minimum.</span>
      </div>

      <div class="champ">
        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" required
               minlength="<?= AUTH_MDP_MIN ?>" autocomplete="new-password">
      </div>
    </div>

    <div class="form__actions">
      <button class="btn btn--primary" type="submit">Créer mon compte</button>
    </div>
  </form>

  <p class="panel__foot">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
</section>

<?php page_pied(); ?>
