<?php
/**
 * includes/app.php — gabarit commun de l'espace joueur « DevSquad Hackathon Agro ».
 *
 * La barre latérale (navigation + carte du joueur) est définie ICI, une seule
 * fois, et reste affichée sur toutes les pages de l'espace connecté :
 * dashboard, jeux, classement, profil, paramètres.
 *
 * Utilisation :
 *
 *     require __DIR__ . '/includes/app.php';
 *     $etudiant = auth_exiger();
 *     app_entete('Mes jeux', 'jeux');
 *     // … contenu de la colonne centrale …
 *     app_fin_centre();
 *     app_pied();
 *
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/demandes.php';

/**
 * Les entrées de la barre latérale, dans l'ordre d'affichage.
 *
 * Le tableau de bord n'y figure pas : c'est la page d'arrivée après connexion,
 * et on y revient par le logo « DevSquad Hackathon Agro », en haut de la barre.
 */
const APP_MENU = [
    'jeux' => ['Jeux', 'jeux.php'],
    'classement' => ['Classement', 'classement-direct.php'],
    'profil' => ['Profil', 'profil.php'],
];

/** Icônes du menu (dessinées en SVG, sans dépendance). */
function app_icone(string $cle): string
{
    $icones = [
        'jeux' => '<path d="M7 11h4M9 9v4M15.5 11h.01M18 13h.01"/><path d="M17.3 6H6.7a4.7 4.7 0 0 0-4.6 3.8l-1 5A3.5 3.5 0 0 0 4.5 19c1.1 0 2.1-.5 2.8-1.4L8.6 16h6.8l1.3 1.6c.7.9 1.7 1.4 2.8 1.4a3.5 3.5 0 0 0 3.4-4.2l-1-5A4.7 4.7 0 0 0 17.3 6Z"/>',
        'classement' => '<path d="M8 4h8v5a4 4 0 0 1-8 0V4Z"/><path d="M8 5H5v2a3 3 0 0 0 3 3M16 5h3v2a3 3 0 0 1-3 3"/><path d="M12 13v4M9 20h6M10 17h4" stroke-linecap="round"/>',
        'profil' => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'parametres' => '<circle cx="12" cy="12" r="3"/><path d="M19.1 14.4a1.6 1.6 0 0 0 .3 1.8l.1.1a1.9 1.9 0 1 1-2.7 2.7l-.1-.1a1.6 1.6 0 0 0-2.7 1.1v.3a1.9 1.9 0 1 1-3.8 0v-.2a1.6 1.6 0 0 0-2.8-1.1l-.1.1a1.9 1.9 0 1 1-2.7-2.7l.1-.1a1.6 1.6 0 0 0-1.1-2.7h-.2a1.9 1.9 0 1 1 0-3.8h.2a1.6 1.6 0 0 0 1.1-2.8l-.1-.1a1.9 1.9 0 1 1 2.7-2.7l.1.1a1.6 1.6 0 0 0 2.8-1.1v-.2a1.9 1.9 0 1 1 3.8 0v.2a1.6 1.6 0 0 0 2.7 1.1l.1-.1a1.9 1.9 0 1 1 2.7 2.7l-.1.1a1.6 1.6 0 0 0 1.1 2.8h.2a1.9 1.9 0 1 1 0 3.8h-.2a1.6 1.6 0 0 0-1.4.9Z"/>',
        'aide' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8.9c0 1.7-2.4 2.3-2.4 2.3M12 16.5h.01" stroke-linecap="round"/>',
        'admin' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>',
        'demandes' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M16 7l3 3M14 9l2 2" stroke-linecap="round"/>',
        'sortie' => '<path d="M15 17v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v2"/><path d="M19 12H9m10 0-3-3m3 3-3 3" stroke-linecap="round" stroke-linejoin="round"/>',
    ];

    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($icones[$cle] ?? '') . '</svg>';
}

/**
 * Prochaine épreuve à jouer pour ce candidat.
 *
 * Sert au bouton « Jouer » de la barre latérale, présent sur toutes les pages.
 * Renvoie [libellé, adresse, infobulle] ; si tout est joué, oriente vers le
 * classement plutôt que vers une épreuve verrouillée.
 *
 * @return array{0: string, 1: string, 2: string}
 */
function app_prochaine_epreuve(?int $idEtudiant): array
{
    static $cache = [];

    if ($idEtudiant === null) {
        return ['Jouer', 'jeux.php', 'Voir les épreuves'];
    }

    // Plusieurs boutons d'une même page posent la question : une seule requête.
    if (isset($cache[$idEtudiant])) {
        return $cache[$idEtudiant];
    }

    try {
        $stmt = db()->prepare(
            'SELECT j.nom_jeu, j.chemin
             FROM jeux j
             LEFT JOIN scores_jeux s ON s.id_jeu = j.id_jeu AND s.id_etudiant = :id
             WHERE s.id_score IS NULL AND j.chemin LIKE "agro/%"
             ORDER BY j.id_jeu ASC
             LIMIT 1'
        );
        $stmt->execute([':id' => $idEtudiant]);
        $jeu = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('[app] prochaine épreuve : ' . $e->getMessage());

        return ['Jouer', 'jeux.php', 'Voir les épreuves'];
    }

    $cache[$idEtudiant] = $jeu
        ? ['Jouer', (string) $jeu['chemin'], 'Prochaine épreuve : ' . jeu_libelle((string) $jeu['nom_jeu'])]
        : ['Revoir mes scores', 'classement-direct.php', 'Toutes les épreuves sont jouées'];

    return $cache[$idEtudiant];
}

/**
 * Ouvre la page : <head>, barre latérale, puis la colonne centrale.
 *
 * @param string   $titre  Titre de l'onglet.
 * @param string   $actif  Clé du menu à mettre en évidence (voir APP_MENU).
 * @param string[] $styles Feuilles de style supplémentaires.
 * @param string   $centre « page » (contenu qui défile) ou « tableau » (colonne
 *                         en hauteur fixe, pour le dashboard).
 * @param bool     $secret La page contient un secret : jamais gardée en cache.
 */
function app_entete(string $titre, string $actif = '', array $styles = [], string $centre = 'page', bool $secret = false): void
{
    // Ces pages affichent des données de session : le navigateur doit les
    // redemander à chaque visite, y compris avec le bouton « Précédent ».
    if (!headers_sent()) {
        header('Cache-Control: ' . ($secret ? 'no-store' : 'no-cache, must-revalidate') . ', max-age=0');
        header('X-Content-Type-Options: nosniff');
    }

    $etudiant = auth_etudiant();
    $photo = $etudiant ? profil_avatar($etudiant) : null;
    ?><!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> — DevSquad Hackathon Agro</title>
  <meta name="theme-color" content="#07120a">
  <link rel="icon" type="image/svg+xml" href="assets/sprout.svg">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap"
    rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/app-pages.css') ?>">
  <?php foreach ($styles as $style): ?>
  <link rel="stylesheet" href="<?= e(asset($style)) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= asset('css/ux.css') ?>">
</head>

<body>
  <a class="sr-only" href="#contenu">Aller au contenu</a>

  <div class="app">

    <!-- ===== Barre latérale (identique sur toutes les pages) ===== -->
    <aside class="lateral">

      <a class="logo logo--devsquad" href="dashboard.php" aria-label="DevSquad Hackathon Agro, retour au tableau de bord">
        <span class="logo__icone" aria-hidden="true"><img src="assets/sprout.svg" alt="" width="38" height="38"></span>
        <span class="logo__texte">DevSquad <span>Hackathon Agro</span></span>
      </a>

      <nav aria-label="Navigation principale">
        <ul class="menu">
          <?php foreach (APP_MENU as $cle => [$libelle, $lien]): ?>
            <li>
              <a class="menu__lien<?= $actif === $cle ? ' is-actif' : '' ?>" href="<?= e($lien) ?>"
                <?= $actif === $cle ? ' aria-current="page"' : '' ?>>
                <?= app_icone($cle) ?>
                <span><?= e($libelle) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
          <?php if ($etudiant && ($etudiant['role'] ?? 'joueur') === 'admin'): ?>
            <li>
              <a class="menu__lien<?= $actif === 'admin' ? ' is-actif' : '' ?>" href="admin.php"
                <?= $actif === 'admin' ? ' aria-current="page"' : '' ?>>
                <?= app_icone('admin') ?>
                <span>Administration</span>
              </a>
            </li>
            <?php $enAttente = demandes_en_attente(); ?>
            <li>
              <a class="menu__lien<?= $actif === 'demandes' ? ' is-actif' : '' ?>" href="admin-demandes.php"
                <?= $actif === 'demandes' ? ' aria-current="page"' : '' ?>>
                <?= app_icone('demandes') ?>
                <span>Mots de passe</span>
                <b class="menu__badge" id="menu-demandes" title="Demandes en attente"<?= $enAttente === 0 ? ' hidden' : '' ?>><?= $enAttente ?></b>
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </nav>

      <nav class="menu menu--secondaire" aria-label="Navigation secondaire">
        <a class="menu__lien<?= $actif === 'parametres' ? ' is-actif' : '' ?>" href="parametres.php"
          <?= $actif === 'parametres' ? ' aria-current="page"' : '' ?>>
          <?= app_icone('parametres') ?>
          <span>Paramètres</span>
        </a>
        <a class="menu__lien" href="index.php#faq">
          <?= app_icone('aide') ?>
          <span>Aide</span>
        </a>
        <form method="post" action="deconnexion.php">
          <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
          <button class="menu__lien menu__lien--sortie" type="submit">
            <?= app_icone('sortie') ?>
            <span>Déconnexion</span>
          </button>
        </form>
      </nav>

      <?php if ($etudiant): ?>
        <a class="joueur" href="profil.php">
          <span class="avatar avatar--bordee" style="--teinte:<?= profil_teinte((int) $etudiant['id_etudiant']) ?>"
            aria-hidden="true">
            <?php if ($photo !== null): ?>
              <img src="<?= e($photo) ?>" alt="" width="30" height="30">
            <?php else: ?>
              <?= e(profil_initiales($etudiant)) ?>
            <?php endif; ?>
          </span>
          <span class="joueur__texte">
            <span class="joueur__nom"><?= e(profil_nom($etudiant)) ?></span>
            <span class="joueur__etat"><i class="point" aria-hidden="true"></i>En ligne</span>
          </span>
        </a>
      <?php endif; ?>
    </aside>

    <!-- ===== Colonne centrale ===== -->
    <main class="centre<?= $centre === 'page' ? ' centre--page' : '' ?>" id="contenu">
<?php
}

/** Ferme la colonne centrale (un panneau droit peut suivre). */
function app_fin_centre(): void
{
    echo "    </main>\n";
}

/**
 * Ferme la page.
 *
 * @param string[] $scripts Scripts à charger en fin de page.
 */
function app_pied(array $scripts = []): void
{
    ?>
  </div>

  <script src="<?= asset('js/ux.js') ?>" defer></script>
  <?php foreach ($scripts as $script): ?>
  <script src="<?= e(asset($script)) ?>" defer></script>
  <?php endforeach; ?>
</body>

</html>
<?php
}

/**
 * En-tête de contenu d'une page intérieure : titre, sous-titre et actions.
 *
 * @param string $titre     Titre affiché (le dernier mot peut être mis en orange).
 * @param string $accent    Partie du titre à colorer.
 * @param string $sousTitre Ligne grise sous le titre.
 */
function app_titre(string $titre, string $accent = '', string $sousTitre = ''): void
{
    ?>
      <header class="tete">
        <h1 class="tete__titre">
          <?= e($titre) ?><?= $accent !== '' ? ' <span>' . e($accent) . '</span>' : '' ?>
        </h1>
        <?php if ($sousTitre !== ''): ?>
          <p class="tete__sous"><?= e($sousTitre) ?></p>
        <?php endif; ?>
      </header>
    <?php
}

/**
 * Bandeau de message (« erreur », « succes » ou « info »).
 */
function app_message(string $type, string $message, string $reessayer = ''): void
{
    if ($message === '') {
        return;
    }
    $role = $type === 'erreur' ? 'alert' : 'status';
    ?>
      <p class="message message--<?= e($type) ?>" role="<?= $role ?>"><?= e($message) ?><?php if ($reessayer !== ''): ?> <a class="ux-action" href="<?= e($reessayer) ?>">Réessayer</a><?php endif; ?></p>
    <?php
}
