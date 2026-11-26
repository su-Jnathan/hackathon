<?php
/**
 * connexion.php — ouverture de session d'un étudiant.
 *
 * C'est le point d'entrée des quatre jeux : sans session, aucune épreuve
 * n'est jouable et aucun score ne peut être rattaché à un candidat.
 */

declare(strict_types=1);

require __DIR__ . '/includes/layout.php';

auth_session();

$suite = auth_suite_sure($_GET['suite'] ?? ($_POST['suite'] ?? null));

// Déjà connecté : on repart directement vers la page demandée.
if (auth_id() !== null) {
    header('Location: ' . $suite);
    exit;
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim((string) ($_POST['email'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
    } elseif ($email === '' || $motDePasse === '') {
        $erreur = 'Renseignez votre e-mail et votre mot de passe.';
    } else {
        try {
            $stmt = db()->prepare(
                'SELECT id_etudiant, mot_de_passe, statut_competition, banni
                 FROM etudiants WHERE email = ? LIMIT 1'
            );
            $stmt->execute([mb_strtolower($email)]);
            $etudiant = $stmt->fetch();

            if (!$etudiant || $etudiant['mot_de_passe'] === '') {
                // Message volontairement identique dans les deux cas :
                // il ne dit pas si l'adresse existe ou non.
                $erreur = 'E-mail ou mot de passe incorrect.';
            } elseif (!password_verify($motDePasse, (string) $etudiant['mot_de_passe'])) {
                $erreur = 'E-mail ou mot de passe incorrect.';
            } elseif ((int) $etudiant['banni'] === 1) {
                $erreur = 'Ce compte a été suspendu par l’organisation du hackathon.';
            } elseif ($etudiant['statut_competition'] === 'Elimine') {
                $erreur = 'Ce compte est éliminé de la compétition.';
            } else {
                auth_connecter((int) $etudiant['id_etudiant']);
                header('Location: ' . $suite);
                exit;
            }
        } catch (PDOException $e) {
            error_log('[connexion] ' . $e->getMessage());
            $erreur = 'La base de données n’est pas accessible. Avez-vous importé db/schema.sql ?';
        }
    }
}

page_entete('Connexion', 'Connectez-vous pour jouer aux épreuves du Hackathon UIYA.');
?>

<div class="page__head">
  <p class="page__kicker">Espace candidat</p>
  <h1 class="page__title">Se <em>connecter</em></h1>
  <p class="page__lead">
    Identifiez-vous pour lancer une épreuve. Chaque jeu ne peut être joué
    qu'une seule fois : votre score est définitif.
  </p>
</div>

<section class="panel panel--form">
  <h2 class="panel__title">Connexion</h2>
  <p class="panel__hint">Avec l'adresse e-mail utilisée lors de l'inscription.</p>

  <?php page_message('erreur', $erreur); ?>

  <form method="post" action="connexion.php" novalidate>
    <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
    <input type="hidden" name="suite" value="<?= e($suite) ?>">

    <div class="champ">
      <label for="email">Adresse e-mail</label>
      <input type="email" id="email" name="email" maxlength="100" required
             autocomplete="email" placeholder="prenom.nom@uiya.ci" value="<?= e($email) ?>">
    </div>

    <div class="champ">
      <label for="mot_de_passe">Mot de passe</label>
      <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password">
    </div>

    <div class="form__actions">
      <button class="btn btn--primary" type="submit">Me connecter</button>
    </div>
  </form>

  <p class="panel__foot">Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
</section>

<?php page_pied(); ?>
