<?php
/**
 * admin.php — supervision de la compétition, réservée aux administrateurs.
 *
 * L'organisation y voit tous les comptes, leur score épreuve par épreuve,
 * leur rang, qui est connecté en ce moment, et peut suspendre ou réintégrer
 * un joueur. Le tableau se met à jour tout seul toutes les 5 secondes.
 *
 * Pour nommer un administrateur :
 *     UPDATE etudiants SET role = 'admin' WHERE email = 'jonathansidibe43@gmail.com';
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/admin.php';

$admin = auth_exiger_admin();

// Filière affichée : celle demandée, sinon celle de l'administrateur.
$filiere = filiere_valide($_GET['filiere'] ?? null) ? (string) $_GET['filiere'] : (string) $admin['filiere'];
$moi = (int) $admin['id_etudiant'];

$erreur = '';

/* ============================================================
   SUSPENSION, RÉINTÉGRATION ET CHANGEMENT DE FILIÈRE
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $cible = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de recommencer.';
    } elseif (!in_array($action, ['bannir', 'reintegrer', 'filiere'], true) || !$cible) {
        $erreur = 'Action inconnue.';
    } elseif ($cible === $moi) {
        $erreur = $action === 'filiere'
            ? 'Un autre administrateur doit changer votre filière.'
            : 'Vous ne pouvez pas suspendre votre propre compte.';
    } elseif ($action === 'filiere') {
        // La filière d'un compte ne change QUE par cette action. Les scores
        // déjà obtenus restent en base mais ne comptent que dans leur filière.
        $nouvelle = (string) ($_POST['nouvelle'] ?? '');
        try {
            $stmt = db()->prepare('SELECT nom, prenoms, pseudo, filiere FROM etudiants WHERE id_etudiant = ? LIMIT 1');
            $stmt->execute([$cible]);
            $joueur = $stmt->fetch();
            $ancienne = $joueur ? strtolower((string) $joueur['filiere']) : '';

            if (!$joueur) {
                $erreur = 'Ce compte n’existe plus.';
            } elseif (!filiere_valide($nouvelle) || $nouvelle === $ancienne) {
                $erreur = 'Filière invalide.';
            } else {
                db()->prepare('UPDATE etudiants SET filiere = ? WHERE id_etudiant = ?')->execute([$nouvelle, $cible]);
                securite_journal('filière changée', ['admin' => $moi, 'compte' => $cible, 'de' => $ancienne, 'vers' => $nouvelle]);

                flash_poser('succes', profil_nom($joueur) . ' passe de ' . filiere_nom($ancienne) . ' à ' . filiere_nom($nouvelle)
                    . ' : à sa prochaine page, il arrive dans l’espace ' . filiere_nom($nouvelle) . '.');
                rediriger('admin.php?filiere=' . rawurlencode($nouvelle));
            }
        } catch (PDOException $e) {
            error_log('[admin] ' . $e->getMessage());
            $erreur = 'L’opération a échoué.';
        }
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

                securite_journal($bannir ? 'compte suspendu' : 'compte réintégré', ['admin' => $moi, 'compte' => $cible]);

                flash_poser('succes', profil_nom($joueur) . ($bannir
                    ? ' a été suspendu : son compte est déconnecté et retiré du classement.'
                    : ' est réintégré dans la compétition.'));
                rediriger('admin.php?filiere=' . rawurlencode($filiere));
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
    $donnees = admin_donnees($moi, $filiere);
} catch (PDOException $e) {
    error_log('[admin] ' . $e->getMessage());
    $erreur = $erreur ?: 'Les comptes sont indisponibles : la base ne répond pas.';
}

$jeton = auth_jeton();
[$flashType, $flashTexte] = flash_prendre();

$vues = ['tous' => 'Tous', 'en_ligne' => 'En ligne', 'joues' => 'Ont joué', 'bannis' => 'Suspendus'];
$vue = is_string($_GET['vue'] ?? null) && isset($vues[$_GET['vue']]) ? $_GET['vue'] : 'tous';
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';

app_entete('Administration', 'admin', ['css/admin.css']);
app_titre('Super', 'vision', 'Les comptes de la filière ' . filiere_nom($filiere, true) . ', leurs scores épreuve par épreuve et leur activité, en direct.');
app_message('erreur', $erreur);
app_message($flashType ?: 'succes', $flashTexte);
?>

      <!-- ---------- Filière affichée ---------- -->
      <nav class="adm-filtres adm-filieres" aria-label="Filière affichée">
        <?php foreach (FILIERES as $code => $infos): ?>
          <a class="adm-filtre<?= $code === $filiere ? ' is-on' : '' ?>" href="admin.php?filiere=<?= e($code) ?>"
            title="<?= e($infos['nom']) ?>"<?= $code === $filiere ? ' aria-current="true"' : '' ?>><?= e($infos['court']) ?></a>
        <?php endforeach; ?>
      </nav>

      <!-- ---------- Chiffres ---------- -->
      <div class="chiffres">
        <div><strong id="adm-joueurs"><?= (int) $donnees['stats']['joueurs'] ?></strong><span>comptes</span></div>
        <div><strong id="adm-enligne"><?= (int) $donnees['stats']['en_ligne'] ?></strong><span>en ligne</span></div>
        <div><strong id="adm-parties"><?= (int) $donnees['stats']['parties'] ?></strong><span>épreuves jouées</span></div>
        <div><strong id="adm-bannis"><?= (int) $donnees['stats']['bannis'] ?></strong><span>suspendus</span></div>
        <div><strong id="adm-admins"><?= (int) $donnees['stats']['admins'] ?></strong><span>administrateurs</span></div>
      </div>

      <!-- ---------- Connectés en ce moment ---------- -->
      <section class="adm-live" aria-labelledby="adm-live-titre">
        <h2 class="adm-live__titre" id="adm-live-titre">
          <span class="tdb-direct__point" aria-hidden="true"></span>
          Connectés maintenant
          <span class="adm-live__nb" id="adm-live-nb"><?= (int) $donnees['stats']['en_ligne'] ?></span>
        </h2>
        <div id="adm-live">
          <?= admin_enligne_html($donnees) ?>
        </div>
      </section>

      <!-- ---------- Barre d'outils ---------- -->
      <div class="adm-barre" data-intervalle="5000" data-filtre="<?= e($vue) ?>" data-filiere="<?= e($filiere) ?>">
        <div class="adm-filtres" role="group" aria-label="Filtrer les comptes">
          <?php foreach ($vues as $cle => $libelle): ?>
            <a class="adm-filtre<?= $vue === $cle ? ' is-on' : '' ?>" data-vue="<?= $cle ?>"
              href="admin.php?filiere=<?= e($filiere) ?>&amp;vue=<?= $cle ?><?= $q !== '' ? '&amp;q=' . e(rawurlencode($q)) : '' ?>"<?= $vue === $cle ? ' aria-current="true"' : '' ?>><?= $libelle ?></a>
          <?php endforeach; ?>
        </div>

        <form class="adm-outils" method="get" action="admin.php" role="search">
          <input type="hidden" name="filiere" value="<?= e($filiere) ?>">
          <input type="hidden" name="vue" value="<?= e($vue) ?>">
          <label class="sr-only" for="adm-recherche">Rechercher un joueur</label>
          <input class="adm-recherche" id="adm-recherche" type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Nom, pseudo ou e-mail…"
            autocomplete="off">
          <p class="tdb-direct" id="adm-direct">
            <span class="tdb-direct__point" aria-hidden="true"></span>
            <span>Mis à jour à <time id="adm-heure"><?= e($donnees['horodatage']) ?></time></span>
          </p>
        </form>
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
          <tbody id="adm-corps">
            <?= admin_lignes_html($donnees, $vue, $jeton, $q) ?>
          </tbody>
        </table>
      </div>

      <p class="jeux__note">
        Un compte suspendu est déconnecté immédiatement, ne peut plus se reconnecter
        et sort du classement. Ses scores restent enregistrés : la réintégration le
        remet en jeu avec ses points. Un joueur est « en ligne » s'il a été actif
        dans les <?= (int) AUTH_PRESENCE_MINUTES ?> dernières minutes.
      </p>

<?php
app_fin_centre();
app_pied(['js/admin.js']);
