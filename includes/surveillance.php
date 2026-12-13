<?php
/**
 * includes/surveillance.php — surveillance anti-fraude des épreuves.
 *
 * Deux sources d'événements :
 *   - le navigateur du joueur (js/surveillance.js) remonte ce qu'il voit :
 *     onglet quitté, copier-coller, deuxième onglet… (api/surveillance.php) ;
 *   - le serveur, qui fait foi, contrôle la session à chaque requête :
 *     adresse IP, navigateur, deux sessions ouvertes en même temps.
 *
 * Chaque événement ajoute des points au score de risque du joueur (0 à 100,
 * poids dans includes/surveillance_config.php). Le score redescend d'un
 * point toutes les 5 minutes sans incident. Il n'est calculé et lu que
 * côté serveur : le joueur ne reçoit que le niveau (vert, orange, rouge)
 * qui colore la mascotte.
 *
 * AUCUNE sanction automatique : passer au rouge prévient l'administration
 * (admin-surveillance.php), qui décide.
 *
 * Tables : fraud_events, fraud_scores, fraud_sessions, fraud_messages,
 * admin_actions (db/schema.sql, section 6 bis).
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/surveillance_config.php';

/** Ce que voit le joueur dans l'avertissement de la mascotte, par type d'événement. */
const SURVEILLANCE_LIBELLES = [
    'absence_courte'          => 'changement de fenêtre détecté',
    'absence_longue'          => 'changement de fenêtre prolongé détecté',
    'plein_ecran_quitte'      => 'sortie du plein écran détectée',
    'copier_coller'           => 'copier-coller détecté',
    'clic_droit'              => 'clic droit détecté',
    'outils_dev'              => 'tentative d’inspection détectée',
    'deuxieme_onglet'         => 'deuxième onglet détecté',
    'redimensionnement'       => 'redimensionnement de la fenêtre détecté',
    'rafale_apres_inactivite' => 'rafale de réponses inhabituelle détectée',
    'changement_ip'           => 'changement d’adresse IP détecté',
    'changement_empreinte'    => 'changement d’appareil ou de navigateur détecté',
    'sessions_simultanees'    => 'connexion simultanée sur un autre appareil détectée',
];

/** Libellés de l'administration, pour la chronologie (événements sans points compris). */
const SURVEILLANCE_LIBELLES_ADMIN = [
    'absence_courte'          => 'Onglet ou fenêtre quitté (< 10 s)',
    'absence_longue'          => 'Onglet ou fenêtre quitté (≥ 10 s)',
    'plein_ecran_quitte'      => 'Sortie du plein écran',
    'copier_coller'           => 'Copier / coller',
    'clic_droit'              => 'Clic droit',
    'outils_dev'              => 'Outils de développement (F12, Ctrl+Maj+I…)',
    'deuxieme_onglet'         => 'Deuxième onglet ouvert',
    'redimensionnement'       => 'Fenêtre redimensionnée',
    'rafale_apres_inactivite' => 'Rafale après inactivité',
    'changement_ip'           => 'Changement d’adresse IP',
    'changement_empreinte'    => 'Changement d’empreinte du navigateur',
    'sessions_simultanees'    => 'Sessions simultanées',
    'alerte_rouge'            => 'Passage au rouge : administration prévenue',
    'alerte_ignoree'          => 'Alerte ignorée par l’organisation (score remis à 0)',
    'signalement_prioritaire' => 'Signalement prioritaire (3 incidents ou plus)',
    'reglement_accepte'       => 'Règlement de surveillance accepté',
    'nouvelle_session'        => 'Connexion',
];

/** Événements que le navigateur a le droit d'envoyer. */
const SURVEILLANCE_TYPES_CLIENT = [
    'absence', 'plein_ecran_quitte', 'copier_coller', 'clic_droit', 'outils_dev', 'deuxieme_onglet',
    'redimensionnement', 'rafale_apres_inactivite',
];

/** Actions de l'administration (journal admin_actions). */
const SURVEILLANCE_ACTIONS = [
    'ignorer'     => 'Alerte ignorée (faux positif)',
    'message'     => 'Message envoyé via la mascotte',
    'pause'       => 'Session mise en pause',
    'reprise'     => 'Session reprise',
    'disqualifier' => 'Disqualification',
    'requalifier' => 'Disqualification levée',
    'purge'       => 'Données de surveillance supprimées',
];

/** Niveau d'un score : vert (normal), orange (à surveiller), rouge (suspect). */
function surveillance_niveau(int $score): string
{
    if ($score >= SURVEILLANCE['seuil_rouge']) {
        return 'rouge';
    }

    return $score >= SURVEILLANCE['seuil_orange'] ? 'orange' : 'vert';
}

/** Score après décroissance : −1 point par tranche de N minutes sans incident. */
function surveillance_score_effectif(int $score, ?int $secondesDepuis): int
{
    if ($score <= 0 || $secondesDepuis === null) {
        return max(0, $score);
    }
    $baisse = intdiv(max(0, $secondesDepuis), SURVEILLANCE['decroissance_minutes'] * 60);

    return max(0, $score - $baisse);
}

/** Identifiant de la session PHP, haché : la vraie valeur du cookie n'est jamais stockée. */
function surveillance_session_id(): string
{
    return session_status() === PHP_SESSION_ACTIVE ? hash('sha256', session_id()) : '';
}

/** Navigateur déclaré par la requête (tronqué). */
function surveillance_navigateur(): string
{
    return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

/**
 * Score actuel d'un joueur, décroissance appliquée :
 * ['score' => int, 'niveau' => string, 'alerte_non_lue' => ?int].
 */
function surveillance_score(int $joueur): array
{
    $stmt = db()->prepare(
        'SELECT score, alerte_non_lue, TIMESTAMPDIFF(SECOND, dernier_incident, UTC_TIMESTAMP()) AS depuis
         FROM fraud_scores WHERE player_id = ? LIMIT 1'
    );
    $stmt->execute([$joueur]);
    $ligne = $stmt->fetch();
    $score = $ligne ? surveillance_score_effectif((int) $ligne['score'], $ligne['depuis'] === null ? null : (int) $ligne['depuis']) : 0;

    return [
        'score' => $score,
        'niveau' => surveillance_niveau($score),
        'alerte_non_lue' => $ligne && $ligne['alerte_non_lue'] !== null ? (int) $ligne['alerte_non_lue'] : null,
    ];
}

/**
 * Enregistre un événement et met le score à jour (transaction : deux
 * événements simultanés ne s'écrasent pas). Renvoie
 * ['id', 'points', 'score', 'niveau', 'ancien_niveau'].
 *
 * $type : clé de SURVEILLANCE['poids'] (des points), ou événement sans
 *         points (alerte_rouge, reglement_accepte, nouvelle_session).
 */
function surveillance_enregistrer(int $joueur, string $type, array $details = []): array
{
    $points = (int) (SURVEILLANCE['poids'][$type] ?? 0);
    if ($points > 0 && !isset($details['jeu'])) {
        $jeu = surveillance_jeu_courant();
        if ($jeu !== null) {
            $details['jeu'] = $jeu;
        }
    }
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $pdo->prepare(
            "INSERT IGNORE INTO fraud_scores (player_id, score, level, updated_at) VALUES (?, 0, 'vert', UTC_TIMESTAMP())"
        )->execute([$joueur]);

        $stmt = $pdo->prepare(
            'SELECT score, level, TIMESTAMPDIFF(SECOND, dernier_incident, UTC_TIMESTAMP()) AS depuis
             FROM fraud_scores WHERE player_id = ? FOR UPDATE'
        );
        $stmt->execute([$joueur]);
        $ligne = $stmt->fetch();
        $avant = surveillance_score_effectif((int) $ligne['score'], $ligne['depuis'] === null ? null : (int) $ligne['depuis']);
        $ancienNiveau = surveillance_niveau($avant);
        $apres = min(SURVEILLANCE['score_max'], $avant + $points);
        $niveau = surveillance_niveau($apres);

        $pdo->prepare(
            'INSERT INTO fraud_events (player_id, session_id, type, details, ip, points, score_apres, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())'
        )->execute([
            $joueur,
            surveillance_session_id(),
            $type,
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
            securite_ip(),
            $points,
            $apres,
        ]);
        $id = (int) $pdo->lastInsertId();

        if ($points > 0) {
            // Nouveau point de départ de la décroissance : maintenant.
            $pdo->prepare(
                'UPDATE fraud_scores SET score = ?, level = ?, updated_at = UTC_TIMESTAMP(), dernier_incident = UTC_TIMESTAMP()
                 WHERE player_id = ?'
            )->execute([$apres, $niveau, $joueur]);

            // 3e incident (depuis la dernière alerte ignorée) : signalement
            // prioritaire à l'organisateur, une seule fois.
            if (surveillance_incidents($joueur) === SURVEILLANCE['incidents_prioritaires']) {
                $pdo->prepare(
                    "INSERT INTO fraud_events (player_id, session_id, type, details, ip, points, score_apres, created_at)
                     VALUES (?, ?, 'signalement_prioritaire', ?, ?, 0, ?, UTC_TIMESTAMP())"
                )->execute([$joueur, surveillance_session_id(), json_encode(['declencheur' => $type]), securite_ip(), $apres]);
            }

            // Passage au rouge : notification immédiate de l'administration
            // (un événement que sa page reçoit en direct), alerte de la mascotte.
            if ($niveau === 'rouge' && $ancienNiveau !== 'rouge') {
                $pdo->prepare(
                    "INSERT INTO fraud_events (player_id, session_id, type, details, ip, points, score_apres, created_at)
                     VALUES (?, ?, 'alerte_rouge', ?, ?, 0, ?, UTC_TIMESTAMP())"
                )->execute([$joueur, surveillance_session_id(), json_encode(['declencheur' => $type]), securite_ip(), $apres]);
                $alerte = (int) $pdo->lastInsertId();
                $pdo->prepare('UPDATE fraud_scores SET alerte_non_lue = ? WHERE player_id = ?')->execute([$alerte, $joueur]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return ['id' => $id, 'points' => $points, 'score' => $apres, 'niveau' => $niveau, 'ancien_niveau' => $ancienNiveau];
}

/**
 * Contrôle serveur, à chaque requête d'un joueur connecté (auth_etudiant()) :
 *   - session inconnue : on l'enregistre ; si une autre session du même
 *     compte est encore active, « sessions simultanées » et l'ancienne
 *     est déconnectée ;
 *   - adresse IP ou navigateur différents de ceux de la session : signalés.
 *
 * Renvoie false si CETTE session a été fermée (le compte a été ouvert
 * ailleurs depuis) : l'appelant déconnecte alors le joueur.
 * Les administrateurs ne sont pas surveillés.
 */
function surveillance_controler_session(array $etudiant): bool
{
    if (PHP_SAPI === 'cli' || ($etudiant['role'] ?? 'joueur') === 'admin') {
        return true;
    }
    $sid = surveillance_session_id();
    if ($sid === '') {
        return true;
    }
    $joueur = (int) $etudiant['id_etudiant'];
    $ip = securite_ip();
    $navigateur = surveillance_navigateur();

    try {
        $stmt = db()->prepare(
            'SELECT id, ip, user_agent, revoquee, TIMESTAMPDIFF(SECOND, last_seen, UTC_TIMESTAMP()) AS depuis
             FROM fraud_sessions WHERE session_id = ? LIMIT 1'
        );
        $stmt->execute([$sid]);
        $session = $stmt->fetch();

        if ($session && (int) $session['revoquee'] === 1) {
            return false;
        }

        if (!$session) {
            db()->prepare(
                'INSERT INTO fraud_sessions (player_id, session_id, ip, user_agent, created_at, last_seen)
                 VALUES (?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            )->execute([$joueur, $sid, $ip, $navigateur]);
            surveillance_enregistrer($joueur, 'nouvelle_session', ['navigateur' => mb_substr($navigateur, 0, 120)]);

            // Une autre session du compte sert encore : signalée, puis fermée.
            $autres = db()->prepare(
                'SELECT id, ip FROM fraud_sessions
                 WHERE player_id = ? AND session_id <> ? AND revoquee = 0
                   AND last_seen >= UTC_TIMESTAMP() - INTERVAL ? MINUTE'
            );
            $autres->execute([$joueur, $sid, SURVEILLANCE['session_active_minutes']]);
            $anciennes = $autres->fetchAll();
            if ($anciennes !== []) {
                surveillance_enregistrer($joueur, 'sessions_simultanees', [
                    'anciennes_ip' => implode(', ', array_unique(array_column($anciennes, 'ip'))),
                ]);
                $fermer = db()->prepare(
                    "UPDATE fraud_sessions SET revoquee = 1, fin = UTC_TIMESTAMP(), motif_fin = 'ouverte ailleurs' WHERE id = ?"
                );
                foreach ($anciennes as $ancienne) {
                    $fermer->execute([(int) $ancienne['id']]);
                }
            }

            return true;
        }

        if ($session['ip'] !== $ip) {
            surveillance_enregistrer($joueur, 'changement_ip', ['avant' => $session['ip'], 'apres' => $ip]);
            db()->prepare('UPDATE fraud_sessions SET ip = ? WHERE id = ?')->execute([$ip, (int) $session['id']]);
        }
        if ($session['user_agent'] !== $navigateur) {
            surveillance_enregistrer($joueur, 'changement_empreinte', [
                'quoi' => 'navigateur',
                'avant' => mb_substr((string) $session['user_agent'], 0, 120),
                'apres' => mb_substr($navigateur, 0, 120),
            ]);
            db()->prepare('UPDATE fraud_sessions SET user_agent = ? WHERE id = ?')->execute([$navigateur, (int) $session['id']]);
        }

        // Présence : au plus une écriture toutes les 30 secondes.
        if ((int) $session['depuis'] >= 30) {
            db()->prepare('UPDATE fraud_sessions SET last_seen = UTC_TIMESTAMP() WHERE id = ?')->execute([(int) $session['id']]);
        }
    } catch (PDOException $e) {
        // Tables absentes ou base indisponible : la surveillance ne bloque jamais le site.
        error_log('[surveillance] ' . $e->getMessage());
    }

    return true;
}

/**
 * Empreinte envoyée par le navigateur (langue, écran, fuseau horaire) :
 * notée la première fois, comparée ensuite.
 */
function surveillance_empreinte(int $joueur, array $empreinte): void
{
    $propre = [];
    foreach (['langue' => 35, 'ecran' => 20, 'fuseau' => 60] as $cle => $longueur) {
        $propre[$cle] = mb_substr(trim((string) ($empreinte[$cle] ?? '')), 0, $longueur);
    }
    $sid = surveillance_session_id();

    $stmt = db()->prepare('SELECT id, empreinte FROM fraud_sessions WHERE session_id = ? LIMIT 1');
    $stmt->execute([$sid]);
    $session = $stmt->fetch();
    if (!$session) {
        return;
    }
    $json = json_encode($propre, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($session['empreinte'] === null) {
        db()->prepare('UPDATE fraud_sessions SET empreinte = ? WHERE id = ?')->execute([$json, (int) $session['id']]);
        return;
    }

    $avant = json_decode((string) $session['empreinte'], true) ?: [];
    $differences = array_keys(array_diff_assoc($propre, $avant));
    if ($differences !== []) {
        surveillance_enregistrer($joueur, 'changement_empreinte', [
            'quoi' => implode(', ', $differences),
            'avant' => json_encode(array_intersect_key($avant, array_flip($differences)), JSON_UNESCAPED_UNICODE),
            'apres' => json_encode(array_intersect_key($propre, array_flip($differences)), JSON_UNESCAPED_UNICODE),
        ]);
        db()->prepare('UPDATE fraud_sessions SET empreinte = ? WHERE id = ?')->execute([$json, (int) $session['id']]);
    }
}

/** Déconnexion volontaire : la session n'est plus « active » (pas de faux « sessions simultanées »). */
function surveillance_fin_session(): void
{
    $sid = surveillance_session_id();
    if ($sid === '') {
        return;
    }
    try {
        db()->prepare(
            "UPDATE fraud_sessions SET revoquee = 1, fin = UTC_TIMESTAMP(), motif_fin = 'déconnexion' WHERE session_id = ? AND revoquee = 0"
        )->execute([$sid]);
    } catch (PDOException $e) {
        error_log('[surveillance] ' . $e->getMessage());
    }
}

/**
 * Événement envoyé par le navigateur : validé, classé, enregistré.
 * Renvoie le résultat de surveillance_enregistrer(), ou null si refusé.
 */
function surveillance_evenement_client(int $joueur, array $evenement): ?array
{
    $type = (string) ($evenement['type'] ?? '');
    if (!in_array($type, SURVEILLANCE_TYPES_CLIENT, true)) {
        return null;
    }

    // Détails : quelques valeurs simples, tronquées.
    $details = [];
    foreach ((array) ($evenement['details'] ?? []) as $cle => $valeur) {
        if (count($details) >= 8 || !is_string($cle) || !preg_match('/^[a-z_]{1,30}$/', $cle)) {
            continue;
        }
        if (is_scalar($valeur)) {
            $details[$cle] = is_string($valeur) ? mb_substr($valeur, 0, 120) : $valeur;
        }
    }

    $duree = filter_var($evenement['duree'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 86400000]]);
    if ($duree !== false && $duree !== null) {
        $details['duree_ms'] = $duree;
    }
    $horodatage = filter_var($evenement['timestamp'] ?? null, FILTER_VALIDATE_INT);
    if ($horodatage !== false && $horodatage !== null) {
        $details['horodatage_client'] = gmdate('Y-m-d H:i:s', intdiv($horodatage, 1000));
    }

    if ($type === 'absence') {
        $secondes = (int) (($details['duree_ms'] ?? 0) / 1000);
        $type = $secondes >= SURVEILLANCE['absence_longue_s'] ? 'absence_longue' : 'absence_courte';
    }

    return surveillance_enregistrer($joueur, $type, $details);
}

/**
 * Ce que la mascotte doit dire, d'après le serveur : avertissements des
 * nouveaux événements, alerte rouge non lue, messages de l'administration.
 * Chaque avertissement n'est remis qu'une fois par session.
 */
function surveillance_notifications(int $joueur): array
{
    $notes = [];
    $vu = (int) ($_SESSION['surveillance_vu'] ?? 0);

    $stmt = db()->prepare(
        'SELECT id, type FROM fraud_events WHERE player_id = ? AND points > 0 AND id > ? ORDER BY id DESC LIMIT 5'
    );
    $stmt->execute([$joueur, $vu]);
    $nouveaux = $stmt->fetchAll();
    if ($nouveaux !== []) {
        $_SESSION['surveillance_vu'] = (int) $nouveaux[0]['id'];
        // Le plus récent suffit : la mascotte ne récite pas une liste.
        $quoi = SURVEILLANCE_LIBELLES[$nouveaux[0]['type']] ?? 'comportement inhabituel détecté';
        $notes[] = [
            'id' => (int) $nouveaux[0]['id'],
            'genre' => 'avertissement',
            'type' => (string) $nouveaux[0]['type'],
            'quoi' => $quoi,
            'n' => surveillance_incidents($joueur),   // 1er, 2e, 3e incident… : le ton de END en dépend
        ];
    } elseif ($vu === 0) {
        // Première visite : on ne ressort pas les avertissements d'une session précédente.
        $max = db()->prepare('SELECT COALESCE(MAX(id), 0) FROM fraud_events WHERE player_id = ?');
        $max->execute([$joueur]);
        $_SESSION['surveillance_vu'] = (int) $max->fetchColumn();
    }

    $etat = surveillance_score($joueur);
    if ($etat['alerte_non_lue'] !== null) {
        $notes[] = ['id' => $etat['alerte_non_lue'], 'genre' => 'alerte'];
    }

    $messages = db()->prepare(
        'SELECT id, message FROM fraud_messages WHERE player_id = ? AND lu_le IS NULL ORDER BY id ASC LIMIT 3'
    );
    $messages->execute([$joueur]);
    foreach ($messages->fetchAll() as $message) {
        $notes[] = ['id' => (int) $message['id'], 'genre' => 'message', 'texte' => (string) $message['message']];
    }

    return ['niveau' => $etat['niveau'], 'notes' => $notes];
}

/** Le joueur a cliqué « J'ai compris » : alerte rouge et messages lus. */
function surveillance_accuser(int $joueur, bool $alerte, array $messages): void
{
    if ($alerte) {
        db()->prepare('UPDATE fraud_scores SET alerte_non_lue = NULL WHERE player_id = ?')->execute([$joueur]);
    }
    $ids = array_values(array_filter(array_map('intval', array_slice($messages, 0, 10)), fn ($id) => $id > 0));
    if ($ids !== []) {
        $marques = implode(',', array_fill(0, count($ids), '?'));
        db()->prepare("UPDATE fraud_messages SET lu_le = UTC_TIMESTAMP() WHERE player_id = ? AND lu_le IS NULL AND id IN ($marques)")
            ->execute([$joueur, ...$ids]);
    }
}

/** Fin de l'épreuve (fenêtre de Code Challenge, cc_config), au format ISO UTC ; null si inconnue. */
function surveillance_fin_epreuve(): ?string
{
    try {
        $fin = db()->query('SELECT fermeture FROM cc_config WHERE id = 1')->fetchColumn();
    } catch (PDOException $e) {
        return null;
    }

    return $fin ? str_replace(' ', 'T', (string) $fin) . 'Z' : null;
}

/** Journal des décisions de l'administration. */
function surveillance_journal_admin(int $admin, ?int $joueur, string $action, string $motif): void
{
    db()->prepare(
        'INSERT INTO admin_actions (admin_id, player_id, action, motif, created_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())'
    )->execute([$admin, $joueur, $action, mb_substr($motif, 0, 500)]);
}

/**
 * Suppression de toutes les données de surveillance (après la fin du
 * hackathon et la publication des résultats). Garde une trace de la purge.
 */
function surveillance_purger(int $admin): void
{
    $pdo = db();
    foreach (['fraud_events', 'fraud_scores', 'fraud_sessions', 'fraud_messages', 'admin_actions'] as $table) {
        $pdo->exec("DELETE FROM `$table`");
    }
    $pdo->exec('UPDATE etudiants SET reglement_accepte_le = NULL, en_pause = 0');
    surveillance_journal_admin($admin, null, 'purge', 'Fin du hackathon : données de surveillance effacées.');
}

/**
 * Balises de la mascotte et du détecteur (fin de <body>), pour un joueur.
 * $contexte : 'epreuve' (page d'un jeu : tout est surveillé) ou 'tableau'
 *             (dashboard et pages de l'espace : session et onglets seulement).
 *             Pour un administrateur : 'apercu' (mascotte seule, aucun envoi).
 */
function surveillance_balises(?array $etudiant, string $contexte = 'tableau', bool $accueil = false): void
{
    if ($etudiant === null) {
        return;
    }
    // Administrateur : la mascotte s'affiche en aperçu, sans rien surveiller ni envoyer.
    if (($etudiant['role'] ?? 'joueur') === 'admin') {
        $contexte = 'apercu';
    }
    // Message de présentation : à l'arrivée sur le dashboard et au début de chaque jeu.
    if ($contexte === 'epreuve' || ($contexte === 'apercu' && filiere_du_script() !== null)) {
        $accueil = true;
    }
    $filiere = filiere_courante() ?? (string) $etudiant['filiere'];
    $prenom = trim(explode(' ', trim((string) $etudiant['prenoms']))[0] ?? '');
    ?>
  <link rel="stylesheet" href="<?= e(espace_url($filiere, asset('css/mascotte.css'))) ?>">
  <div id="surveillance" hidden
    data-api="<?= e(espace_url($filiere, 'api/surveillance.php')) ?>"
    data-jeton="<?= e(auth_jeton()) ?>"
    data-joueur="<?= (int) $etudiant['id_etudiant'] ?>"
    data-prenom="<?= e($prenom !== '' ? $prenom : profil_nom($etudiant)) ?>"
    data-contexte="<?= e($contexte) ?>"
    data-accueil="<?= $accueil ? '1' : '0' ?>"
    data-fin="<?= e((string) surveillance_fin_epreuve()) ?>"
    data-battement="<?= (int) SURVEILLANCE['battement_s'] ?>"
    data-accent="<?= e(filiere_info($filiere, 'accent')) ?>"
    data-avatar="<?= e(espace_url($filiere, asset('assets/mascotte/end-avatar.jpg'))) ?>"
    data-jeu="<?= e((string) surveillance_jeu_courant()) ?>"
    data-page="<?= e(basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '.php')) ?>"
    data-filiere-nom="<?= e(filiere_nom($filiere)) ?>"></div>
  <script src="<?= e(espace_url($filiere, asset('js/end-messages.js'))) ?>" defer></script>
  <script src="<?= e(espace_url($filiere, asset('js/surveillance.js'))) ?>" defer></script>
<?php
}

/**
 * Nombre de joueurs signalés en ce moment (pastille du menu de l'organisateur) :
 * 3 incidents ou plus depuis la dernière alerte ignorée, ou score au rouge.
 */
function surveillance_nombre_rouges(): int
{
    try {
        $signales = db()->query(
            "SELECT f.player_id FROM fraud_events f
             WHERE f.points > 0
               AND f.id > COALESCE((SELECT MAX(g.id) FROM fraud_events g WHERE g.player_id = f.player_id AND g.type = 'alerte_ignoree'), 0)
             GROUP BY f.player_id HAVING COUNT(*) >= " . (int) SURVEILLANCE['incidents_prioritaires']
        )->fetchAll(PDO::FETCH_COLUMN);
        $lignes = db()->query(
            'SELECT player_id, score, TIMESTAMPDIFF(SECOND, dernier_incident, UTC_TIMESTAMP()) AS depuis
             FROM fraud_scores WHERE score >= ' . (int) SURVEILLANCE['seuil_rouge']
        )->fetchAll();
    } catch (PDOException $e) {
        return 0;
    }
    $ids = array_flip(array_map('intval', $signales));
    foreach ($lignes as $ligne) {
        $score = surveillance_score_effectif((int) $ligne['score'], $ligne['depuis'] === null ? null : (int) $ligne['depuis']);
        if (surveillance_niveau($score) === 'rouge') {
            $ids[(int) $ligne['player_id']] = true;
        }
    }

    return count($ids);
}

/**
 * Nombre d'incidents du joueur (événements qui comptent des points),
 * depuis la dernière alerte ignorée par l'organisation.
 */
function surveillance_incidents(int $joueur): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM fraud_events
         WHERE player_id = ? AND points > 0
           AND id > COALESCE((SELECT MAX(id) FROM fraud_events WHERE player_id = ? AND type = 'alerte_ignoree'), 0)"
    );
    $stmt->execute([$joueur, $joueur]);

    return (int) $stmt->fetchColumn();
}

/**
 * Jeu en cours : celui de la page demandée, ou, pour un appel d'API, celui
 * de la page qui l'a envoyé (en-tête Referer). null hors d'un jeu.
 */
function surveillance_jeu_courant(): ?string
{
    static $jeux = null;
    $chemins = [espace_chemin()];
    $referer = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
    if ($referer !== '') {
        $racine = site_racine();
        $chemins[] = strncmp($referer, $racine, strlen($racine)) === 0 ? substr($referer, strlen($racine)) : ltrim($referer, '/');
    }

    try {
        $jeux ??= db()->query("SELECT nom_jeu, chemin FROM jeux WHERE chemin IS NOT NULL AND chemin <> ''")->fetchAll();
    } catch (PDOException $e) {
        return null;
    }
    foreach ($chemins as $chemin) {
        $chemin = (string) preg_replace('#^(igl|agro|mine)/#', '', rawurldecode($chemin));
        foreach ($jeux as $jeu) {
            $dossier = (string) $jeu['chemin'];
            if ($chemin === $dossier || str_starts_with($chemin, rtrim($dossier, '/') . '/') || $chemin === rtrim($dossier, '/')) {
                return jeu_libelle((string) $jeu['nom_jeu']);
            }
        }
    }

    return null;
}

/** Le compte est-il celui de l'organisateur (seul à voir la page de surveillance) ? */
function surveillance_est_organisateur(?array $etudiant): bool
{
    if ($etudiant === null || ($etudiant['role'] ?? 'joueur') !== 'admin') {
        return false;
    }
    $organisateur = mb_strtolower(trim((string) SURVEILLANCE['organisateur_email']));

    return $organisateur === '' || mb_strtolower((string) ($etudiant['email'] ?? '')) === $organisateur;
}
