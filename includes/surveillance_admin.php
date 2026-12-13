<?php
/**
 * includes/surveillance_admin.php — données et gabarits de la page
 * admin-surveillance.php (liste en direct, fiche d'un joueur).
 *
 * Les heures sont en UTC, c'est-à-dire l'heure de la Côte d'Ivoire.
 */

declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Joueurs (pas les administrateurs) avec leur score actuel, du plus
 * suspect au moins suspect. $filiere null = toutes les filières.
 */
function surveillance_liste(?string $filiere): array
{
    $sql = 'SELECT e.id_etudiant, e.nom, e.prenoms, e.pseudo, e.filiere, e.statut_competition, e.en_pause, e.banni,
                   e.derniere_activite, e.reglement_accepte_le,
                   s.score, TIMESTAMPDIFF(SECOND, s.dernier_incident, UTC_TIMESTAMP()) AS depuis,
                   (SELECT COUNT(*) FROM fraud_events f WHERE f.player_id = e.id_etudiant AND f.points > 0
                      AND f.id > COALESCE((SELECT MAX(g.id) FROM fraud_events g
                                           WHERE g.player_id = e.id_etudiant AND g.type = \'alerte_ignoree\'), 0)) AS incidents,
                   (SELECT MAX(f.created_at) FROM fraud_events f WHERE f.player_id = e.id_etudiant AND f.points > 0) AS dernier
            FROM etudiants e
            LEFT JOIN fraud_scores s ON s.player_id = e.id_etudiant
            WHERE e.role = \'joueur\'' . ($filiere !== null ? ' AND e.filiere = ?' : '');
    $stmt = db()->prepare($sql);
    $stmt->execute($filiere !== null ? [$filiere] : []);

    $joueurs = [];
    foreach ($stmt->fetchAll() as $ligne) {
        $score = surveillance_score_effectif((int) ($ligne['score'] ?? 0), $ligne['depuis'] === null ? null : (int) $ligne['depuis']);
        $joueurs[] = [
            'id' => (int) $ligne['id_etudiant'],
            'nom' => profil_nom($ligne),
            'filiere' => strtolower((string) $ligne['filiere']),
            'score' => $score,
            'niveau' => surveillance_niveau($score),
            'incidents' => (int) $ligne['incidents'],
            'dernier' => $ligne['dernier'] !== null ? (string) $ligne['dernier'] : null,
            'statut' => surveillance_statut($ligne),
            'en_ligne' => profil_est_en_ligne($ligne['derniere_activite']),
            'reglement' => $ligne['reglement_accepte_le'] !== null,
        ];
    }
    // Du plus suspect au moins suspect : nombre d'incidents, puis score de risque.
    usort($joueurs, fn ($a, $b) => [$b['incidents'], $b['score'], $a['nom']] <=> [$a['incidents'], $a['score'], $b['nom']]);

    return $joueurs;
}

/** Situation du compte vue par l'organisation : disqualifié, en pause, suspendu, ou en compétition. */
function surveillance_statut(array $ligne): string
{
    if (($ligne['statut_competition'] ?? '') === 'Elimine') {
        return 'Éliminé';
    }
    if ((int) ($ligne['banni'] ?? 0) === 1) {
        return 'Suspendu';
    }
    if ((int) ($ligne['en_pause'] ?? 0) === 1) {
        return 'En pause';
    }

    return 'En compétition';
}

/** Date UTC courte : « 15/12 14:05:09 ». */
function surveillance_date(?string $date, bool $secondes = true): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $t = strtotime($date . ' UTC');

    return $t ? gmdate($secondes ? 'd/m H:i:s' : 'd/m H:i', $t) : '—';
}

/** Pastille de niveau. */
function surveillance_pastille(string $niveau): string
{
    $libelles = ['vert' => 'Normal', 'orange' => 'À surveiller', 'rouge' => 'Suspect'];

    return '<span class="surv-pastille surv-pastille--' . e($niveau) . '">' . e($libelles[$niveau] ?? $niveau) . '</span>';
}

/** Lignes du tableau en direct (rendues ici, remplacées telles quelles par js/admin-surveillance.js). */
function surveillance_lignes_html(array $joueurs): string
{
    if ($joueurs === []) {
        return '<tr class="adm-vide"><td colspan="7">Aucun joueur dans cette filière.</td></tr>';
    }
    $html = '';
    foreach ($joueurs as $j) {
        $signale = $j['incidents'] >= SURVEILLANCE['incidents_prioritaires'];
        $html .= '<tr class="surv-ligne surv-ligne--' . e($j['niveau']) . ($signale ? ' surv-ligne--signale' : '') . '" data-score="' . $j['score'] . '" data-nom="'
            . e(mb_strtolower($j['nom'])) . '" data-incidents="' . $j['incidents'] . '" data-filiere="' . e($j['filiere']) . '">'
            . '<td><a class="surv-joueur" href="admin/surveillance?joueur=' . $j['id'] . '">' . e($j['nom']) . '</a>'
            . ($j['en_ligne'] ? ' <span class="surv-enligne">en ligne</span>' : '') . '</td>'
            . '<td>' . e(filiere_nom($j['filiere'])) . '</td>'
            . '<td class="surv-score">' . $j['score'] . '</td>'
            . '<td>' . surveillance_pastille($j['niveau']) . '</td>'
            . '<td class="surv-nb">' . $j['incidents'] . '</td>'
            . '<td>' . e(surveillance_date($j['dernier'])) . '</td>'
            . '<td>' . e($j['statut']) . ($j['reglement'] ? '' : ' <span class="surv-discret">· règlement non accepté</span>') . '</td>'
            . '</tr>';
    }

    return $html;
}

/** Passages au rouge survenus après l'alerte $apres (notifications de la page). */
function surveillance_alertes(int $apres): array
{
    $stmt = db()->prepare(
        "SELECT f.id, f.type, f.player_id, f.created_at, e.nom, e.prenoms, e.pseudo, e.filiere
         FROM fraud_events f JOIN etudiants e ON e.id_etudiant = f.player_id
         WHERE f.type IN ('alerte_rouge', 'signalement_prioritaire') AND f.id > ? ORDER BY f.id ASC LIMIT 20"
    );
    $stmt->execute([$apres]);

    return array_map(fn ($a) => [
        'id' => (int) $a['id'],
        'motif' => $a['type'] === 'signalement_prioritaire' ? 'trois incidents ou plus' : 'score au rouge',
        'joueur' => (int) $a['player_id'],
        'nom' => profil_nom($a),
        'filiere' => filiere_nom(strtolower((string) $a['filiere'])),
        'heure' => surveillance_date((string) $a['created_at']),
    ], $stmt->fetchAll());
}

/** Dernière alerte rouge connue (point de départ des notifications). */
function surveillance_derniere_alerte(): int
{
    return (int) db()->query("SELECT COALESCE(MAX(id), 0) FROM fraud_events WHERE type IN ('alerte_rouge', 'signalement_prioritaire')")->fetchColumn();
}

/** Navigateur et système lisibles : « Chrome 131 · Windows ». */
function surveillance_appareil(string $ua): string
{
    $navigateur = 'Navigateur inconnu';
    foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Version/' => 'Safari'] as $marque => $nom) {
        if (preg_match('#' . preg_quote($marque, '#') . '(\d+)#', $ua, $m)) {
            $navigateur = $nom . ' ' . $m[1];
            break;
        }
    }
    $systeme = match (true) {
        str_contains($ua, 'Android') => 'Android',
        str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
        str_contains($ua, 'Windows') => 'Windows',
        str_contains($ua, 'Mac OS') => 'macOS',
        str_contains($ua, 'Linux') => 'Linux',
        default => 'système inconnu',
    };

    return $navigateur . ' · ' . $systeme;
}

/** Détails d'un événement, en clair. */
function surveillance_details(array $details): string
{
    $libelles = [
        'via' => 'par', 'action' => 'action', 'zone' => 'zone', 'autre' => 'autre onglet', 'avant' => 'avant',
        'apres' => 'après', 'ecran' => 'écran', 'inactif_s' => 'inactif (s)', 'actions' => 'réponses', 'quoi' => 'quoi',
        'anciennes_ip' => 'autres IP', 'declencheur' => 'déclencheur', 'navigateur' => 'navigateur', 'fermeture' => 'page fermée',
    ];
    $morceaux = [];
    foreach ($details as $cle => $valeur) {
        if (in_array($cle, ['duree_ms', 'horodatage_client'], true)) {
            continue;
        }
        if ($cle === 'navigateur' && is_string($valeur)) {
            $valeur = surveillance_appareil($valeur);
        }
        if ($cle === 'declencheur' && is_string($valeur)) {
            $valeur = SURVEILLANCE_LIBELLES_ADMIN[$valeur] ?? $valeur;
        }
        $morceaux[] = ($libelles[$cle] ?? $cle) . ' : ' . (is_bool($valeur) ? ($valeur ? 'oui' : 'non') : (string) $valeur);
    }

    return implode(' · ', $morceaux);
}

/** Durée lisible : « 12,4 s », « 3 min 05 s ». */
function surveillance_duree(?int $ms): string
{
    if ($ms === null) {
        return '';
    }
    if ($ms < 60000) {
        return str_replace('.', ',', (string) round($ms / 1000, 1)) . ' s';
    }
    $s = intdiv($ms, 1000);

    return intdiv($s, 60) . ' min ' . sprintf('%02d', $s % 60) . ' s';
}

/** Tout ce que la fiche d'un joueur affiche. null si ce n'est pas un joueur. */
function surveillance_fiche(int $joueur): ?array
{
    $stmt = db()->prepare(
        "SELECT id_etudiant, nom, prenoms, pseudo, email, filiere, statut_competition, en_pause, banni,
                derniere_activite, reglement_accepte_le
         FROM etudiants WHERE id_etudiant = ? AND role = 'joueur' LIMIT 1"
    );
    $stmt->execute([$joueur]);
    $compte = $stmt->fetch();
    if (!$compte) {
        return null;
    }

    $evenements = db()->prepare(
        'SELECT id, type, details, ip, points, score_apres, created_at FROM fraud_events
         WHERE player_id = ? ORDER BY id DESC LIMIT 500'
    );
    $evenements->execute([$joueur]);

    $sessions = db()->prepare(
        'SELECT ip, user_agent, empreinte, created_at, last_seen, revoquee, fin, motif_fin FROM fraud_sessions
         WHERE player_id = ? ORDER BY id DESC LIMIT 50'
    );
    $sessions->execute([$joueur]);

    $actions = db()->prepare(
        'SELECT a.action, a.motif, a.created_at, e.nom, e.prenoms, e.pseudo FROM admin_actions a
         LEFT JOIN etudiants e ON e.id_etudiant = a.admin_id
         WHERE a.player_id = ? ORDER BY a.id DESC LIMIT 100'
    );
    $actions->execute([$joueur]);

    $messages = db()->prepare('SELECT message, created_at, lu_le FROM fraud_messages WHERE player_id = ? ORDER BY id DESC LIMIT 20');
    $messages->execute([$joueur]);

    return [
        'compte' => $compte,
        'etat' => surveillance_score($joueur),
        'evenements' => $evenements->fetchAll(),
        'sessions' => $sessions->fetchAll(),
        'actions' => $actions->fetchAll(),
        'messages' => $messages->fetchAll(),
    ];
}

/** Journal général des décisions (page liste). */
function surveillance_journal(int $limite = 30): array
{
    return db()->query(
        'SELECT a.action, a.motif, a.created_at, a.player_id,
                ad.nom AS a_nom, ad.prenoms AS a_prenoms, ad.pseudo AS a_pseudo,
                j.nom AS j_nom, j.prenoms AS j_prenoms, j.pseudo AS j_pseudo
         FROM admin_actions a
         LEFT JOIN etudiants ad ON ad.id_etudiant = a.admin_id
         LEFT JOIN etudiants j ON j.id_etudiant = a.player_id
         ORDER BY a.id DESC LIMIT ' . max(1, $limite)
    )->fetchAll();
}

/**
 * Courbe du score (SVG) : un point après chaque événement, puis le score
 * actuel (décroissance comprise). Bandes orange et rouge en fond.
 */
function surveillance_courbe(array $evenements, int $scoreActuel): string
{
    $points = [];
    foreach (array_reverse($evenements) as $ev) {
        $t = strtotime($ev['created_at'] . ' UTC');
        if ($t) {
            $points[] = [$t, (int) $ev['score_apres']];
        }
    }
    $points[] = [time(), $scoreActuel];
    $debut = $points[0][0];
    $fin = max($debut + 60, end($points)[0]);

    $l = 640;
    $h = 180;
    $x = fn (int $t) => round(40 + ($t - $debut) / ($fin - $debut) * ($l - 50), 1);
    $y = fn (int $s) => round(10 + (100 - $s) / 100 * ($h - 30), 1);

    // Escalier : le score reste stable entre deux événements.
    $trace = [];
    $precedent = null;
    foreach ($points as [$t, $s]) {
        if ($precedent !== null) {
            $trace[] = $x($t) . ',' . $y($precedent);
        }
        $trace[] = $x($t) . ',' . $y($s);
        $precedent = $s;
    }

    $orange = SURVEILLANCE['seuil_orange'];
    $rouge = SURVEILLANCE['seuil_rouge'];
    $svg = '<svg class="surv-courbe" viewBox="0 0 ' . $l . ' ' . $h . '" role="img" aria-label="Évolution du score de risque, de '
        . e(gmdate('d/m H:i', $debut)) . ' à maintenant ; score actuel ' . $scoreActuel . ' sur 100">';
    $svg .= '<rect x="40" y="' . $y(100) . '" width="' . ($l - 50) . '" height="' . ($y($rouge) - $y(100)) . '" class="surv-courbe__rouge"/>';
    $svg .= '<rect x="40" y="' . $y($rouge) . '" width="' . ($l - 50) . '" height="' . ($y($orange) - $y($rouge)) . '" class="surv-courbe__orange"/>';
    foreach ([0, $orange, $rouge, 100] as $graduation) {
        $svg .= '<text x="32" y="' . ($y($graduation) + 4) . '" class="surv-courbe__texte" text-anchor="end">' . $graduation . '</text>';
        $svg .= '<line x1="40" x2="' . ($l - 10) . '" y1="' . $y($graduation) . '" y2="' . $y($graduation) . '" class="surv-courbe__grille"/>';
    }
    $svg .= '<polyline points="' . implode(' ', $trace) . '" class="surv-courbe__ligne"/>';
    $svg .= '<text x="40" y="' . ($h - 4) . '" class="surv-courbe__texte">' . e(gmdate('d/m H:i', $debut)) . '</text>';
    $svg .= '<text x="' . ($l - 10) . '" y="' . ($h - 4) . '" class="surv-courbe__texte" text-anchor="end">maintenant</text>';

    return $svg . '</svg>';
}

/**
 * Derniers incidents (événements qui comptent des points), du plus récent
 * au plus ancien, avec le jeu en cours et le total d'incidents de l'étudiant.
 */
function surveillance_incidents_liste(?string $filiere, int $limite = 300): array
{
    $sql = "SELECT f.id, f.type, f.details, f.created_at, e.id_etudiant, e.nom, e.prenoms, e.pseudo, e.filiere,
                   (SELECT COUNT(*) FROM fraud_events t WHERE t.player_id = f.player_id AND t.points > 0
                      AND t.id > COALESCE((SELECT MAX(g.id) FROM fraud_events g
                                           WHERE g.player_id = f.player_id AND g.type = 'alerte_ignoree'), 0)) AS total
            FROM fraud_events f JOIN etudiants e ON e.id_etudiant = f.player_id
            WHERE f.points > 0" . ($filiere !== null ? ' AND e.filiere = ?' : '') . '
            ORDER BY f.id DESC LIMIT ' . max(1, $limite);
    $stmt = db()->prepare($sql);
    $stmt->execute($filiere !== null ? [$filiere] : []);

    return array_map(function (array $l): array {
        $details = json_decode((string) $l['details'], true) ?: [];
        return [
            'joueur' => (int) $l['id_etudiant'],
            'nom' => profil_nom($l),
            'filiere' => strtolower((string) $l['filiere']),
            'type' => (string) $l['type'],
            'date' => (string) $l['created_at'],
            'jeu' => (string) ($details['jeu'] ?? ''),
            'total' => (int) $l['total'],
        ];
    }, $stmt->fetchAll());
}

/** Lignes de la liste des incidents (filtrées sur la page par étudiant et par type). */
function surveillance_incidents_html(array $incidents): string
{
    if ($incidents === []) {
        return '<tr class="adm-vide"><td colspan="6">Aucun incident.</td></tr>';
    }
    $html = '';
    foreach ($incidents as $i) {
        $signale = $i['total'] >= SURVEILLANCE['incidents_prioritaires'];
        $html .= '<tr class="surv-incident-ligne' . ($signale ? ' surv-ligne--signale' : '') . '" data-nom="' . e(mb_strtolower($i['nom']))
            . '" data-type="' . e($i['type']) . '">'
            . '<td>' . e(surveillance_date($i['date'])) . '</td>'
            . '<td><a class="surv-joueur" href="admin/surveillance?joueur=' . $i['joueur'] . '">' . e($i['nom']) . '</a></td>'
            . '<td>' . e(filiere_nom($i['filiere'])) . '</td>'
            . '<td>' . e(SURVEILLANCE_LIBELLES_ADMIN[$i['type']] ?? $i['type']) . '</td>'
            . '<td>' . e($i['jeu'] !== '' ? $i['jeu'] : '—') . '</td>'
            . '<td class="surv-nb">' . $i['total'] . '</td>'
            . '</tr>';
    }

    return $html;
}
