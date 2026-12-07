<?php
/**
 * admin-jeux.php — les jeux de TOUTES les filières, réservé aux administrateurs.
 *
 * Pour chaque filière : ses jeux, leur nombre de parties, la moyenne et le
 * meilleur score, et un bouton « Aperçu » qui ouvre la page du jeu.
 *
 * L'aperçu montre le jeu tel que le voit un étudiant de la filière, mais
 * l'administrateur ne peut pas y jouer pour de vrai : les API des jeux
 * refusent toute partie hors de sa propre filière (et la base aussi).
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$admin = auth_exiger_admin();

$erreur = '';
$parFiliere = array_fill_keys(array_keys(FILIERES), []);
$inscrits = array_fill_keys(array_keys(FILIERES), 0);

try {
    $lignes = db()->query(
        'SELECT j.id_jeu, j.nom_jeu, j.filiere, j.points_max, j.chemin, j.concepteur,
                COUNT(s.id_score) AS parties,
                AVG(s.points_obtenus) AS moyenne,
                MAX(s.points_obtenus) AS meilleur
         FROM jeux j
         LEFT JOIN scores_jeux s ON s.id_jeu = j.id_jeu
         GROUP BY j.id_jeu, j.nom_jeu, j.filiere, j.points_max, j.chemin, j.concepteur
         ORDER BY j.id_jeu ASC'
    )->fetchAll();

    foreach ($lignes as $jeu) {
        $code = strtolower((string) $jeu['filiere']);
        if (isset($parFiliere[$code])) {
            $parFiliere[$code][] = $jeu;
        }
    }

    foreach (db()->query('SELECT filiere, COUNT(*) AS n FROM etudiants WHERE banni = 0 GROUP BY filiere') as $ligne) {
        $code = strtolower((string) $ligne['filiere']);
        if (isset($inscrits[$code])) {
            $inscrits[$code] = (int) $ligne['n'];
        }
    }
} catch (PDOException $e) {
    error_log('[admin-jeux] ' . $e->getMessage());
    http_response_code(503);
    $erreur = 'Les jeux sont indisponibles : la base ne répond pas.';
}

app_entete('Jeux des filières', 'admin-jeux', ['css/admin.css']);
app_titre('Jeux de', 'toutes les filières', 'Les épreuves de chaque filière, leurs parties et leurs scores. L’aperçu ouvre un jeu sans enregistrer de partie.');
app_message('erreur', $erreur);
?>

      <?php foreach (FILIERES as $code => $infos): ?>
        <?php $jeux = $parFiliere[$code]; ?>
        <h2 class="adm-soustitre" id="filiere-<?= e($code) ?>">
          <?= e($infos['court']) ?> · <?= e($infos['nom']) ?>
          <span class="adm-sous">(<?= count($jeux) ?> jeux · <?= $inscrits[$code] ?> inscrits)</span>
        </h2>
        <div class="adm-cadre">
          <table class="adm-table">
            <caption class="sr-only">Jeux de la filière <?= e($infos['nom']) ?> : nom, points, parties, moyenne, meilleur score et aperçu.</caption>
            <thead>
              <tr>
                <th scope="col">Jeu</th>
                <th scope="col">Points max</th>
                <th scope="col">Parties</th>
                <th scope="col">Moyenne</th>
                <th scope="col">Meilleur</th>
                <th scope="col">Page</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($jeux === []): ?>
                <tr class="adm-vide"><td colspan="6">Aucun jeu pour cette filière.</td></tr>
              <?php endif; ?>
              <?php foreach ($jeux as $jeu): ?>
                <tr>
                  <td>
                    <span class="adm-nom"><?= e(jeu_libelle((string) $jeu['nom_jeu'])) ?></span>
                    <?php if ((string) $jeu['concepteur'] !== ''): ?>
                      <span class="adm-sous">par <?= e((string) $jeu['concepteur']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td><?= (int) $jeu['points_max'] ?></td>
                  <td><?= (int) $jeu['parties'] ?></td>
                  <td><?= $jeu['moyenne'] === null ? '—' : e(number_format((float) $jeu['moyenne'], 1, ',', '')) ?></td>
                  <td><?= $jeu['meilleur'] === null ? '—' : (int) $jeu['meilleur'] ?></td>
                  <td>
                    <?php if ((string) $jeu['chemin'] !== ''): ?>
                      <a class="adm-btn adm-btn--rendre" href="<?= e((string) $jeu['chemin']) ?>"
                        title="Ouvre la page du jeu ; aucune partie n’est enregistrée">Aperçu</a>
                    <?php else: ?>
                      <span class="adm-sous">pas de page</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endforeach; ?>

<?php
app_fin_centre();
app_pied();
