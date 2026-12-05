<?php
/**
 * jeux.php — les épreuves de la compétition, vues par le joueur connecté.
 *
 * Même barre latérale que le dashboard. La colonne centrale reprend la
 * présentation d'une boutique de jeux : une bannière qui fait défiler les
 * épreuves, puis une rangée de vignettes.
 *
 * Les jeux viennent de la table `jeux` ; leur présentation (catégorie,
 * difficulté, textes, illustrations) vient de includes/illustrations.php.
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/classement.php';
require __DIR__ . '/includes/illustrations.php';

$etudiant = auth_exiger();
$moi = (int) $etudiant['id_etudiant'];

/** Rythme du carrousel, en millisecondes. */
const JEUX_DEFILEMENT = 5000;

$erreur = '';
$epreuves = [];
$joues = 0;
$points = 0;
$monRang = 0;

try {
    $stmt = db()->prepare(
        'SELECT j.id_jeu, j.nom_jeu, j.description, j.points_max, j.phase, j.chemin, s.points_obtenus
         FROM jeux j
         LEFT JOIN scores_jeux s ON s.id_jeu = j.id_jeu AND s.id_etudiant = :id
         WHERE j.chemin LIKE "agro/%"
         ORDER BY j.id_jeu ASC'
    );
    $stmt->execute([':id' => $moi]);

    foreach ($stmt->fetchAll() as $jeu) {
        $fiche = JEUX_FICHES[$jeu['nom_jeu']] ?? [
            'cle' => '',
            'categorie' => (string) $jeu['phase'],
            'niveau' => '—',
            'classe' => 'moyen',
            'titre' => (string) $jeu['nom_jeu'],
            'accent' => '',
            'resume' => (string) $jeu['description'],
            'accroche' => (string) $jeu['description'],
        ];

        $joue = $jeu['points_obtenus'] !== null;
        if ($joue) {
            $joues++;
            $points += (int) $jeu['points_obtenus'];
        }

        $epreuves[$fiche['cle'] ?: (string) $jeu['id_jeu']] = $jeu + $fiche + [
            'libelle' => jeu_libelle((string) $jeu['nom_jeu']),
            'joue' => $joue,
            'lien' => (string) ($jeu['chemin'] ?: '#'),
        ];
    }

    foreach (classement_donnees($moi)['joueurs'] as $joueur) {
        if ($joueur['moi']) {
            $monRang = $joueur['rang'];
            break;
        }
    }
} catch (PDOException $e) {
    error_log('[jeux] ' . $e->getMessage());
    $erreur = 'La liste des épreuves est momentanément indisponible.';
}

// Bannière : les épreuves installées, dans l'ordre de mise en avant.
$diapos = [];
foreach (JEUX_VEDETTE as $cle) {
    if (isset($epreuves[$cle])) {
        $diapos[$cle] = $epreuves[$cle];
    }
}

app_entete('Mes jeux', 'jeux', [], 'tableau');
?>

      <?php app_message('erreur', $erreur, 'jeux.php'); ?>

      <!-- ---------- Bannière défilante ---------- -->
      <?php if ($diapos !== []): ?>
        <section class="heros" id="heros" data-intervalle="<?= JEUX_DEFILEMENT ?>"
          aria-roledescription="carrousel" aria-label="Les cinq jeux individuels DevSquad Hackathon Agro">
          <?php $i = 0; foreach ($diapos as $cle => $diapo): ?>
            <article class="heros__diapo<?= $i === 0 ? ' is-actif' : '' ?>" data-diapo="<?= $i ?>"
              aria-label="<?= $i + 1 ?> sur <?= count($diapos) ?> : <?= e($diapo['libelle']) ?>">
              <div class="heros__image" aria-hidden="true"><?= illustration_heros($cle) ?></div>
              <div class="heros__voile" aria-hidden="true"></div>

              <div class="heros__contenu">
                <p class="heros__etiquette">
                  <?= $diapo['joue'] ? 'Épreuve terminée' : e($diapo['categorie'] . ' · ' . $diapo['niveau']) ?>
                </p>
                <?php if ($i === 0): ?>
                  <h1 class="heros__titre"><?= e($diapo['titre']) ?> <span><?= e($diapo['accent']) ?></span></h1>
                <?php else: ?>
                  <h2 class="heros__titre"><?= e($diapo['titre']) ?> <span><?= e($diapo['accent']) ?></span></h2>
                <?php endif; ?>
                <p class="heros__texte"><?= e($diapo['accroche']) ?></p>

                <div class="heros__actions">
                  <?php if ($diapo['joue']): ?>
                    <a class="btn-principal btn-principal--fait" href="classement-direct.php">
                      Déjà joué · <?= (int) $diapo['points_obtenus'] ?>/<?= (int) $diapo['points_max'] ?>
                    </a>
                  <?php else: ?>
                    <a class="btn-principal" href="<?= e($diapo['lien']) ?>">Jouer maintenant</a>
                  <?php endif; ?>

                  <a class="btn-texte" href="<?= e($diapo['lien']) ?>">
                    <span class="btn-texte__rond" aria-hidden="true">
                      <svg viewBox="0 0 10 10">
                        <path d="M2 1l7 4-7 4z" />
                      </svg>
                    </span>
                    Voir les règles
                  </a>
                </div>
              </div>
            </article>
          <?php $i++; endforeach; ?>

          <div class="heros__puces" id="puces" role="tablist" aria-label="Choisir l'épreuve affichée">
            <?php $i = 0; foreach ($diapos as $diapo): ?>
              <button class="puce<?= $i === 0 ? ' is-actif' : '' ?>" type="button" role="tab"
                aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="<?= e($diapo['libelle']) ?>"></button>
            <?php $i++; endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <!-- ---------- Rangée des épreuves ---------- -->
      <section class="jeux" aria-labelledby="titre-epreuves">
        <div class="jeux__tete">
          <h2 class="section-titre" id="titre-epreuves">Toutes les épreuves</h2>
          <p class="jeux__compte">
            <strong><?= $joues ?>/<?= count($epreuves) ?></strong> jouées ·
            <strong><?= $points ?></strong> points ·
            rang <strong><?= $monRang > 0 ? str_pad((string) $monRang, 2, '0', STR_PAD_LEFT) : '—' ?></strong>
          </p>
        </div>

        <?php if ($epreuves === []): ?>
          <?php if ($erreur === ''): ?>
            <p class="vide">Aucune épreuve n'est encore enregistrée dans la table <code>jeux</code>.</p>
          <?php endif; ?>
        <?php else: ?>
          <div class="rangee" id="rangee">
            <button class="rangee__fleche rangee__fleche--avant" type="button" data-sens="-1"
              aria-label="Épreuves précédentes" hidden>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7" /></svg>
            </button>

            <div class="rangee__piste" id="piste">
              <?php foreach ($epreuves as $jeu): ?>
                <article class="vignette">
                  <a class="vignette__visuel" href="<?= e($jeu['joue'] ? 'classement-direct.php' : $jeu['lien']) ?>"
                    aria-label="<?= e($jeu['libelle']) ?>">
                    <?php if ($jeu['cle'] !== ''): ?>
                      <span class="vignette__image" aria-hidden="true"><?= illustration_carte($jeu['cle']) ?></span>
                    <?php endif; ?>
                    <span class="vignette__voile" aria-hidden="true"></span>
                    <span class="badge badge--<?= e($jeu['classe']) ?> vignette__badge"><?= e($jeu['niveau']) ?></span>
                    <?php if ($jeu['joue']): ?>
                      <span class="vignette__fait"><?= (int) $jeu['points_obtenus'] ?>/<?= (int) $jeu['points_max'] ?></span>
                    <?php endif; ?>
                  </a>

                  <h3 class="vignette__nom"><?= e($jeu['libelle']) ?></h3>
                  <p class="vignette__meta"><span><?= e($jeu['categorie']) ?></span></p>

                  <?php if ($jeu['joue']): ?>
                    <a class="btn-jouer btn-jouer--fait" href="classement-direct.php">
                      Joué · <?= (int) $jeu['points_obtenus'] ?>/<?= (int) $jeu['points_max'] ?>
                    </a>
                  <?php else: ?>
                    <a class="btn-jouer" href="<?= e($jeu['lien']) ?>">Jouer</a>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>

            <button class="rangee__fleche rangee__fleche--apres" type="button" data-sens="1"
              aria-label="Épreuves suivantes" hidden>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>
            </button>
          </div>
        <?php endif; ?>

        <p class="jeux__note">
          Une épreuve ne se joue qu'une fois : le score part au classement dès la fin de la partie.
          <a class="lien" href="classement-direct.php">Voir le classement en direct</a>
        </p>
      </section>

<?php
app_fin_centre();
app_pied(['js/dashboard.js']);
