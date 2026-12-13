<?php
/**
 * reglement.php — règlement de l'épreuve et transparence sur la surveillance.
 *
 * Avant sa première épreuve, le joueur lit ce qui est surveillé et coche
 * « J'ai lu et j'accepte ». Sans cela, la page d'un jeu le renvoie ici
 * (auth_exiger()) et les API des jeux refusent la partie
 * (auth_bloquer_partie()).
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$etudiant = auth_exiger();
$moi = (int) $etudiant['id_etudiant'];

$suite = auth_suite_sure(is_string($_GET['suite'] ?? null) ? $_GET['suite'] : (is_string($_POST['suite'] ?? null) ? $_POST['suite'] : null), 'jeux.php');
$accepte = ($etudiant['reglement_accepte_le'] ?? null) !== null;
$admin = ($etudiant['role'] ?? 'joueur') === 'admin';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de le renvoyer.';
    } elseif (($_POST['accepte'] ?? '') !== '1') {
        $erreur = 'Cochez « J’ai lu et j’accepte » pour commencer l’épreuve.';
    } elseif ($admin) {
        rediriger($suite);
    } else {
        try {
            if (!$accepte) {
                db()->prepare('UPDATE etudiants SET reglement_accepte_le = UTC_TIMESTAMP() WHERE id_etudiant = ?')->execute([$moi]);
                surveillance_enregistrer($moi, 'reglement_accepte');
            }
            rediriger($suite);
        } catch (PDOException $e) {
            error_log('[reglement] ' . $e->getMessage());
            $erreur = 'L’enregistrement a échoué. Réessayez dans un instant.';
        }
    }
}

app_entete('Règlement de l’épreuve', '', ['css/surveillance.css']);
app_titre('Règlement de', 'l’épreuve', 'À lire avant de lancer ta première épreuve : 24 heures, en solo, dans le silence.');
app_message('erreur', $erreur);
?>

  <section class="panneau reglement">
    <h2 class="panneau__titre">Le déroulement</h2>
    <ul class="reglement__liste">
      <li>Chaque épreuve se joue <strong>seul</strong>, une seule fois : le score part au classement dès la fin de la partie.</li>
      <li>Aucune aide extérieure : ni camarade, ni autre site, ni outil d’intelligence artificielle.</li>
      <li>Reste sur la page de l’épreuve jusqu’à la fin de la partie.</li>
    </ul>
  </section>

  <section class="panneau reglement">
    <h2 class="panneau__titre">Ton activité est surveillée</h2>
    <p class="panneau__aide"><strong>Pendant l'épreuve, les sorties de page, copier-coller et autres actions suspectes sont enregistrés et transmis à l'organisateur.</strong></p>
    <p class="panneau__aide">Pendant les jeux, END, l’assistante de surveillance, relève :</p>
    <ul class="reglement__liste">
      <li>les changements d’onglet ou de fenêtre, et la durée de chaque absence ;</li>
      <li>la sortie du plein écran, le copier-coller, le clic droit, l’ouverture des outils de développement, une fenêtre fortement redimensionnée ;</li>
      <li>un deuxième onglet de la plateforme ouvert pendant une épreuve ;</li>
      <li>un rythme de réponses anormal après une longue inactivité ;</li>
      <li>ton adresse IP et ton appareil (navigateur, langue, taille d’écran, fuseau horaire) ;</li>
      <li>une connexion simultanée à ton compte depuis un autre appareil : l’ancienne session est alors fermée.</li>
    </ul>
    <p class="reglement__note">
      Ces signaux ne déclenchent <strong>aucune sanction automatique</strong> : ils sont transmis à
      l’organisation, qui examine chaque cas et décide. Les données de surveillance sont
      <strong>supprimées après la fin du hackathon et la publication des résultats</strong>.
    </p>
  </section>

  <section class="panneau reglement">
    <?php if ($accepte && !$admin): ?>
      <p class="reglement__note">
        Règlement accepté le <?= e(gmdate('d/m/Y à H:i', (int) strtotime((string) $etudiant['reglement_accepte_le'] . ' UTC'))) ?> (heure UTC).
      </p>
      <div class="actions">
        <a class="btn btn--plein" href="<?= e($suite) ?>">Continuer</a>
      </div>
    <?php else: ?>
      <form method="post" action="reglement.php">
        <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
        <input type="hidden" name="suite" value="<?= e($suite) ?>">
        <label class="case reglement__case">
          <input type="checkbox" name="accepte" value="1" required>
          <span>J’ai lu et j’accepte le règlement et la surveillance de mon activité pendant l’épreuve.</span>
        </label>
        <div class="actions">
          <button class="btn btn--plein" type="submit">Commencer l’épreuve</button>
          <a class="btn" href="dashboard.php">Plus tard</a>
        </div>
      </form>
    <?php endif; ?>
  </section>

<?php
app_fin_centre();
app_pied();
