<?php
/**
 * classement-direct.php — classement en direct de la compétition.
 *
 * Affiche tous les joueurs, leur score pour chaque épreuve et leur total.
 * Le premier rendu vient du serveur ; ensuite, la page se met à jour toute
 * seule toutes les quelques secondes via api/classement.php.
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/classement.php';

$etudiant = auth_exiger();
$moi = (int) $etudiant['id_etudiant'];

$erreur = '';
$donnees = ['jeux' => [], 'joueurs' => [], 'stats' => ['joueurs' => 0, 'en_ligne' => 0, 'parties' => 0],
            'finalistes' => CLASSEMENT_FINALISTES, 'horodatage' => gmdate('H:i:s')];

try {
    $donnees = classement_donnees($moi, (string) $etudiant['filiere']);
} catch (PDOException $e) {
    error_log('[classement-direct] ' . $e->getMessage());
    $erreur = 'Le classement est momentanément indisponible.';
}

// Position et total du joueur connecté, affichés en haut de page.
$monRang = 0;
$monTotal = 0;
$mesJeux = 0;
foreach ($donnees['joueurs'] as $joueur) {
    if ($joueur['moi']) {
        $monRang = $joueur['rang'];
        $monTotal = $joueur['total'];
        $mesJeux = $joueur['jeux_joues'];
        break;
    }
}

$filtreDefaut = $donnees['stats']['en_ligne'] > 1 ? 'en_ligne' : 'tous';
if (in_array($_GET['vue'] ?? null, ['en_ligne', 'tous'], true)) {
    $filtreDefaut = $_GET['vue'];
}
$tout = isset($_GET['tout']);
$suiteTout = $tout ? '&tout=1' : '';

app_entete('Classement', 'classement', ['css/tableau.css', 'css/squelette.css']);
app_titre(
    'Classement ' . filiere_nom((string) $etudiant['filiere']) . ' :',
    'qui atteindra le sommet ?',
    'Les points des épreuves de ta filière, mis à jour en direct. Le trait rouge marque la limite du top 10.'
);
?>

<section class="tdb" data-filtre="<?= e($filtreDefaut) ?>" data-intervalle="5000"<?= $tout ? ' data-tout="1"' : '' ?>>

  <!-- Le titre de la page est posé par app_titre(), au-dessus. -->

  <?php app_message('erreur', $erreur, 'classement-direct.php'); ?>

  <!-- ===== Chiffres clés ===== -->
  <div class="tdb-chiffres is-squelette" data-squelette="classement">
    <div class="skeleton-card"><strong id="tdb-rang"><?= $monRang > 0 ? str_pad((string) $monRang, 2, '0', STR_PAD_LEFT) : '—' ?></strong><span>mon rang</span></div>
    <div class="skeleton-card"><strong id="tdb-total"><?= $monTotal ?></strong><span>mes points</span></div>
    <div class="skeleton-card"><strong id="tdb-mes-jeux"><?= $mesJeux ?>/<?= count($donnees['jeux']) ?></strong><span>mes épreuves</span></div>
    <div class="skeleton-card"><strong id="tdb-enligne"><?= (int) $donnees['stats']['en_ligne'] ?></strong><span>joueurs en ligne</span></div>
    <div class="skeleton-card"><strong id="tdb-joueurs"><?= (int) $donnees['stats']['joueurs'] ?></strong><span>inscrits</span></div>
  </div>

  <!-- ===== Barre d'outils ===== -->
  <div class="tdb-barre">
    <div class="tdb-filtres" role="group" aria-label="Filtrer les joueurs">
      <?php foreach (['en_ligne' => 'En ligne', 'tous' => 'Tous'] as $vue => $libelle): ?>
        <a class="tdb-filtre<?= $filtreDefaut === $vue ? ' is-on' : '' ?>" data-vue="<?= $vue ?>"
          href="classement-direct.php?vue=<?= e($vue . $suiteTout) ?>"<?= $filtreDefaut === $vue ? ' aria-current="true"' : '' ?>><?= $libelle ?></a>
      <?php endforeach; ?>
    </div>

    <p class="tdb-direct" id="tdb-direct">
      <span class="tdb-direct__point" aria-hidden="true"></span>
      <span>Mis à jour à <time id="tdb-heure"><?= e($donnees['horodatage']) ?></time></span>
    </p>
  </div>

  <!-- ===== Classement ===== -->
  <div class="tdb-cadre">
    <table class="tdb-table" id="tdb-table">
      <caption class="visually-hidden">
        Classement des joueurs : rang, nom, score par épreuve et total général.
      </caption>
      <thead>
        <tr>
          <th scope="col" class="c-rang">Rang</th>
          <th scope="col" class="c-joueur">Joueur</th>
          <?php foreach ($donnees['jeux'] as $i => $jeu): ?>
            <th scope="col" class="c-jeu<?= $i === 0 ? ' c-jeu--premier' : '' ?>" title="<?= e($jeu['nom']) ?>">
              <?= e($jeu['abrege']) ?>
            </th>
          <?php endforeach; ?>
          <th scope="col" class="c-total">Total</th>
        </tr>
      </thead>
      <tbody id="tdb-corps" class="is-squelette" data-squelette="classement">
        <?= classement_lignes_html($donnees, $filtreDefaut, $tout ? 0 : CLASSEMENT_LIMITE) ?>
      </tbody>
    </table>
  </div>

  <?php if (!$tout && count($donnees['joueurs']) > CLASSEMENT_LIMITE): ?>
    <p class="tdb-legende">
      Les <?= CLASSEMENT_LIMITE ?> premiers sont affichés.
      <a class="lien" href="classement-direct.php?vue=tous&amp;tout=1">Voir tout le classement</a>
    </p>
  <?php endif; ?>

  <p class="tdb-legende">
    Chaque épreuve rapporte jusqu'à 10 points<?= $etudiant['filiere'] === 'igl' ? ' (20 pour le Quiz Réseau &amp; Linux)' : '' ?>, une seule tentative par jeu.
    Le trait rouge marque la limite du top <?= (int) $donnees['finalistes'] ?>, qualifié pour la finale.
  </p>

  <div class="tdb-actions">
    <?php [$libelleJouer, $lienJouer, $titreJouer] = app_prochaine_epreuve($moi > 0 ? $moi : null); ?>
    <a class="btn btn--plein" href="<?= e($lienJouer) ?>" title="<?= e($titreJouer) ?>">
      <?= $libelleJouer === 'Jouer' ? 'Jouer à une épreuve' : e($libelleJouer) ?>
    </a>
    <a class="btn" href="profil.php">Modifier mon profil</a>
  </div>
</section>

<?php
app_fin_centre();
app_pied(['js/tableau.js', 'js/squelette.js']);
