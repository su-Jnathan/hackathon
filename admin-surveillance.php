<?php
/**
 * admin-surveillance.php — surveillance anti-fraude (adresse : /admin/surveillance),
 * réservée au compte de l'organisateur, Jonathan (SURVEILLANCE['organisateur_email']).
 *
 *   admin/surveillance                  joueurs du plus suspect au moins suspect,
 *                                       liste des incidents filtrable,
 *                                       en direct (js/admin-surveillance.js) ;
 *   admin/surveillance?joueur=ID        fiche : chronologie, IP et appareils,
 *                                       courbe du score, décisions.
 *
 * Aucune sanction automatique : c'est ici que l'organisation décide
 * (ignorer, message via la mascotte, pause, disqualification). Chaque
 * décision est écrite dans le journal admin_actions.
 */

declare(strict_types=1);

require __DIR__ . '/includes/surveillance_admin.php';

$admin = auth_exiger_admin();
// Seul l'organisateur voit cette page : les autres administrateurs retournent au tableau de bord.
if (!surveillance_est_organisateur($admin)) {
    header('Location: ' . espace_url((string) $admin['filiere'], 'dashboard'));
    exit;
}
$ici = espace_url(filiere_courante() ?? (string) $admin['filiere'], 'admin/surveillance');
$moi = (int) $admin['id_etudiant'];
$erreur = '';

/* ============================================================
   DÉCISIONS DE L'ADMINISTRATION
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $cible = filter_var($_POST['joueur'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $motif = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['motif'] ?? '')) ?? '');
    $retour = $cible ? $ici . '?joueur=' . $cible : $ici;

    if (!auth_jeton_valide($_POST['jeton'] ?? null)) {
        $erreur = 'Formulaire expiré. Merci de recommencer.';
    } elseif ($action === 'purge') {
        if (($_POST['confirmation'] ?? '') !== '1') {
            $erreur = 'Cochez la case de confirmation pour supprimer les données de surveillance.';
        } else {
            try {
                surveillance_purger($moi);
                securite_journal('données de surveillance supprimées', ['admin' => $moi]);
                flash_poser('succes', 'Les données de surveillance ont été supprimées.');
                rediriger($ici);
            } catch (PDOException $e) {
                error_log('[admin-surveillance] ' . $e->getMessage());
                $erreur = 'La suppression a échoué.';
            }
        }
    } elseif (!isset(SURVEILLANCE_ACTIONS[$action]) || !$cible) {
        $erreur = 'Action inconnue.';
    } elseif ($motif === '' || mb_strlen($motif) > 300) {
        $erreur = $action === 'message'
            ? 'Écrivez le message à transmettre (300 caractères au plus).'
            : 'Indiquez le motif de la décision (300 caractères au plus) : il est inscrit au journal.';
    } else {
        try {
            $stmt = db()->prepare("SELECT nom, prenoms, pseudo FROM etudiants WHERE id_etudiant = ? AND role = 'joueur' LIMIT 1");
            $stmt->execute([$cible]);
            $joueur = $stmt->fetch();

            if (!$joueur) {
                $erreur = 'Ce joueur n’existe plus.';
            } else {
                $nom = profil_nom($joueur);
                $faits = [
                    'ignorer' => function () use ($cible) {
                        db()->prepare(
                            "UPDATE fraud_scores SET score = 0, level = 'vert', alerte_non_lue = NULL, dernier_incident = NULL,
                                    updated_at = UTC_TIMESTAMP() WHERE player_id = ?"
                        )->execute([$cible]);
                        // Trace dans la chronologie (sans IP : c'est une décision, pas une connexion du joueur).
                        db()->prepare(
                            "INSERT INTO fraud_events (player_id, session_id, type, details, ip, points, score_apres, created_at)
                             VALUES (?, '', 'alerte_ignoree', '{}', '', 0, 0, UTC_TIMESTAMP())"
                        )->execute([$cible]);
                        return 'Alerte ignorée : le score de %s repart de 0.';
                    },
                    'message' => function () use ($cible, $moi, $motif) {
                        db()->prepare('INSERT INTO fraud_messages (player_id, admin_id, message, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())')
                            ->execute([$cible, $moi, $motif]);
                        return 'Message envoyé : la mascotte de %s l’affichera dans les 20 secondes.';
                    },
                    'pause' => function () use ($cible) {
                        db()->prepare('UPDATE etudiants SET en_pause = 1 WHERE id_etudiant = ?')->execute([$cible]);
                        return 'La session de %s est en pause : aucune partie ne peut être lancée ni enregistrée.';
                    },
                    'reprise' => function () use ($cible) {
                        db()->prepare('UPDATE etudiants SET en_pause = 0 WHERE id_etudiant = ?')->execute([$cible]);
                        return '%s peut de nouveau jouer.';
                    },
                    'disqualifier' => function () use ($cible) {
                        db()->prepare("UPDATE etudiants SET statut_competition = 'Elimine' WHERE id_etudiant = ?")->execute([$cible]);
                        return '%s est disqualifié : plus de connexion ni de partie possible.';
                    },
                    'requalifier' => function () use ($cible) {
                        db()->prepare("UPDATE etudiants SET statut_competition = 'En competition' WHERE id_etudiant = ? AND statut_competition = 'Elimine'")
                            ->execute([$cible]);
                        return 'La disqualification de %s est levée.';
                    },
                ];
                if (!isset($faits[$action])) {
                    $erreur = 'Action inconnue.';
                } else {
                    $message = ($faits[$action])();
                    surveillance_journal_admin($moi, $cible, $action, $motif);
                    securite_journal('surveillance : ' . $action, ['admin' => $moi, 'compte' => $cible]);
                    flash_poser('succes', sprintf($message, $nom));
                    rediriger($retour);
                }
            }
        } catch (PDOException $e) {
            error_log('[admin-surveillance] ' . $e->getMessage());
            $erreur = 'L’opération a échoué.';
        }
    }
}

[$flashType, $flashTexte] = flash_prendre();
$jeton = auth_jeton();
$idFiche = filter_var($_GET['joueur'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

/* ============================================================
   FICHE D'UN JOUEUR
   ============================================================ */
if ($idFiche) {
    $fiche = null;
    try {
        $fiche = surveillance_fiche($idFiche);
    } catch (PDOException $e) {
        error_log('[admin-surveillance] ' . $e->getMessage());
        $erreur = $erreur ?: 'Données indisponibles : la base ne répond pas.';
    }

    app_entete('Surveillance', 'surveillance', ['css/admin.css', 'css/surveillance.css']);
    if ($fiche === null) {
        app_titre('Fiche', 'introuvable', 'Ce compte n’existe pas ou n’est pas un compte joueur.');
        app_message('erreur', $erreur);
        echo '<p><a class="btn" href="admin/surveillance">Retour à la surveillance</a></p>';
        app_fin_centre();
        app_pied();
        exit;
    }

    $c = $fiche['compte'];
    $etat = $fiche['etat'];
    $statut = surveillance_statut($c);
    app_titre(profil_nom($c), '', filiere_nom(strtolower((string) $c['filiere']), true) . ' · ' . $c['email']);
    app_message('erreur', $erreur);
    app_message($flashType ?: 'succes', $flashTexte);
    ?>
      <p><a class="surv-retour" href="admin/surveillance">Retour à la liste</a></p>

      <!-- ---------- Situation ---------- -->
      <section class="surv-situation surv-situation--<?= e($etat['niveau']) ?>">
        <div>
          <p class="surv-situation__score"><?= $etat['score'] ?><small>/100</small></p>
          <p class="surv-situation__lib">Score de risque actuel</p>
        </div>
        <div>
          <?= surveillance_pastille($etat['niveau']) ?>
          <p class="surv-situation__lib"><?= e($statut) ?></p>
        </div>
        <div>
          <p class="surv-situation__val"><?= e(surveillance_date((string) $c['derniere_activite'], false)) ?></p>
          <p class="surv-situation__lib">Dernière activité (UTC)</p>
        </div>
        <div>
          <p class="surv-situation__val"><?= $c['reglement_accepte_le'] !== null ? e(surveillance_date((string) $c['reglement_accepte_le'], false)) : 'Non' ?></p>
          <p class="surv-situation__lib">Règlement accepté</p>
        </div>
      </section>

      <!-- ---------- Décisions ---------- -->
      <section class="panneau surv-decisions">
        <h2 class="panneau__titre">Décider</h2>
        <p class="panneau__aide">Aucune sanction n’est automatique. Chaque décision est inscrite au journal avec son motif.</p>
        <div class="surv-decisions__grille">
          <?php
          $formulaires = [
              ['ignorer', 'Ignorer l’alerte', 'Faux positif : le score repart de 0.', 'Motif', false],
              ['message', 'Envoyer un message', 'Affiché par la mascotte du joueur jusqu’à ce qu’il clique « J’ai compris ».', 'Message au joueur', false],
              (int) $c['en_pause'] === 1
                  ? ['reprise', 'Reprendre la session', 'Le joueur peut de nouveau jouer.', 'Motif', false]
                  : ['pause', 'Mettre la session en pause', 'Aucune partie ne peut être lancée ni enregistrée.', 'Motif', true],
              $c['statut_competition'] === 'Elimine'
                  ? ['requalifier', 'Lever la disqualification', 'Le joueur peut de nouveau se connecter et jouer.', 'Motif', false]
                  : ['disqualifier', 'Disqualifier', 'Plus de connexion ni de partie possible.', 'Motif', true],
          ];
          foreach ($formulaires as [$action, $titre, $aide, $libelle, $danger]):
              $champ = 'motif-' . $action;
          ?>
            <form class="surv-decision<?= $danger ? ' surv-decision--danger' : '' ?>" method="post" action="admin/surveillance?joueur=<?= (int) $c['id_etudiant'] ?>">
              <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
              <input type="hidden" name="action" value="<?= e($action) ?>">
              <input type="hidden" name="joueur" value="<?= (int) $c['id_etudiant'] ?>">
              <h3 class="surv-decision__titre"><?= e($titre) ?></h3>
              <p class="surv-decision__aide"><?= e($aide) ?></p>
              <div class="champ">
                <label for="<?= e($champ) ?>"><?= e($libelle) ?></label>
                <input id="<?= e($champ) ?>" name="motif" type="text" maxlength="300" required autocomplete="off">
              </div>
              <button class="btn<?= $danger ? '' : ' btn--plein' ?>" type="submit"><?= e($titre) ?></button>
            </form>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- ---------- Courbe ---------- -->
      <section class="panneau">
        <h2 class="panneau__titre">Courbe du score</h2>
        <?php if ($fiche['evenements'] === []): ?>
          <p class="panneau__aide">Aucun événement enregistré.</p>
        <?php else: ?>
          <?= surveillance_courbe($fiche['evenements'], $etat['score']) ?>
        <?php endif; ?>
      </section>

      <!-- ---------- IP et appareils ---------- -->
      <section class="panneau">
        <h2 class="panneau__titre">Adresses IP et appareils</h2>
        <div class="adm-cadre">
          <table class="adm-table">
            <thead><tr><th>Ouverte</th><th>Dernière activité</th><th>IP</th><th>Appareil</th><th>Langue · écran · fuseau</th><th>État</th></tr></thead>
            <tbody>
              <?php if ($fiche['sessions'] === []): ?>
                <tr class="adm-vide"><td colspan="6">Aucune session enregistrée.</td></tr>
              <?php endif; ?>
              <?php foreach ($fiche['sessions'] as $s): ?>
                <?php $emp = json_decode((string) $s['empreinte'], true) ?: []; ?>
                <tr>
                  <td><?= e(surveillance_date((string) $s['created_at'])) ?></td>
                  <td><?= e(surveillance_date((string) $s['last_seen'])) ?></td>
                  <td><?= e((string) $s['ip']) ?></td>
                  <td title="<?= e((string) $s['user_agent']) ?>"><?= e(surveillance_appareil((string) $s['user_agent'])) ?></td>
                  <td><?= e(implode(' · ', array_filter([$emp['langue'] ?? '', $emp['ecran'] ?? '', $emp['fuseau'] ?? '']))) ?: '—' ?></td>
                  <td><?= (int) $s['revoquee'] === 1 ? 'Fermée (' . e((string) $s['motif_fin']) . ')' : 'Ouverte' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- ---------- Chronologie ---------- -->
      <section class="panneau">
        <h2 class="panneau__titre">Chronologie</h2>
        <p class="panneau__aide">Les 500 derniers événements, du plus récent au plus ancien. Heures UTC (heure de Côte d’Ivoire).</p>
        <div class="adm-cadre">
          <table class="adm-table surv-chrono">
            <thead><tr><th>Heure</th><th>Événement</th><th>Durée</th><th>Détails</th><th>IP</th><th>Points</th><th>Score</th></tr></thead>
            <tbody>
              <?php if ($fiche['evenements'] === []): ?>
                <tr class="adm-vide"><td colspan="7">Aucun événement.</td></tr>
              <?php endif; ?>
              <?php foreach ($fiche['evenements'] as $ev): ?>
                <?php $details = json_decode((string) $ev['details'], true) ?: []; ?>
                <tr class="<?= (int) $ev['points'] > 0 ? 'surv-incident' : '' ?><?= $ev['type'] === 'alerte_rouge' ? ' surv-incident--rouge' : '' ?>">
                  <td><?= e(surveillance_date((string) $ev['created_at'])) ?></td>
                  <td><?= e(SURVEILLANCE_LIBELLES_ADMIN[$ev['type']] ?? $ev['type']) ?></td>
                  <td><?= e(surveillance_duree(isset($details['duree_ms']) ? (int) $details['duree_ms'] : null)) ?></td>
                  <td><?= e(surveillance_details($details)) ?></td>
                  <td><?= e((string) $ev['ip']) ?></td>
                  <td><?= (int) $ev['points'] > 0 ? '+' . (int) $ev['points'] : '' ?></td>
                  <td><?= (int) $ev['score_apres'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- ---------- Journal ---------- -->
      <section class="panneau">
        <h2 class="panneau__titre">Journal des décisions</h2>
        <div class="adm-cadre">
          <table class="adm-table">
            <thead><tr><th>Heure</th><th>Décision</th><th>Motif ou message</th><th>Par</th></tr></thead>
            <tbody>
              <?php if ($fiche['actions'] === []): ?>
                <tr class="adm-vide"><td colspan="4">Aucune décision pour ce joueur.</td></tr>
              <?php endif; ?>
              <?php foreach ($fiche['actions'] as $a): ?>
                <tr>
                  <td><?= e(surveillance_date((string) $a['created_at'])) ?></td>
                  <td><?= e(SURVEILLANCE_ACTIONS[$a['action']] ?? $a['action']) ?></td>
                  <td><?= e((string) $a['motif']) ?></td>
                  <td><?= $a['nom'] !== null ? e(profil_nom($a)) : '—' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($fiche['messages'] !== []): ?>
          <p class="panneau__aide">
            Dernier message : « <?= e((string) $fiche['messages'][0]['message']) ?> » —
            <?= $fiche['messages'][0]['lu_le'] !== null ? 'lu le ' . e(surveillance_date((string) $fiche['messages'][0]['lu_le'], false)) : 'pas encore lu' ?>.
          </p>
        <?php endif; ?>
      </section>
    <?php
    app_fin_centre();
    app_pied();
    exit;
}

/* ============================================================
   LISTE EN DIRECT
   ============================================================ */
$filiere = filiere_valide($_GET['filiere'] ?? null) ? (string) $_GET['filiere'] : null;
$joueurs = [];
$journal = [];
$derniere = 0;
$incidents = [];
try {
    $joueurs = surveillance_liste($filiere);
    $journal = surveillance_journal();
    $incidents = surveillance_incidents_liste($filiere);
    $derniere = surveillance_derniere_alerte();
} catch (PDOException $e) {
    error_log('[admin-surveillance] ' . $e->getMessage());
    $erreur = $erreur ?: 'Données indisponibles : la base de surveillance ne répond pas (db/schema.sql importé ?).';
}
$compte = array_count_values(array_column($joueurs, 'niveau')) + ['vert' => 0, 'orange' => 0, 'rouge' => 0];

app_entete('Surveillance', 'surveillance', ['css/admin.css', 'css/surveillance.css']);
app_titre('Surveillance', 'anti-fraude', 'Les incidents relevés par END pendant les jeux, du plus suspect au moins suspect, rafraîchis toutes les ' . (int) SURVEILLANCE['rafraichissement_admin_s'] . ' secondes. Aucune disqualification automatique : vous décidez.');
app_message('erreur', $erreur);
app_message($flashType ?: 'succes', $flashTexte);
?>

      <nav class="adm-filtres" aria-label="Filière affichée">
        <a class="adm-filtre<?= $filiere === null ? ' is-on' : '' ?>" href="admin/surveillance"<?= $filiere === null ? ' aria-current="true"' : '' ?>>Toutes</a>
        <?php foreach (FILIERES as $code => $infos): ?>
          <a class="adm-filtre<?= $code === $filiere ? ' is-on' : '' ?>" href="admin/surveillance?filiere=<?= e($code) ?>"
            title="<?= e($infos['nom']) ?>"<?= $code === $filiere ? ' aria-current="true"' : '' ?>><?= e($infos['court']) ?></a>
        <?php endforeach; ?>
      </nav>

      <section class="surv-compteurs" aria-label="Répartition des joueurs">
        <p class="surv-compteur surv-compteur--rouge"><b id="surv-n-rouge"><?= $compte['rouge'] ?></b> suspects</p>
        <p class="surv-compteur surv-compteur--orange"><b id="surv-n-orange"><?= $compte['orange'] ?></b> à surveiller</p>
        <p class="surv-compteur surv-compteur--vert"><b id="surv-n-vert"><?= $compte['vert'] ?></b> normaux</p>
      </section>

      <div class="surv-outils">
        <p class="surv-direct"><span class="surv-direct__point" aria-hidden="true"></span>Mis à jour à <span id="surv-heure"><?= e(gmdate('H:i:s')) ?></span> (UTC)</p>
        <label class="case surv-son"><input type="checkbox" id="surv-son" checked> Son à chaque passage au rouge</label>
      </div>

      <div class="adm-cadre">
        <table class="adm-table surv-table" id="surv-table"
          data-api="api/surveillance-admin.php<?= $filiere !== null ? '?filiere=' . e($filiere) : '' ?>"
          data-derniere="<?= $derniere ?>"
          data-intervalle="<?= (int) SURVEILLANCE['rafraichissement_admin_s'] * 1000 ?>">
          <thead>
            <tr>
              <th><button class="surv-tri" type="button" data-tri="nom">Joueur</button></th>
              <th>Filière</th>
              <th><button class="surv-tri" type="button" data-tri="score">Score</button></th>
              <th>Niveau</th>
              <th aria-sort="descending"><button class="surv-tri is-on" type="button" data-tri="incidents">Incidents</button></th>
              <th>Dernier incident</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody id="surv-corps"><?= surveillance_lignes_html($joueurs) ?></tbody>
        </table>
      </div>

      <div class="surv-toasts" id="surv-toasts" role="alert" aria-live="assertive"></div>

      <!-- ---------- Liste des incidents ---------- -->
      <section class="panneau surv-journal" aria-labelledby="surv-incidents-titre">
        <h2 class="panneau__titre" id="surv-incidents-titre">Incidents</h2>
        <p class="panneau__aide">
          Un incident est un signal à vérifier, pas une preuve de triche. En rouge : les étudiants à
          <?= (int) SURVEILLANCE['incidents_prioritaires'] ?> incidents ou plus. Les 300 derniers, du plus récent au plus ancien.
        </p>
        <div class="surv-filtres">
          <div class="champ">
            <label for="surv-filtre-nom">Étudiant</label>
            <input id="surv-filtre-nom" type="search" placeholder="Nom ou prénom" autocomplete="off">
          </div>
          <div class="champ">
            <label for="surv-filtre-type">Type d’incident</label>
            <select id="surv-filtre-type">
              <option value="">Tous les types</option>
              <?php foreach (SURVEILLANCE['poids'] as $type => $points): ?>
                <option value="<?= e($type) ?>"><?= e(SURVEILLANCE_LIBELLES_ADMIN[$type] ?? $type) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="adm-cadre">
          <table class="adm-table surv-incidents">
            <thead><tr><th>Date et heure (UTC)</th><th>Étudiant</th><th>Filière</th><th>Incident</th><th>Jeu en cours</th><th>Total de l’étudiant</th></tr></thead>
            <tbody id="surv-incidents"><?= surveillance_incidents_html($incidents) ?></tbody>
          </table>
        </div>
      </section>

      <section class="panneau surv-journal">
        <h2 class="panneau__titre">Journal des décisions</h2>
        <div class="adm-cadre">
          <table class="adm-table">
            <thead><tr><th>Heure</th><th>Joueur</th><th>Décision</th><th>Motif ou message</th><th>Par</th></tr></thead>
            <tbody>
              <?php if ($journal === []): ?>
                <tr class="adm-vide"><td colspan="5">Aucune décision pour l’instant.</td></tr>
              <?php endif; ?>
              <?php foreach ($journal as $a): ?>
                <tr>
                  <td><?= e(surveillance_date((string) $a['created_at'])) ?></td>
                  <td>
                    <?php if ($a['player_id'] !== null && $a['j_nom'] !== null): ?>
                      <a href="admin/surveillance?joueur=<?= (int) $a['player_id'] ?>"><?= e(profil_nom(['nom' => $a['j_nom'], 'prenoms' => $a['j_prenoms'], 'pseudo' => $a['j_pseudo']])) ?></a>
                    <?php else: ?>—<?php endif; ?>
                  </td>
                  <td><?= e(SURVEILLANCE_ACTIONS[$a['action']] ?? $a['action']) ?></td>
                  <td><?= e((string) $a['motif']) ?></td>
                  <td><?= $a['a_nom'] !== null ? e(profil_nom(['nom' => $a['a_nom'], 'prenoms' => $a['a_prenoms'], 'pseudo' => $a['a_pseudo']])) : '—' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="panneau surv-purge">
        <h2 class="panneau__titre">Fin du hackathon</h2>
        <p class="panneau__aide">
          Une fois les résultats publiés, supprimez toutes les données de surveillance : événements, scores,
          sessions, messages et journal. Cette suppression est définitive.
        </p>
        <form method="post" action="admin/surveillance">
          <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
          <input type="hidden" name="action" value="purge">
          <label class="case"><input type="checkbox" name="confirmation" value="1" required> Les résultats sont publiés : je supprime définitivement ces données.</label>
          <div class="actions">
            <button class="btn" type="submit">Supprimer les données de surveillance</button>
          </div>
        </form>
      </section>

<?php
app_fin_centre();
app_pied(['js/admin-surveillance.js']);
