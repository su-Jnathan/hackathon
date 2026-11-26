<?php
/**
 * admin.php — supervision de la compétition, réservée aux administrateurs.
 *
 * L'organisation y voit tous les comptes, leur score épreuve par épreuve,
 * leur rang, qui est connecté en ce moment, et peut suspendre ou réintégrer
 * un joueur. Le tableau se met à jour tout seul toutes les 5 secondes.
 *
 * Pour nommer un administrateur :
 *     UPDATE etudiants SET role = 'admin' WHERE email = 'vous@uiya.ci';
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/admin.php';

$admin = auth_exiger_admin();
$moi = (int) $admin['id_etudiant'];

$erreur = '';
$succes = '';

/* ============================================================
   SUSPENSION ET RÉINTÉGRATION
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $cible = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de recommencer.';
    } elseif (!in_array($action, ['bannir', 'reintegrer'], true) || !$cible) {
        $erreur = 'Action inconnue.';
    } elseif ($cible === $moi) {
        $erreur = 'Vous ne pouvez pas suspendre votre propre compte.';
    } else {
        try {
            $stmt = db()->prepare('SELECT nom, prenoms, pseudo, role FROM etudiants WHERE id_etudiant = ? LIMIT 1');
            $stmt->execute([$cible]);
            $joueur = $stmt->fetch();

            if (!$joueur) {
                $erreur = 'Ce compte n’existe plus.';
            } elseif ($joueur['role'] === 'admin') {
                $erreur = 'Un compte administrateur ne peut pas être suspendu depuis cette page.';
            } else {
                $bannir = $action === 'bannir';
                $stmt = db()->prepare(
                    'UPDATE etudiants SET banni = :banni, banni_le = :date WHERE id_etudiant = :id'
                );
                $stmt->execute([
                    ':banni' => $bannir ? 1 : 0,
                    ':date' => $bannir ? gmdate('Y-m-d H:i:s') : null,
                    ':id' => $cible,
                ]);

                $succes = profil_nom($joueur) . ($bannir
                    ? ' a été suspendu : son compte est déconnecté et retiré du classement.'
                    : ' est réintégré dans la compétition.');
            }
        } catch (PDOException $e) {
            error_log('[admin] ' . $e->getMessage());
            $erreur = 'L’opération a échoué.';
        }
    }
}

/* ============================================================
   DONNÉES
   ============================================================ */
$donnees = [
    'jeux' => [],
    'joueurs' => [],
    'stats' => ['joueurs' => 0, 'en_ligne' => 0, 'bannis' => 0, 'admins' => 0, 'parties' => 0],
    'horodatage' => gmdate('H:i:s'),
];

try {
    $donnees = admin_donnees($moi);
} catch (PDOException $e) {
    error_log('[admin] ' . $e->getMessage());
    $erreur = $erreur ?: 'Les comptes sont indisponibles : la base ne répond pas.';
}

$jeton = auth_jeton();

app_entete('Administration', 'admin', ['css/admin.css']);
app_titre('Super', 'vision', 'Tous les comptes, leurs scores épreuve par épreuve et leur activité, en direct.');
app_message('erreur', $erreur);
app_message('succes', $succes);
?>

      <!-- ---------- Chiffres ---------- -->
      <div class="chiffres">
        <div><strong id="adm-joueurs"><?= (int) $donnees['stats']['joueurs'] ?></strong><span>comptes</span></div>
        <div><strong id="adm-enligne"><?= (int) $donnees['stats']['en_ligne'] ?></strong><span>en ligne</span></div>
        <div><strong id="adm-parties"><?= (int) $donnees['stats']['parties'] ?></strong><span>épreuves jouées</span></div>
        <div><strong id="adm-bannis"><?= (int) $donnees['stats']['bannis'] ?></strong><span>suspendus</span></div>
        <div><strong id="adm-admins"><?= (int) $donnees['stats']['admins'] ?></strong><span>administrateurs</span></div>
      </div>

      <!-- ---------- Barre d'outils ---------- -->
      <div class="adm-barre" data-intervalle="5000" data-filtre="tous">
        <div class="adm-filtres" role="group" aria-label="Filtrer les comptes">
          <button type="button" class="adm-filtre is-on" data-vue="tous" aria-pressed="true">Tous</button>
          <button type="button" class="adm-filtre" data-vue="en_ligne" aria-pressed="false">En ligne</button>
          <button type="button" class="adm-filtre" data-vue="joues" aria-pressed="false">Ont joué</button>
          <button type="button" class="adm-filtre" data-vue="bannis" aria-pressed="false">Suspendus</button>
        </div>

        <div class="adm-outils">
          <label class="sr-only" for="adm-recherche">Rechercher un joueur</label>
          <input class="adm-recherche" id="adm-recherche" type="search" placeholder="Nom, pseudo ou e-mail…"
            autocomplete="off">
          <p class="tdb-direct" id="adm-direct">
            <span class="tdb-direct__point" aria-hidden="true"></span>
            <span>Mis à jour à <time id="adm-heure"><?= e($donnees['horodatage']) ?></time></span>
          </p>
        </div>
      </div>

      <!-- ---------- Tableau des comptes ---------- -->
      <div class="adm-cadre">
        <table class="adm-table">
          <caption class="visually-hidden">
            Comptes inscrits : rang, identité, score par épreuve, état et action.
          </caption>
          <thead>
            <tr>
              <th scope="col" class="adm-c-joueur">Joueur</th>
              <th scope="col" class="adm-c-contact">Contact</th>
              <?php foreach ($donnees['jeux'] as $jeu): ?>
                <th scope="col" class="adm-c-jeu" title="<?= e($jeu['nom']) ?>"><?= e($jeu['abrege']) ?></th>
              <?php endforeach; ?>
              <th scope="col" class="adm-c-total">Total</th>
              <th scope="col" class="adm-c-etat">État</th>
              <th scope="col" class="adm-c-action">Action</th>
            </tr>
          </thead>
          <tbody id="adm-corps" aria-live="polite">
            <?= admin_lignes_html($donnees, 'tous', $jeton) ?>
          </tbody>
        </table>
      </div>

      <p class="jeux__note">
        Un compte suspendu est déconnecté immédiatement, ne peut plus se reconnecter
        et sort du classement. Ses scores restent enregistrés : la réintégration le
        remet en jeu avec ses points.
      </p>

<?php
app_fin_centre();
app_pied(['js/admin.js']);
