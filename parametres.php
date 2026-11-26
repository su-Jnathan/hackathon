<?php
/**
 * parametres.php — réglages du compte : mot de passe et session.
 *
 * Le pseudo, la filière et la photo se changent sur profil.php ;
 * ici, on touche à ce qui relève de la sécurité du compte.
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$etudiant = auth_exiger();
$moi = (int) $etudiant['id_etudiant'];

$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actuel = (string) ($_POST['mot_de_passe_actuel'] ?? '');
    $nouveau = (string) ($_POST['nouveau'] ?? '');
    $confirmation = (string) ($_POST['confirmation'] ?? '');

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
    } elseif ($actuel === '' || $nouveau === '') {
        $erreur = 'Renseignez votre mot de passe actuel et le nouveau.';
    } elseif (mb_strlen($nouveau) < AUTH_MDP_MIN) {
        $erreur = 'Le nouveau mot de passe doit contenir au moins ' . AUTH_MDP_MIN . ' caractères.';
    } elseif ($nouveau !== $confirmation) {
        $erreur = 'Les deux nouveaux mots de passe ne sont pas identiques.';
    } elseif ($nouveau === $actuel) {
        $erreur = 'Le nouveau mot de passe est identique à l’ancien.';
    } else {
        try {
            $stmt = db()->prepare('SELECT mot_de_passe FROM etudiants WHERE id_etudiant = ? LIMIT 1');
            $stmt->execute([$moi]);
            $empreinte = (string) ($stmt->fetchColumn() ?: '');

            if ($empreinte === '' || !password_verify($actuel, $empreinte)) {
                $erreur = 'Mot de passe actuel incorrect.';
            } else {
                $stmt = db()->prepare('UPDATE etudiants SET mot_de_passe = :mdp WHERE id_etudiant = :id');
                $stmt->execute([
                    ':mdp' => password_hash($nouveau, PASSWORD_DEFAULT),
                    ':id' => $moi,
                ]);

                // Nouvel identifiant de session : un éventuel vol de session
                // précédent ne sert plus à rien.
                session_regenerate_id(true);
                $succes = 'Mot de passe modifié.';
            }
        } catch (PDOException $e) {
            error_log('[parametres] ' . $e->getMessage());
            $erreur = 'Le mot de passe n’a pas pu être modifié.';
        }
    }
}

$statuts = [
    'En competition' => 'En compétition',
    'Qualifie Finale' => 'Qualifié pour la finale',
    'Elimine' => 'Éliminé',
];
$statut = $statuts[$etudiant['statut_competition']] ?? (string) $etudiant['statut_competition'];

app_entete('Paramètres', 'parametres');
app_titre('Para', 'mètres', 'Ce qui touche à la sécurité de votre compte. Pseudo, filière et photo se changent sur la page Profil.');
?>


<div class="duo">

  <!-- ===== Informations du compte ===== -->
  <section class="panneau">
    <h2 class="panneau__titre">Mon compte</h2>
    <p class="panneau__aide">Informations fournies à l'inscription.</p>

    <dl class="fiche">
      <div>
        <dt>Nom et prénoms</dt>
        <dd><?= e($etudiant['prenoms'] . ' ' . $etudiant['nom']) ?></dd>
      </div>
      <div>
        <dt>Pseudo</dt>
        <dd><?= e(profil_nom($etudiant)) ?></dd>
      </div>
      <div>
        <dt>Adresse e-mail</dt>
        <dd><?= e($etudiant['email']) ?></dd>
      </div>
      <div>
        <dt>Filière</dt>
        <dd><?= e($etudiant['filiere']) ?></dd>
      </div>
      <div>
        <dt>Statut</dt>
        <dd><?= e($statut) ?></dd>
      </div>
    </dl>

    <p class="panneau__pied">
      Nom, prénoms et adresse e-mail ne sont pas modifiables : contactez l'organisation
      du hackathon pour les corriger.
    </p>
  </section>

  <!-- ===== Mot de passe ===== -->
  <section class="panneau">
    <h2 class="panneau__titre">Changer mon mot de passe</h2>
    <p class="panneau__aide"><?= AUTH_MDP_MIN ?> caractères minimum.</p>

    <?php app_message('erreur', $erreur); ?>
    <?php app_message('succes', $succes); ?>

    <form method="post" action="parametres.php" novalidate>
      <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">

      <div class="champ">
        <label for="mot_de_passe_actuel">Mot de passe actuel</label>
        <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" required
               autocomplete="current-password">
      </div>

      <div class="champ">
        <label for="nouveau">Nouveau mot de passe</label>
        <input type="password" id="nouveau" name="nouveau" required
               minlength="<?= AUTH_MDP_MIN ?>" autocomplete="new-password">
      </div>

      <div class="champ">
        <label for="confirmation">Confirmer le nouveau mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" required
               minlength="<?= AUTH_MDP_MIN ?>" autocomplete="new-password">
      </div>

      <div class="actions">
        <button class="btn btn--plein" type="submit">Enregistrer</button>
      </div>
    </form>

    <p class="panneau__pied">
      <a href="deconnexion.php">Me déconnecter de cette session</a>
    </p>
  </section>
</div>

<p class="panneau__pied" style="border:0">
  <a class="lien" href="dashboard.php">← Retour au dashboard</a>
</p>

<?php
app_fin_centre();
app_pied();
