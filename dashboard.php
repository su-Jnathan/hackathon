<?php
/**
 * dashboard.php — page d'arrivée du joueur après sa connexion.
 *
 * Reprend la maquette « UIYA PLAY » (noir et orange, trois colonnes) et la
 * branche sur les données réelles :
 *   - le joueur connecté (session) ;
 *   - les quatre épreuves et celles qu'il a déjà jouées ;
 *   - les autres joueurs, en ligne ou non ;
 *   - les derniers scores enregistrés sur la plateforme.
 *
 * Le classement complet reste sur classement-direct.php.
 */

declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/classement.php';
require __DIR__ . '/includes/illustrations.php';

$etudiant = auth_exiger();
$moi = (int) $etudiant['id_etudiant'];

/* ============================================================
   DONNÉES
   ============================================================ */
$erreur = '';
$epreuves = [];
$monRang = 0;
$mesPoints = 0;

try {
    // Les épreuves, avec le score du joueur s'il a déjà joué.
    $stmt = db()->prepare(
        'SELECT j.id_jeu, j.nom_jeu, j.points_max, j.chemin, s.points_obtenus
         FROM jeux j
         LEFT JOIN scores_jeux s ON s.id_jeu = j.id_jeu AND s.id_etudiant = :id
         ORDER BY j.id_jeu ASC'
    );
    $stmt->execute([':id' => $moi]);

    foreach ($stmt->fetchAll() as $jeu) {
        $fiche = JEUX_FICHES[$jeu['nom_jeu']] ?? null;
        if ($fiche === null) {
            continue; // épreuve ajoutée en base mais pas encore illustrée
        }

        $epreuves[$fiche['cle']] = $jeu + $fiche + [
            'libelle' => jeu_libelle((string) $jeu['nom_jeu']),
            'joue' => $jeu['points_obtenus'] !== null,
            'lien' => (string) ($jeu['chemin'] ?: 'jeux.php'),
        ];
    }

    // Classement : mon rang, mes points, et les autres joueurs.
    $classement = classement_donnees($moi);

    foreach ($classement['joueurs'] as $joueur) {
        if ($joueur['moi']) {
            $monRang = $joueur['rang'];
            $mesPoints = $joueur['total'];
            break;
        }
    }

} catch (PDOException $e) {
    error_log('[dashboard] ' . $e->getMessage());
    $erreur = 'Les données ne sont pas accessibles : importez db/schema.sql puis rechargez la page.';
}

// Ordre du carrousel : on ne garde que les épreuves réellement installées.
$diapos = [];
foreach (JEUX_VEDETTE as $cle) {
    if (isset($epreuves[$cle])) {
        $diapos[$cle] = $epreuves[$cle];
    }
}

$photoJoueur = profil_avatar($etudiant);

app_entete('Dashboard', '', [], 'tableau');
?>


      <!-- ---------- Barre du haut ---------- -->
      <div class="barre-haut">
        <form class="recherche" role="search" onsubmit="return false">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="11" cy="11" r="7" fill="none" />
            <path d="m16.5 16.5 4 4" />
          </svg>
          <label class="sr-only" for="recherche">Rechercher un jeu</label>
          <input id="recherche" type="search" placeholder="Rechercher un jeu…" autocomplete="off">
        </form>

        <?php if ($monRang > 0): ?>
          <p class="rang-pastille" title="Votre position au classement général">
            <span>Rang</span><strong><?= str_pad((string) $monRang, 2, '0', STR_PAD_LEFT) ?></strong>
            <span><?= (int) $mesPoints ?> pts</span>
          </p>
        <?php endif; ?>

        <button class="bouton-icone" type="button" aria-label="Notifications">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M18 8.5a6 6 0 1 0-12 0c0 6-2 7.5-2 7.5h16s-2-1.5-2-7.5Z" />
            <path d="M13.7 19.5a2 2 0 0 1-3.4 0" />
          </svg>
          <span class="bouton-icone__point" aria-hidden="true"></span>
        </button>

        <a class="bouton-icone" href="classement-direct.php" aria-label="Voir le classement en direct">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M8 4h8v5a4 4 0 0 1-8 0V4Z" />
            <path d="M8 5H5v2a3 3 0 0 0 3 3M16 5h3v2a3 3 0 0 1-3 3" />
            <path d="M12 13v4M9 20h6M10 17h4" stroke-linecap="round" />
          </svg>
        </a>
      </div>

      <?php if ($erreur !== ''): ?>
        <p class="alerte-base" role="alert"><?= e($erreur) ?></p>
      <?php endif; ?>

      <!-- ---------- Bannière héros (carrousel) ---------- -->
      <?php if ($diapos !== []): ?>
        <section class="heros" id="heros" aria-roledescription="carrousel" aria-label="Jeux à la une">
          <?php $i = 0; foreach ($diapos as $cle => $diapo): ?>
            <article class="heros__diapo<?= $i === 0 ? ' is-actif' : '' ?>" data-diapo="<?= $i ?>"
              aria-label="<?= $i + 1 ?> sur <?= count($diapos) ?> : <?= e($diapo['libelle']) ?>">
              <div class="heros__image" aria-hidden="true"><?= illustration_heros($cle) ?></div>
              <div class="heros__voile" aria-hidden="true"></div>

              <div class="heros__contenu">
                <p class="heros__etiquette">Jeu à la une</p>
                <?php if ($i === 0): ?>
                  <h1 class="heros__titre"><?= e($diapo['titre']) ?> <span><?= e($diapo['accent']) ?></span></h1>
                <?php else: ?>
                  <h2 class="heros__titre"><?= e($diapo['titre']) ?> <span><?= e($diapo['accent']) ?></span></h2>
                <?php endif; ?>
                <p class="heros__texte"><?= e($diapo['accroche']) ?></p>

                <div class="heros__actions">
                  <?php if ($diapo['joue']): ?>
                    <a class="btn-principal btn-principal--fait" href="classement-direct.php">
                      Épreuve terminée · <?= (int) $diapo['points_obtenus'] ?>/<?= (int) $diapo['points_max'] ?>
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

          <div class="heros__puces" id="puces" role="tablist" aria-label="Choisir le jeu à la une">
            <?php $i = 0; foreach ($diapos as $diapo): ?>
              <button class="puce<?= $i === 0 ? ' is-actif' : '' ?>" type="button" role="tab"
                aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="<?= e($diapo['libelle']) ?>"></button>
            <?php $i++; endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <!-- ---------- Nos jeux ---------- -->
      <section class="jeux" aria-labelledby="titre-jeux">
        <div class="jeux__tete">
          <h2 class="section-titre" id="titre-jeux">Nos jeux</h2>
          <a class="voir-tout" href="jeux.php">Voir tout <span aria-hidden="true">›</span></a>
        </div>

        <div class="jeux__grille">
          <?php foreach (JEUX_FICHES as $fiche): ?>
            <?php $jeu = $epreuves[$fiche['cle']] ?? null; ?>
            <?php if ($jeu === null) { continue; } ?>
            <article class="carte">
              <div class="carte__image" aria-hidden="true"><?= illustration_carte($fiche['cle']) ?></div>
              <div class="carte__bas">
                <h3 class="carte__nom"><?= e($jeu['libelle']) ?></h3>
                <p class="carte__meta">
                  <?= e($jeu['categorie']) ?>
                  <span class="badge badge--<?= e($jeu['classe']) ?>"><?= e($jeu['niveau']) ?></span>
                </p>
                <?php if ($jeu['joue']): ?>
                  <a class="btn-jouer btn-jouer--fait" href="classement-direct.php">
                    Joué · <?= (int) $jeu['points_obtenus'] ?>/<?= (int) $jeu['points_max'] ?>
                  </a>
                <?php else: ?>
                  <a class="btn-jouer" href="<?= e($jeu['lien']) ?>">Jouer</a>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php app_fin_centre(); ?>

<?php app_pied(['js/dashboard.js']); ?>
