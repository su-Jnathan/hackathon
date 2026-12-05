<?php
/**
 * classement.php — classement général des qualifications (page publique).
 *
 * Même source de données que le tableau de bord (includes/classement.php),
 * mais une présentation sobre, consultable sans être connecté.
 * Pour le suivi en direct, voir classement-direct.php.
 */

declare(strict_types=1);

require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/classement.php';

const CLASSEMENT_AFFICHES = 50; // lignes affichées

$etudiant = auth_etudiant();
$moi = $etudiant ? (int) $etudiant['id_etudiant'] : 0;

$erreur = '';
$joueurs = [];
$stats = ['joueurs' => 0, 'en_ligne' => 0, 'parties' => 0];

try {
    $donnees = classement_donnees($moi > 0 ? $moi : null);
    $joueurs = $donnees['joueurs'];
    $stats = $donnees['stats'];
} catch (PDOException $e) {
    error_log('[classement] ' . $e->getMessage());
    $erreur = 'Le classement est momentanément indisponible.';
}

// Rang du candidat connecté, même s'il n'apparaît pas dans les lignes affichées.
$monRang = 0;
foreach ($joueurs as $joueur) {
    if ($joueur['moi']) {
        $monRang = $joueur['rang'];
        break;
    }
}

page_entete('Classement', 'Classement individuel des cinq jeux pédagogiques DevSquad Hackathon Agro.', ['css/phenix.css']);
?>

<div class="page__head">
  <p class="page__kicker">05 — Classement</p>
  <h1 class="page__title">Classement <em>général</em></h1>
  <p class="page__lead">
    Total des points obtenus sur les cinq épreuves.
    Les <strong><?= CLASSEMENT_FINALISTES ?> premiers</strong> sont qualifiés pour la finale.
  </p>
</div>

<?php page_message('erreur', $erreur, 'classement.php'); ?>

<?php if ($erreur === ''): ?>
  <div class="classement-meta">
    <div><strong><?= (int) $stats['joueurs'] ?></strong><span>candidats inscrits</span></div>
    <div><strong><?= (int) $stats['parties'] ?></strong><span>épreuves jouées</span></div>
    <div><strong><?= (int) $stats['en_ligne'] ?></strong><span>joueurs en ligne</span></div>
    <?php if ($monRang > 0): ?>
      <div><strong><?= $monRang ?><sup>e</sup></strong><span>votre rang</span></div>
    <?php endif; ?>
  </div>

  <?php if ($joueurs === []): ?>
    <p class="vide">
      Aucun candidat inscrit pour le moment.
      <a class="link-arrow" href="inscription.php">Être le premier <span aria-hidden="true">→</span></a>
    </p>
  <?php else: ?>
    <table class="board">
      <caption class="board__status">
        <span class="board__dot" aria-hidden="true"></span>
        Mis à jour en direct · <?= date('d/m/Y') ?> à <?= date('H:i') ?>
      </caption>
      <thead>
        <tr>
          <th scope="col">Rang</th>
          <th scope="col">Joueur</th>
          <th scope="col">Jeux</th>
          <th scope="col" class="board__num">Points</th>
        </tr>
      </thead>
      <tbody data-podium>
        <?php foreach (array_slice($joueurs, 0, CLASSEMENT_AFFICHES) as $joueur): ?>
          <tr<?= $joueur['moi'] ? ' class="board__moi"' : '' ?> data-id="<?= (int) $joueur['id'] ?>" data-rang="<?= (int) $joueur['rang'] ?>">
            <td class="board__rank"><?= str_pad((string) $joueur['rang'], 2, '0', STR_PAD_LEFT) ?></td>
            <td class="board__team">
              <span class="tdb-joueur">
                <?= classement_phenix((int) $joueur['rang'], (int) $joueur['total']) ?>
                <span class="avatar avatar--mini" style="--teinte:<?= (int) $joueur['teinte'] ?>">
                  <?php if ($joueur['avatar'] !== null): ?>
                    <img src="<?= e($joueur['avatar']) ?>" alt="" width="42" height="42" loading="lazy">
                  <?php else: ?>
                    <span class="avatar__txt"><?= e($joueur['initiales']) ?></span>
                  <?php endif; ?>
                </span>
                <span><?= e($joueur['nom']) ?></span>
                <?php if ($joueur['qualifie']): ?>
                  <span class="board__statut board__statut--ok">qualifié</span>
                <?php endif; ?>
              </span>
            </td>
            <td class="board__muted"><?= (int) $joueur['jeux_joues'] ?></td>
            <td class="board__num"><?= (int) $joueur['total'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php if ($monRang > CLASSEMENT_AFFICHES): ?>
      <p class="note">Vous êtes <?= $monRang ?><sup>e</sup> sur <?= (int) $stats['joueurs'] ?> candidats.</p>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>

<p class="note" style="margin-top:48px">
  <a class="link-arrow" href="classement-direct.php">Suivre le classement en direct <span aria-hidden="true">→</span></a>
</p>

<?php page_pied(['js/phenix.js']); ?>
