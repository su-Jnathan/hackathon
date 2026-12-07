<?php
/**
 * parametres.php — réglages du compte : mot de passe et session.
 *
 * Le pseudo et la photo se changent sur profil.php ;
 * ici, on touche à ce qui relève de la sécurité du compte.
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$etudiant = auth_exiger();
$moi = (int) $etudiant['id_etudiant'];

$erreur = '';
$erreurs = [];
$code = 422;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actuel = champ_mdp($_POST['mot_de_passe_actuel'] ?? null);
    $nouveau = champ_mdp($_POST['nouveau'] ?? null);
    $confirmation = champ_mdp($_POST['confirmation'] ?? null);
    $champsRefus = array_filter([
        'mot_de_passe_actuel' => champ_vide($actuel) ? 'Ce champ est obligatoire.' : '',
    ]) + mdp_erreurs($nouveau, $confirmation, 'nouveau', [$etudiant['nom'], $etudiant['prenoms'], $etudiant['email']]);

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
        $code = 403;
    } elseif (($envoiUnique = envoi_consommer($_POST['envoi'] ?? null)) === 'deja') {
        rediriger('parametres.php'); // double envoi : déjà traité
    } elseif ($envoiUnique === 'inconnu') {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
    } elseif ($champsRefus !== []) {
        $erreurs = $champsRefus;
    } elseif ($nouveau === $actuel) {
        $erreurs['nouveau'] = 'Le nouveau mot de passe est identique à l’ancien.';
    } else {
        try {
            $autorise = limite_consommer('mot-de-passe', (string) $moi, 8, 10);
            $stmt = db()->prepare('SELECT mot_de_passe FROM etudiants WHERE id_etudiant = ? LIMIT 1');
            $stmt->execute([$moi]);
            $empreinte = (string) ($stmt->fetchColumn() ?: '');

            if (!$autorise) {
                $code = 429;
                $erreur = 'Trop d’essais. Réessayez dans 10 minutes.';
            } elseif ($empreinte === '' || !password_verify($actuel, $empreinte)) {
                $erreurs['mot_de_passe_actuel'] = 'Mot de passe actuel incorrect.';
            } else {
                $stmt = db()->prepare('UPDATE etudiants SET mot_de_passe = :mdp WHERE id_etudiant = :id');
                $hachage = password_hash($nouveau, PASSWORD_DEFAULT);
                $stmt->execute([
                    ':mdp' => $hachage,
                    ':id' => $moi,
                ]);

                try {
                    liens_annuler($moi); // un lien « mot de passe oublié » encore actif ne sert plus
                } catch (PDOException $e) {
                    error_log('[parametres] liens : ' . $e->getMessage());
                }

                // Nouvel identifiant ici ; les autres sessions du compte, dont
                // l'empreinte ne correspond plus, sont fermées.
                session_regenerate_id(true);
                $_SESSION['empreinte'] = auth_empreinte($hachage);
                limite_rendre('mot-de-passe', (string) $moi);
                securite_journal('mot de passe modifié', ['compte' => $moi]);
                flash_poser('succes', 'Mot de passe modifié.');
                rediriger('parametres.php');
            }
        } catch (PDOException $e) {
            error_log('[parametres] ' . $e->getMessage());
            $code = 503;
            $erreur = 'Le mot de passe n’a pas pu être modifié.';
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

$statuts = [
    'En competition' => 'En compétition',
    'Qualifie Finale' => 'Qualifié pour la finale',
    'Elimine' => 'Éliminé',
];
$statut = $statuts[$etudiant['statut_competition']] ?? (string) $etudiant['statut_competition'];

app_entete('Paramètres', 'parametres');
app_titre('Para', 'mètres', 'Ce qui touche à la sécurité de votre compte. Pseudo et photo se changent sur la page Profil.');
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
        <dd><?= e(filiere_nom((string) $etudiant['filiere'], true)) ?>
          <span class="tete__sous">Fixée : seul un administrateur peut la changer.</span></dd>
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
    <p class="panneau__aide"><?= e(PASSWORD_AIDE) ?></p>

    <?php app_message('erreur', $erreur); ?>
    <?php app_message($flashType ?: 'succes', $flashTexte); ?>

    <form method="post" action="parametres.php" novalidate data-ux-form>
      <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
      <input type="hidden" name="envoi" value="<?= e(envoi_creer()) ?>">

      <div class="champ">
        <label for="mot_de_passe_actuel">Mot de passe actuel</label>
        <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" required
               autocomplete="current-password"<?= champ_attributs($erreurs, 'mot_de_passe_actuel') ?>>
        <?= champ_erreur($erreurs, 'mot_de_passe_actuel') ?>
      </div>

      <div class="champ">
        <label for="nouveau">Nouveau mot de passe</label>
        <input type="password" id="nouveau" name="nouveau" required
               minlength="<?= PASSWORD_MIN_LENGTH ?>" pattern="<?= e(PASSWORD_MOTIF) ?>"
               data-ux-motif="<?= e(PASSWORD_COMPOSITION) ?>" autocomplete="new-password"<?= champ_attributs($erreurs, 'nouveau') ?>>
        <?= champ_erreur($erreurs, 'nouveau') ?>
      </div>

      <div class="champ">
        <label for="confirmation">Confirmer le nouveau mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" required
               data-ux-egal="nouveau" autocomplete="new-password"<?= champ_attributs($erreurs, 'confirmation') ?>>
        <?= champ_erreur($erreurs, 'confirmation') ?>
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
  <a class="lien" href="dashboard.php">Retour au dashboard</a>
</p>

<?php
app_fin_centre();
app_pied();
