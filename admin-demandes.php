<?php
/**
 * admin-demandes.php — demandes « mot de passe oublié », réservé aux administrateurs.
 *
 * L'administrateur ne voit ni ne choisit aucun mot de passe : il approuve ou
 * refuse, et transmet le lien affiché une seule fois.
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$admin = auth_exiger_admin();
$moi = (int) $admin['id_etudiant'];

$erreur = '';
$code = 422;
$adresse = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $cible = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de recommencer.';
        $code = 403;
    } elseif (!in_array($action, ['approuver', 'refuser'], true) || !$cible) {
        $erreur = 'Action inconnue.';
    } elseif ($action === 'approuver' && ($_POST['identite'] ?? '') !== '1') {
        $erreur = 'Cochez « J’ai vérifié l’identité de cette personne » avant d’approuver.';
    } else {
        try {
            ['erreur' => $erreur, 'jeton' => $jetonLien] = demande_traiter($cible, $moi, $action === 'approuver');

            if ($erreur !== '') {
                $code = 409;
            } elseif ($action === 'refuser') {
                flash_poser('succes', 'Demande refusée.');
                rediriger('admin-demandes.php');
            } else {
                // Pas de redirection : le lien n'est gardé nulle part, pas même en
                // session. Recharger la page ne le réaffiche pas (déjà traitée).
                $f = db()->prepare('SELECT e.filiere FROM demandes_mot_de_passe d JOIN etudiants e ON e.id_etudiant = d.id_etudiant WHERE d.id_demande = ?');
                $f->execute([$cible]);
                $adresse = lien_adresse($jetonLien, strtolower((string) $f->fetchColumn()));
            }
        } catch (PDOException $e) {
            error_log('[admin-demandes] ' . $e->getMessage());
            $code = 503;
            $erreur = 'L’opération a échoué.';
        }
    }
}

$attente = [];
$historique = [];
try {
    $attente = demandes_liste(true);
    $historique = demandes_liste(false);
} catch (PDOException $e) {
    error_log('[admin-demandes] ' . $e->getMessage());
    $code = 503;
    $erreur = $erreur ?: 'Les demandes sont indisponibles : importez db/schema.sql.';
}

if ($erreur !== '') {
    http_response_code($code);
}
[$flashType, $flashTexte] = flash_prendre();

/** Date de la base (UTC, soit l'heure de la Côte d'Ivoire). */
function demande_date(?string $valeur): string
{
    return $valeur === null ? '—' : (new DateTimeImmutable($valeur))->format('d/m/Y H:i');
}

/** @return array{0: string, 1: string} Libellé et classe CSS du statut. */
function demande_statut(array $demande): array
{
    if ($demande['statut'] === 'en_attente') {
        return ['En attente', 'adm-etat--attente'];
    }
    if ($demande['statut'] === 'refusee') {
        return ['Refusée', 'adm-etat--banni'];
    }
    if ($demande['utilise_le'] !== null) {
        return ['Approuvée · lien utilisé', 'adm-etat--actif'];
    }

    return (int) $demande['actif'] === 1
        ? ['Approuvée · lien actif', 'adm-etat--actif']
        : ['Approuvée · lien expiré', ''];
}

/** Cellules communes aux deux tableaux : nom, e-mail, date, statut. */
function demande_cellules(array $demande): string
{
    [$libelle, $classe] = demande_statut($demande);

    return '<td><span class="adm-nom">' . e($demande['prenoms'] . ' ' . $demande['nom'])
        . ($demande['role'] === 'admin' ? '<span class="adm-tag">admin</span>' : '')
        . ((int) $demande['banni'] === 1 ? '<span class="adm-tag">suspendu</span>' : '') . '</span></td>'
        . '<td><span class="adm-mail">' . e($demande['email']) . '</span></td>'
        . '<td>' . e(demande_date($demande['cree_le'])) . '</td>'
        . '<td><span class="adm-etat ' . $classe . '">' . $libelle . '</span></td>';
}

app_entete('Demandes de mot de passe', 'demandes', ['css/admin.css'], 'page', true);
app_titre('Mots de passe', 'oubliés', 'Vérifiez l’identité de la personne avant d’approuver sa demande.');
app_message('erreur', $erreur);
app_message($flashType ?: 'succes', $flashTexte);
?>

      <?php if ($adresse !== ''): ?>
      <section class="panneau adm-lien">
        <h2 class="panneau__titre">Demande approuvée : lien à transmettre</h2>
        <p class="panneau__aide">
          Ce lien ne sera plus jamais affiché. Transmettez-le uniquement à la personne concernée,
          par un moyen sûr. Il est valable <?= LIEN_MINUTES ?> minutes et ne sert qu'une fois.
        </p>
        <div class="champ">
          <label for="lien">Lien de réinitialisation</label>
          <input type="text" id="lien" readonly data-selection value="<?= e($adresse) ?>">
        </div>
        <?php if (preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])([:/]|$)#i', $adresse)): ?>
        <p class="message message--erreur">
          Cette adresse ne fonctionne que sur cet ordinateur.
          Renseignez « url » dans includes/config.local.php.
        </p>
        <?php endif; ?>
      </section>
      <?php endif; ?>

      <h2 class="adm-soustitre">En attente (<?= count($attente) ?>)</h2>
      <div class="adm-cadre" data-confirmations>
        <table class="adm-table">
          <caption class="sr-only">Demandes en attente : nom, e-mail, date, statut et décision.</caption>
          <thead>
            <tr>
              <th scope="col">Nom</th>
              <th scope="col">E-mail</th>
              <th scope="col">Date</th>
              <th scope="col">Statut</th>
              <th scope="col">Décision</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($attente === []): ?>
            <tr class="adm-vide"><td colspan="5">Aucune demande en attente.</td></tr>
            <?php endif; ?>
            <?php foreach ($attente as $demande): ?>
            <?php $nom = $demande['prenoms'] . ' ' . $demande['nom']; ?>
            <tr>
              <?= demande_cellules($demande) ?>
              <td>
                <?php if ((int) $demande['id_etudiant'] === $moi): ?>
                <span class="adm-sous">Votre demande : un autre administrateur doit l'approuver.</span>
                <?php else: ?>
                <form method="post" action="admin-demandes.php"
                      data-confirme="Approuver la demande de <?= e($nom) ?> ? Un lien de réinitialisation sera créé.">
                  <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
                  <input type="hidden" name="action" value="approuver">
                  <input type="hidden" name="id" value="<?= (int) $demande['id_demande'] ?>">
                  <label class="case">
                    <input type="checkbox" name="identite" value="1" required>
                    <span>J'ai vérifié l'identité de cette personne</span>
                  </label>
                  <button class="adm-btn adm-btn--rendre" type="submit">Approuver</button>
                </form>
                <?php endif; ?>
                <form method="post" action="admin-demandes.php" class="adm-refus"
                      data-confirme="Refuser la demande de <?= e($nom) ?> ?">
                  <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
                  <input type="hidden" name="action" value="refuser">
                  <input type="hidden" name="id" value="<?= (int) $demande['id_demande'] ?>">
                  <button class="adm-btn adm-btn--bannir" type="submit">Refuser</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <h2 class="adm-soustitre">Demandes traitées</h2>
      <div class="adm-cadre">
        <table class="adm-table">
          <caption class="sr-only">Les 50 dernières demandes traitées, avec leur auteur et leur date.</caption>
          <thead>
            <tr>
              <th scope="col">Nom</th>
              <th scope="col">E-mail</th>
              <th scope="col">Date</th>
              <th scope="col">Statut</th>
              <th scope="col">Traitée par</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($historique === []): ?>
            <tr class="adm-vide"><td colspan="5">Aucune demande traitée.</td></tr>
            <?php endif; ?>
            <?php foreach ($historique as $demande): ?>
            <tr>
              <?= demande_cellules($demande) ?>
              <td>
                <?= $demande['admin_nom'] === null ? 'Compte supprimé' : e($demande['admin_prenoms'] . ' ' . $demande['admin_nom']) ?>
                <span class="adm-sous"><?= e(demande_date($demande['traitee_le'])) ?></span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

<?php
app_fin_centre();
app_pied(['js/demandes.js']);
