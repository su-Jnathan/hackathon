<?php
/**
 * includes/classement.php — données du tableau de bord.
 *
 * Source unique utilisée par deux appelants :
 *   - classement-direct.php, pour le premier affichage (rendu côté serveur) ;
 *   - api/classement.php, pour le rafraîchissement en temps réel (JSON).
 *
 * Les deux affichent donc exactement la même chose.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Nombre de joueurs retenus pour la finale (trait rouge du tableau). */
const CLASSEMENT_FINALISTES = 10;

/** Lignes affichées en direct avant « Voir tout le classement ». */
const CLASSEMENT_LIMITE = 100;

/**
 * Construit le classement complet : un joueur par ligne, une colonne par jeu.
 *
 * @param int|null $moi Identifiant du joueur connecté, pour surligner sa ligne.
 * @return array{jeux: array, joueurs: array, stats: array, finalistes: int, horodatage: string}
 */
function classement_donnees(?int $moi = null): array
{
    $pdo = db();

    // 1. Les épreuves, dans l'ordre d'affichage des colonnes.
    $jeux = [];
    foreach ($pdo->query("SELECT id_jeu, nom_jeu, points_max FROM jeux WHERE chemin LIKE 'agro/%' ORDER BY id_jeu ASC") as $jeu) {
        $jeux[] = [
            'id' => (int) $jeu['id_jeu'],
            'nom' => jeu_libelle((string) $jeu['nom_jeu']),
            'abrege' => jeu_abrege((string) $jeu['nom_jeu']),
            'points_max' => (int) $jeu['points_max'],
        ];
    }

    // 2. Le score de chaque joueur, jeu par jeu.
    $parJoueur = [];
    foreach ($pdo->query("SELECT s.id_etudiant, s.id_jeu, s.points_obtenus FROM scores_jeux s JOIN jeux j ON j.id_jeu = s.id_jeu WHERE j.chemin LIKE 'agro/%'") as $score) {
        $parJoueur[(int) $score['id_etudiant']][(int) $score['id_jeu']] = (int) $score['points_obtenus'];
    }

    // 3. Les joueurs, déjà triés par la vue (total, épreuves jouées, nom).
    $lignes = $pdo->query(
        'SELECT id_etudiant, candidat, filiere, avatar, pseudo, nom, prenoms,
                statut_competition, derniere_activite, total_points, jeux_joues
         FROM tableau_score_agro
         ORDER BY total_points DESC, jeux_joues DESC, candidat ASC'
    )->fetchAll();

    $joueurs = [];
    $enLigne = 0;
    $rang = 0;
    $precedent = null;

    foreach ($lignes as $i => $ligne) {
        $id = (int) $ligne['id_etudiant'];
        $total = (int) $ligne['total_points'];

        // Ex æquo : même total et même nombre d'épreuves = même rang.
        $cle = $total . ':' . (int) $ligne['jeux_joues'];
        if ($cle !== $precedent) {
            $rang = $i + 1;
            $precedent = $cle;
        }

        $scores = [];
        foreach ($jeux as $jeu) {
            $scores[(string) $jeu['id']] = $parJoueur[$id][$jeu['id']] ?? null;
        }

        $actif = profil_est_en_ligne($ligne['derniere_activite']);
        if ($actif) {
            $enLigne++;
        }

        $joueurs[] = [
            'id' => $id,
            'rang' => $rang,
            'nom' => (string) $ligne['candidat'],
            'filiere' => (string) $ligne['filiere'],
            'avatar' => profil_avatar($ligne),
            'initiales' => profil_initiales($ligne),
            'teinte' => profil_teinte($id),
            'en_ligne' => $actif,
            'moi' => $moi !== null && $id === $moi,
            'total' => $total,
            'jeux_joues' => (int) $ligne['jeux_joues'],
            'scores' => $scores,
            'qualifie' => $rang <= CLASSEMENT_FINALISTES && $total > 0,
            'statut' => (string) $ligne['statut_competition'],
        ];
    }

    return [
        'jeux' => $jeux,
        'joueurs' => $joueurs,
        'finalistes' => CLASSEMENT_FINALISTES,
        'stats' => [
            'joueurs' => count($joueurs),
            'en_ligne' => $enLigne,
            'parties' => (int) $pdo->query("SELECT COUNT(*) FROM scores_jeux s JOIN jeux j ON j.id_jeu = s.id_jeu WHERE j.chemin LIKE 'agro/%'")->fetchColumn(),
        ],
        'horodatage' => gmdate('H:i:s'),
    ];
}

/**
 * Phénix du podium, placé devant le nom : or (1er), argent (2e), bronze (3e).
 * Rien au-delà du 3e rang. Un joueur sans point ne monte pas sur le podium.
 *
 * Les flammes (.phenix__feu) restent invisibles ; js/phenix.js ajoute la
 * classe « is-flamme » quand un joueur vient de prendre cette place.
 */
function classement_phenix(int $rang, int $total = 1): string
{
    $metaux = [1 => ['or', 'Phénix d’or, 1re place'], 2 => ['argent', 'Phénix d’argent, 2e place'], 3 => ['bronze', 'Phénix de bronze, 3e place']];

    if ($total <= 0 || !isset($metaux[$rang])) {
        return '';
    }

    [$metal, $libelle] = $metaux[$rang];

    return '<span class="phenix phenix--' . $metal . '" role="img" aria-label="' . e($libelle) . '" title="' . e($libelle) . '">'
        . '<span class="phenix__feu" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>'
        . '<svg class="phenix__oiseau" viewBox="0 0 24 24" aria-hidden="true">'
        // ailes déployées
        . '<path d="M12 9.2C9.2 7.4 6.3 4.6 1.8 3.4c1.9 2.6 3 5.3 5.8 7.4-1.9.1-3.6-.3-5.1-.9 2 2.6 4.6 3.7 7.3 3.7Z"/>'
        . '<path d="M12 9.2c2.8-1.8 5.7-4.6 10.2-5.8-1.9 2.6-3 5.3-5.8 7.4 1.9.1 3.6-.3 5.1-.9-2 2.6-4.6 3.7-7.3 3.7Z"/>'
        // corps et tête
        . '<path d="M12 6.4c1.3 0 1.9 1.2 1.5 2.6l1 4.6c-.5 2.4-1.5 3.9-2.5 4.4-1-.5-2-2-2.5-4.4l1-4.6c-.4-1.4.2-2.6 1.5-2.6Z"/>'
        // aigrette
        . '<path d="M12.1 6.5c-.5-1.5.1-2.8 1.2-3.6-.2 1.2.2 2 .5 2.6Z"/>'
        // queue en flammes
        . '<path d="M12 17.8c-1 1.5-2.5 2.6-4.2 3.1 1.6.5 3.1.1 4.2-.9 1.1 1 2.6 1.4 4.2.9-1.7-.5-3.2-1.6-4.2-3.1Z"/>'
        . '<path d="M12 18.4c-.5 1.6-.3 3.1 0 4.6.3-1.5.5-3 0-4.6Z"/>'
        // reflet métallique
        . '<path class="phenix__reflet" d="M12 7.2c.6 0 .9.6.7 1.4l-.7 3.2-.7-3.2c-.2-.8.1-1.4.7-1.4Z"/>'
        . '</svg></span>';
}

/**
 * Rend les lignes du tableau (contenu du <tbody>).
 *
 * Le serveur est le seul à produire ce HTML : la page l'affiche au chargement,
 * et le rafraîchissement en direct remplace le <tbody> par la même chose.
 * Il n'y a donc qu'un seul gabarit à maintenir.
 *
 * @param string $filtre « tous » ou « en_ligne »
 * @param int    $limite Nombre de lignes (0 = toutes) ; le joueur connecté reste affiché
 */
function classement_lignes_html(array $donnees, string $filtre = 'tous', int $limite = 0): string
{
    $jeux = $donnees['jeux'];
    $colonnes = 3 + count($jeux); // rang + joueur + un jeu par colonne + total

    $joueurs = $donnees['joueurs'];
    if ($filtre === 'en_ligne') {
        $joueurs = array_values(array_filter($joueurs, static fn(array $j): bool => $j['en_ligne']));
    }

    if ($joueurs === []) {
        return '<tr class="tdb-vide"><td colspan="' . $colonnes . '">'
            . ($filtre === 'en_ligne'
                ? 'Personne n’est connecté pour l’instant.'
                : 'Aucun joueur inscrit pour l’instant.')
            . '</td></tr>';
    }

    if ($limite > 0 && count($joueurs) > $limite) {
        $reste = array_filter(array_slice($joueurs, $limite), static fn (array $j): bool => $j['moi']);
        $joueurs = array_merge(array_slice($joueurs, 0, $limite), $reste);
    }

    $html = '';
    $coupeFaite = false;

    foreach ($joueurs as $joueur) {
        // Trait de qualification : juste avant le premier non-qualifié.
        if (!$coupeFaite && $joueur['rang'] > $donnees['finalistes']) {
            $coupeFaite = true;
            $html .= '<tr class="tdb-coupe" aria-hidden="true"><td colspan="' . $colonnes . '">'
                . '<span>Top ' . (int) $donnees['finalistes'] . ' — qualification pour la finale</span>'
                . '</td></tr>';
        }

        $classes = ['tdb-l'];
        if ($joueur['rang'] > $donnees['finalistes']) {
            $classes[] = 'tdb-l--hors';
        }
        if ($joueur['moi']) {
            $classes[] = 'tdb-l--moi';
        }
        $podium = [1 => 'tdb-l--or', 2 => 'tdb-l--argent', 3 => 'tdb-l--bronze'];
        if (isset($podium[$joueur['rang']])) {
            $classes[] = $podium[$joueur['rang']];
        }

        // Pastille : photo de profil, sinon initiales sur fond coloré.
        if ($joueur['avatar'] !== null) {
            $pastille = '<img src="' . e($joueur['avatar']) . '" alt="" width="30" height="30" loading="lazy">';
        } else {
            $pastille = '<span class="avatar__txt">' . e($joueur['initiales']) . '</span>';
        }

        $html .= '<tr class="' . implode(' ', $classes) . '" data-id="' . (int) $joueur['id'] . '" data-rang="' . (int) $joueur['rang'] . '">';
        $html .= '<td class="c-rang">' . str_pad((string) $joueur['rang'], 2, '0', STR_PAD_LEFT) . '</td>';
        $html .= '<td class="c-joueur"><span class="tdb-joueur">'
            . classement_phenix((int) $joueur['rang'], (int) $joueur['total'])
            . '<span class="avatar" style="--teinte:' . (int) $joueur['teinte'] . '">' . $pastille . '</span>'
            . '<span class="tdb-id"><span class="tdb-nom">' . e($joueur['nom'])
            . ($joueur['en_ligne'] ? '<i class="tdb-point" title="En ligne"></i>' : '')
            . '</span></span>'
            . '</span></td>';

        foreach ($jeux as $i => $jeu) {
            $valeur = $joueur['scores'][(string) $jeu['id']] ?? null;
            $classe = 'c-jeu' . ($i === 0 ? ' c-jeu--premier' : '') . ($valeur === null ? ' c-jeu--vide' : '');
            $html .= '<td class="' . $classe . '">' . ($valeur === null ? '–' : (int) $valeur) . '</td>';
        }

        $html .= '<td class="c-total">' . (int) $joueur['total'] . '</td>';
        $html .= '</tr>';
    }

    return $html;
}
