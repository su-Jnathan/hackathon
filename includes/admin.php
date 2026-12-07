<?php
/**
 * includes/admin.php — données et rendu de la page d'administration.
 *
 * Source unique partagée par admin.php (premier affichage) et
 * api/admin.php (rafraîchissement en direct) : les deux produisent
 * exactement les mêmes lignes.
 *
 * Contrairement au classement, cette liste montre TOUS les comptes d'une
 * filière, y compris les joueurs suspendus. L'administrateur choisit la
 * filière affichée.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/classement.php';
require_once __DIR__ . '/demandes.php';

/**
 * Tous les comptes avec leur score par épreuve, leur rang et leur état.
 *
 * @param int|null $moi     Administrateur connecté, pour ne pas lui proposer
 *                         de se suspendre lui-même.
 * @param string   $filiere Filière affichée (voir FILIERES).
 * @return array{jeux: array, joueurs: array, stats: array, horodatage: string}
 */
function admin_donnees(?int $moi, string $filiere): array
{
    $pdo = db();

    // Les épreuves de la filière, pour les colonnes de scores.
    $jeux = [];
    $stmt = $pdo->prepare('SELECT id_jeu, nom_jeu FROM jeux WHERE filiere = ? ORDER BY id_jeu ASC');
    $stmt->execute([$filiere]);
    foreach ($stmt as $jeu) {
        $jeux[] = [
            'id' => (int) $jeu['id_jeu'],
            'nom' => jeu_libelle((string) $jeu['nom_jeu']),
            'abrege' => jeu_abrege((string) $jeu['nom_jeu']),
        ];
    }

    // Score de chaque joueur, épreuve par épreuve.
    $parJoueur = [];
    $stmt = $pdo->prepare(
        'SELECT s.id_etudiant, s.id_jeu, s.points_obtenus
         FROM scores_jeux s JOIN jeux j ON j.id_jeu = s.id_jeu
         WHERE j.filiere = ?'
    );
    $stmt->execute([$filiere]);
    foreach ($stmt as $s) {
        $parJoueur[(int) $s['id_etudiant']][(int) $s['id_jeu']] = (int) $s['points_obtenus'];
    }

    // Rang officiel : celui du classement, donc hors joueurs suspendus.
    $rangs = [];
    foreach (classement_donnees(null, $filiere)['joueurs'] as $joueur) {
        $rangs[$joueur['id']] = $joueur['rang'];
    }

    $stmt = $pdo->prepare(
        'SELECT e.id_etudiant, e.nom, e.prenoms, e.pseudo, e.avatar, e.email, e.filiere,
                e.role, e.statut_competition, e.banni, e.banni_le,
                e.date_inscription, e.derniere_activite,
                COALESCE(SUM(s.points_obtenus), 0) AS total_points,
                COUNT(s.id_score) AS jeux_joues
         FROM etudiants e
         LEFT JOIN scores_jeux s ON s.id_etudiant = e.id_etudiant
              AND s.id_jeu IN (SELECT j.id_jeu FROM jeux j WHERE j.filiere = e.filiere)
         WHERE e.filiere = ?
         GROUP BY e.id_etudiant, e.nom, e.prenoms, e.pseudo, e.avatar, e.email, e.filiere,
                  e.role, e.statut_competition, e.banni, e.banni_le,
                  e.date_inscription, e.derniere_activite
         ORDER BY e.banni ASC, total_points DESC, e.nom ASC'
    );
    $stmt->execute([$filiere]);
    $lignes = $stmt->fetchAll();

    $parties = $pdo->prepare('SELECT COUNT(*) FROM scores_jeux s JOIN jeux j ON j.id_jeu = s.id_jeu WHERE j.filiere = ?');
    $parties->execute([$filiere]);

    $joueurs = [];
    $enLigne = 0;
    $bannis = 0;
    $admins = 0;

    foreach ($lignes as $ligne) {
        $id = (int) $ligne['id_etudiant'];
        $banni = (int) $ligne['banni'] === 1;
        $actif = !$banni && profil_est_en_ligne($ligne['derniere_activite']);

        if ($actif) {
            $enLigne++;
        }
        if ($banni) {
            $bannis++;
        }
        if ($ligne['role'] === 'admin') {
            $admins++;
        }

        $scores = [];
        foreach ($jeux as $jeu) {
            $scores[(string) $jeu['id']] = $parJoueur[$id][$jeu['id']] ?? null;
        }

        $joueurs[] = [
            'id' => $id,
            'rang' => $rangs[$id] ?? 0,
            'nom' => profil_nom($ligne),
            'nom_complet' => trim($ligne['prenoms'] . ' ' . $ligne['nom']),
            'email' => (string) $ligne['email'],
            'filiere' => (string) $ligne['filiere'],
            'avatar' => profil_avatar($ligne),
            'initiales' => profil_initiales($ligne),
            'teinte' => profil_teinte($id),
            'role' => (string) $ligne['role'],
            'banni' => $banni,
            'banni_le' => $ligne['banni_le'],
            'en_ligne' => $actif,
            'vu' => admin_depuis($ligne['derniere_activite']),
            'moi' => $moi !== null && $id === $moi,
            'total' => (int) $ligne['total_points'],
            'jeux_joues' => (int) $ligne['jeux_joues'],
            'scores' => $scores,
        ];
    }

    return [
        'filiere' => $filiere,
        'jeux' => $jeux,
        'joueurs' => $joueurs,
        'stats' => [
            'joueurs' => count($joueurs),
            'en_ligne' => $enLigne,
            'bannis' => $bannis,
            'admins' => $admins,
            'demandes' => demandes_en_attente(),
            'parties' => (int) $parties->fetchColumn(),
        ],
        'horodatage' => gmdate('H:i:s'),
    ];
}

/** « il y a 3 min », « hier »… à partir d'une date UTC de la base. */
function admin_depuis($valeur): string
{
    if (!is_string($valeur) || $valeur === '') {
        return 'jamais connecté';
    }

    try {
        $utc = new DateTimeZone('UTC');
        $date = new DateTimeImmutable($valeur, $utc);
        $ecart = (new DateTimeImmutable('now', $utc))->getTimestamp() - $date->getTimestamp();
    } catch (Exception $e) {
        return '—';
    }

    if ($ecart < 60) {
        return 'à l’instant';
    }
    if ($ecart < 3600) {
        return 'il y a ' . (int) ($ecart / 60) . ' min';
    }
    if ($ecart < 86400) {
        return 'il y a ' . (int) ($ecart / 3600) . ' h';
    }
    if ($ecart < 172800) {
        return 'hier';
    }

    return 'le ' . $date->format('d/m');
}

/**
 * Bandeau « Connectés maintenant » : une pastille par joueur en ligne,
 * avec son rang, son total et l'heure de sa dernière action.
 */
function admin_enligne_html(array $donnees): string
{
    $enLigne = array_values(array_filter($donnees['joueurs'], static fn (array $j): bool => $j['en_ligne']));

    if ($enLigne === []) {
        return '<p class="adm-live__vide">Personne n’est connecté pour l’instant.</p>';
    }

    $html = '';
    foreach ($enLigne as $joueur) {
        $pastille = $joueur['avatar'] !== null
            ? '<img src="' . e($joueur['avatar']) . '" alt="" width="30" height="30" loading="lazy">'
            : '<span class="avatar-initiales">' . e($joueur['initiales']) . '</span>';

        $html .= '<li class="adm-live__joueur">'
            . '<span class="avatar" style="--teinte:' . (int) $joueur['teinte'] . '">' . $pastille . '</span>'
            . '<span class="adm-id"><span class="adm-nom">' . e($joueur['nom']) . '</span>'
            . '<span class="adm-sous">'
            . ($joueur['rang'] > 0 ? '#' . (int) $joueur['rang'] . ' · ' : '')
            . (int) $joueur['total'] . ' pts · ' . e($joueur['vu']) . '</span></span>'
            . '</li>';
    }

    return '<ul class="adm-live__liste">' . $html . '</ul>';
}

/**
 * Lignes du tableau (contenu du <tbody>), rendues par le serveur.
 *
 * @param string $filtre « tous », « en_ligne », « joues » ou « bannis »
 * @param string $jeton  Jeton anti-CSRF des formulaires de suspension
 */
function admin_lignes_html(array $donnees, string $filtre, string $jeton, string $recherche = ''): string
{
    $jeux = $donnees['jeux'];
    $colonnes = 5 + count($jeux); // joueur, contact, colonnes de jeux, total, état, action

    $joueurs = array_values(array_filter($donnees['joueurs'], static function (array $j) use ($filtre): bool {
        return match ($filtre) {
            'en_ligne' => $j['en_ligne'],
            'joues' => $j['jeux_joues'] > 0,
            'bannis' => $j['banni'],
            default => true,
        };
    }));

    $recherche = mb_strtolower(trim($recherche));
    if ($recherche !== '') {
        $joueurs = array_values(array_filter($joueurs, static fn (array $j): bool => str_contains(
            mb_strtolower($j['nom'] . ' ' . $j['nom_complet'] . ' ' . $j['email']),
            $recherche
        )));
        if ($joueurs === []) {
            return '<tr class="adm-vide"><td colspan="' . $colonnes . '">Aucun joueur ne correspond. '
                . '<a class="ux-action" href="admin.php">Effacer la recherche</a></td></tr>';
        }
    }

    if ($joueurs === []) {
        $messages = [
            'en_ligne' => 'Personne n’est connecté pour l’instant.',
            'joues' => 'Aucune épreuve n’a encore été jouée.',
            'bannis' => 'Aucun compte suspendu.',
        ];

        return '<tr class="adm-vide"><td colspan="' . $colonnes . '">'
            . ($messages[$filtre] ?? 'Aucun compte inscrit.') . '</td></tr>';
    }

    $html = '';

    foreach ($joueurs as $joueur) {
        $classes = ['adm-l'];
        if ($joueur['banni']) {
            $classes[] = 'adm-l--banni';
        }
        if ($joueur['moi']) {
            $classes[] = 'adm-l--moi';
        }

        $pastille = $joueur['avatar'] !== null
            ? '<img src="' . e($joueur['avatar']) . '" alt="" width="30" height="30" loading="lazy">'
            : '<span class="avatar-initiales">' . e($joueur['initiales']) . '</span>';

        $repere = mb_strtolower($joueur['nom'] . ' ' . $joueur['nom_complet'] . ' ' . $joueur['email']);
        $html .= '<tr class="' . implode(' ', $classes) . '" data-recherche="' . e($repere) . '">';

        // Joueur : rang, photo, nom affiché, nom complet
        $html .= '<td class="adm-c-joueur"><span class="adm-joueur">'
            . '<span class="adm-rang">' . ($joueur['rang'] > 0 ? str_pad((string) $joueur['rang'], 2, '0', STR_PAD_LEFT) : '—') . '</span>'
            . '<span class="avatar" style="--teinte:' . (int) $joueur['teinte'] . '">' . $pastille . '</span>'
            . '<span class="adm-id"><span class="adm-nom">' . e($joueur['nom'])
            . ($joueur['role'] === 'admin' ? '<span class="adm-tag">admin</span>' : '')
            . '</span><span class="adm-sous">' . e($joueur['nom_complet']) . '</span></span>'
            . '</span></td>';

        // Contact
        $html .= '<td class="adm-c-contact"><span class="adm-mail">' . e($joueur['email']) . '</span></td>';

        // Scores par épreuve
        foreach ($jeux as $jeu) {
            $valeur = $joueur['scores'][(string) $jeu['id']] ?? null;
            $html .= '<td class="adm-c-jeu' . ($valeur === null ? ' adm-vide-cell' : '') . '">'
                . ($valeur === null ? '–' : (int) $valeur) . '</td>';
        }

        $html .= '<td class="adm-c-total">' . (int) $joueur['total'] . '</td>';

        // État : en ligne, hors ligne ou suspendu
        if ($joueur['banni']) {
            $etat = '<span class="adm-etat adm-etat--banni">Suspendu</span>';
        } elseif ($joueur['en_ligne']) {
            $etat = '<span class="adm-etat adm-etat--actif">En ligne</span>';
        } else {
            $etat = '<span class="adm-etat">Hors ligne</span>';
        }
        $html .= '<td class="adm-c-etat">' . $etat
            . '<span class="adm-sous">' . e($joueur['vu']) . '</span></td>';

        // Action : suspendre ou réintégrer
        $html .= '<td class="adm-c-action">';
        if ($joueur['moi']) {
            $html .= '<span class="adm-sous">vous</span>';
        } else {
            $action = $joueur['banni'] ? 'reintegrer' : 'bannir';
            $libelle = $joueur['banni'] ? 'Réintégrer' : 'Suspendre';
            $classe = $joueur['banni'] ? 'adm-btn adm-btn--rendre' : 'adm-btn adm-btn--bannir';
            $confirme = $joueur['banni']
                ? 'Réintégrer ' . $joueur['nom'] . ' dans la compétition ?'
                : 'Suspendre ' . $joueur['nom'] . ' ? Son compte sera déconnecté et retiré du classement.';

            $html .= '<form method="post" action="admin.php?filiere=' . e(rawurlencode($donnees['filiere'] ?? '')) . '" class="adm-form"'
                . ' data-confirme="' . e($confirme) . '">'
                . '<input type="hidden" name="jeton" value="' . e($jeton) . '">'
                . '<input type="hidden" name="action" value="' . $action . '">'
                . '<input type="hidden" name="id" value="' . (int) $joueur['id'] . '">'
                . '<button class="' . $classe . '" type="submit">' . $libelle . '</button>'
                . '</form>';

            // Changement de filière : réservé à l'administrateur, un bouton par autre filière
            // (pas de liste déroulante : la liste se rafraîchit toute seule et la viderait).
            $html .= '<span class="adm-filiere" aria-label="Changer la filière de ' . e($joueur['nom']) . '">';
            foreach (FILIERES as $code => $infos) {
                if ($code === ($donnees['filiere'] ?? '')) {
                    continue;
                }
                $html .= '<form method="post" action="admin.php?filiere=' . e(rawurlencode($donnees['filiere'] ?? '')) . '" class="adm-form"'
                    . ' data-confirme="' . e('Passer ' . $joueur['nom'] . ' en filière ' . $infos['court']
                        . ' ? Il ne verra plus que les jeux et le classement ' . $infos['court']
                        . ' ; ses scores actuels ne compteront plus.') . '">'
                    . '<input type="hidden" name="jeton" value="' . e($jeton) . '">'
                    . '<input type="hidden" name="action" value="filiere">'
                    . '<input type="hidden" name="nouvelle" value="' . e($code) . '">'
                    . '<input type="hidden" name="id" value="' . (int) $joueur['id'] . '">'
                    . '<button class="adm-btn adm-btn--filiere" type="submit" title="Passer en filière ' . e($infos['nom']) . '">Vers '
                    . e($infos['court']) . '</button>'
                    . '</form>';
            }
            $html .= '</span>';
        }
        $html .= '</td></tr>';
    }

    return $html;
}
