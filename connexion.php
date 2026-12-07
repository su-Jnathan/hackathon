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

$suite = $_GET['suite'] ?? ($_POST['suite'] ?? null);
$suite = auth_suite_sure(is_string($suite) ? $suite : null);

// Déjà connecté : on repart directement vers la page demandée.
if (auth_id() !== null) {
    header('Location: ' . $suite);
    exit;
}

$erreur = '';
$erreurs = [];
$code = 422;
$email = '';
$autreFiliere = '';   // compte valide, mais d'une autre filière
$filiere = filiere_courante() ?? 'igl';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = champ_texte($_POST['email'] ?? null);
    $motDePasse = champ_mdp($_POST['mot_de_passe'] ?? null);
    $erreurs = array_filter([
        'email' => email_refus($email),
        'mot_de_passe' => champ_vide($motDePasse) ? 'Ce champ est obligatoire.' : '',
    ]);

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
        $erreurs = [];
        $code = 403;
    } elseif ($erreurs !== []) {
        $erreur = 'Corrigez les champs signalés ci-dessous.';
    } else {
        try {
            $ip = securite_ip();
            $essai = mb_strtolower($email) . '|' . $ip;
            $autorise = limite_consommer('connexion', $essai, 8, 10)
                && limite_consommer('connexion-ip', $ip, 100, 10);

            $stmt = db()->prepare(
                'SELECT id_etudiant, mot_de_passe, statut_competition, banni, filiere
                 FROM etudiants WHERE email = ? LIMIT 1'
            );
            $stmt->execute([mb_strtolower($email)]);
            $etudiant = $stmt->fetch();

            if (!$autorise) {
                $erreur = 'Trop d’essais. Réessayez dans 10 minutes.';
                $code = 429;
            } elseif (!$etudiant || $etudiant['mot_de_passe'] === '') {
                password_hash($motDePasse, PASSWORD_DEFAULT); // même durée que pour un compte existant
                $erreur = 'Identifiants incorrects';
            } elseif (
                !password_verify($motDePasse, (string) $etudiant['mot_de_passe'])
                || (int) $etudiant['banni'] === 1
                || $etudiant['statut_competition'] === 'Elimine'
            ) {
                // Message volontairement identique dans tous les cas : il ne dit ni
                // si l'adresse existe, ni si le compte est suspendu ou éliminé.
                $erreur = 'Identifiants incorrects';
            } elseif (strtolower((string) $etudiant['filiere']) !== $filiere) {
                // Dit seulement APRÈS le bon mot de passe : la filière d'une
                // adresse e-mail ne se devine pas sans le mot de passe.
                $autreFiliere = strtolower((string) $etudiant['filiere']);
                $erreur = 'Ce compte appartient à la filière ' . filiere_nom($autreFiliere) . '.';
                $code = 409;
            } else {
                limite_rendre('connexion', $essai);
                limite_rendre('connexion-ip', $ip, false);
                auth_connecter((int) $etudiant['id_etudiant']);
                header('Location: ' . $suite);
                exit;
            }
        } catch (PDOException $e) {
            error_log('[connexion] ' . $e->getMessage());
            $code = 503;
            $erreur = 'Le service est momentanément indisponible. Réessayez plus tard.';
        }
    }
}

if ($erreur !== '') {
    http_response_code($code);
}
[$flashType, $flashTexte] = flash_prendre();

page_entete('Connexion', 'Connectez-vous à l’espace ' . filiere_nom($filiere) . ' du Hackathon UIYA.', ['css/auth.css'], 'auth');
?>

<?php page_phenix(); ?>

<div class="auth__form">
<div class="page__head">
  <h1 class="page__title">Connexion <em><?= e(filiere_nom($filiere)) ?></em></h1>
  <p class="page__lead">Chaque jeu ne peut être joué qu'une seule fois : votre score est définitif.</p>
</div>

<section class="panel panel--form">
  <div class="auth__info">
    <p class="panel__hint">Avec l'adresse e-mail utilisée lors de l'inscription.</p>
    <?php page_message('erreur', $erreur, $autreFiliere !== '' ? espace_url($autreFiliere, 'connexion') : '', 'Aller à l’espace ' . filiere_nom($autreFiliere ?: $filiere) ); ?>
    <?php page_message($flashType ?: 'succes', $flashTexte); ?>
  </div>

  <form method="post" action="connexion.php" novalidate data-ux-form>
    <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
    <input type="hidden" name="suite" value="<?= e($suite) ?>">

    <div class="champ">
      <label for="email">Adresse e-mail</label>
      <input type="email" id="email" name="email" maxlength="<?= EMAIL_MAX ?>" required
             pattern="<?= e(EMAIL_MOTIF) ?>" data-ux-motif="Cette adresse e-mail n’est pas valide."
             autocomplete="email" placeholder="prenom.nom@uiya.ci" value="<?= e($email) ?>"<?= champ_attributs($erreurs, 'email') ?>>
      <?= champ_erreur($erreurs, 'email') ?>
    </div>

    <div class="champ">
      <label for="mot_de_passe">Mot de passe</label>
      <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password"<?= champ_attributs($erreurs, 'mot_de_passe') ?>>
      <?= champ_erreur($erreurs, 'mot_de_passe') ?>
    </div>

    <div class="form__actions">
      <button class="btn btn--primary" type="submit">Me connecter</button>
    </div>
    <div class="form__actions">
      <a class="btn btn--ghost" href="mot-de-passe-oublie.php">J'ai oublié mon mot de passe</a>
    </div>
  </form>

  <p class="panel__foot">Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
</section>

</div>

<?php page_pied([], false); ?>
