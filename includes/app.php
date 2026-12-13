<?php
/**
 * includes/app.php — gabarit commun de l'espace joueur (« IGL PLAY »,
 * « AGRO PLAY », « MINE PLAY » : même gabarit, couleurs de la filière).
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

// Toujours dans l'espace de sa filière (voir espace.php).
if (!defined('ESPACE_LIBRE')) {
    espace_exiger();
}

/**
 * Les entrées de la barre latérale, dans l'ordre d'affichage.
 *
 * Le tableau de bord n'y figure pas : c'est la page d'arrivée après connexion,
 * et on y revient par le logo « IGL PLAY », en haut de la barre.
 */
const APP_MENU = [
    'jeux' => ['Jeux', 'jeux'],
    'classement' => ['Classement', 'classement'],
    'profil' => ['Profil', 'profil'],
];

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
             JOIN etudiants e ON e.id_etudiant = :id AND e.filiere = j.filiere
             LEFT JOIN scores_jeux s ON s.id_jeu = j.id_jeu AND s.id_etudiant = e.id_etudiant
             WHERE s.id_score IS NULL AND j.chemin IS NOT NULL AND j.chemin <> ""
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
    $filiere = filiere_courante() ?? 'igl';
    $marque = filiere_nom($filiere) . ' PLAY';
    // Page servie plus bas que la racine de l'espace (/igl/admin/surveillance) :
    // <base> garde valables les liens relatifs (css/…, jeux, profil…).
    $chemin = (string) strtok(espace_page(), '?');
    $base = str_contains($chemin, '/') ? espace_url($filiere) : null;
    ?><!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if ($base !== null): ?>
  <base href="<?= e($base) ?>">
  <?php endif; ?>
  <title><?= e($titre) ?> — <?= e($marque) ?></title>
  <meta name="theme-color" content="#0a0a0a">
  <link rel="icon" href="<?= e(asset(filiere_info($filiere, 'icone'))) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap"
    rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/filieres/app.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/app-pages.css') ?>">
  <?php foreach ($styles as $style): ?>
  <link rel="stylesheet" href="<?= e(asset($style)) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= asset('css/ux.css') ?>">
<?php chargement_tete(); ?>
</head>

<body data-filiere="<?= e($filiere) ?>">
  <?php chargement_ecran($filiere); ?>
  <a class="sr-only" href="<?= e($base !== null ? $chemin : '') ?>#contenu">Aller au contenu</a>

  <div class="app">

    <!-- ===== Barre latérale (identique sur toutes les pages) ===== -->
    <aside class="lateral">

      <a class="logo" href="dashboard" aria-label="<?= e($marque) ?>, retour au tableau de bord">
        <img class="logo__phenix" src="<?= e(asset(filiere_info($filiere, 'icone'))) ?>" alt="" width="849" height="804">
        <span class="logo__texte"><?= e(filiere_nom($filiere)) ?> <span>PLAY</span></span>
      </a>

      <!-- Téléphone (< 768 px) : les liens passent dans un menu burger (js/ux.js) -->
      <button class="lateral__menu-btn" id="lateral-menu-btn" type="button" aria-controls="lateral-liens"
        aria-expanded="false">Menu</button>

      <div class="lateral__liens" id="lateral-liens">
      <nav aria-label="Navigation principale">
        <ul class="menu">
          <?php foreach (APP_MENU as $cle => [$libelle, $lien]): ?>
            <li>
              <a class="menu__lien<?= $actif === $cle ? ' is-actif' : '' ?>" href="<?= e($lien) ?>"
                <?= $actif === $cle ? ' aria-current="page"' : '' ?>>
                <span><?= e($libelle) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
          <?php if ($etudiant && ($etudiant['role'] ?? 'joueur') === 'admin'): ?>
            <li>
              <a class="menu__lien<?= $actif === 'admin' ? ' is-actif' : '' ?>" href="admin.php"
                <?= $actif === 'admin' ? ' aria-current="page"' : '' ?>>
                <span>Administration</span>
              </a>
            </li>
            <li>
              <a class="menu__lien<?= $actif === 'admin-jeux' ? ' is-actif' : '' ?>" href="admin-jeux.php"
                <?= $actif === 'admin-jeux' ? ' aria-current="page"' : '' ?>>
                <span>Jeux des filières</span>
              </a>
            </li>
            <?php if (surveillance_est_organisateur($etudiant)): ?>
            <?php $rouges = surveillance_nombre_rouges(); ?>
            <li>
              <a class="menu__lien<?= $actif === 'surveillance' ? ' is-actif' : '' ?>" href="admin/surveillance"
                <?= $actif === 'surveillance' ? ' aria-current="page"' : '' ?>>
                <span>Surveillance</span>
                <b class="menu__badge" id="menu-surveillance" title="Joueurs signalés : 3 incidents ou plus, ou score au rouge"<?= $rouges === 0 ? ' hidden' : '' ?>><?= $rouges ?></b>
              </a>
            </li>
            <?php endif; ?>
            <?php $enAttente = demandes_en_attente(); ?>
            <li>
              <a class="menu__lien<?= $actif === 'demandes' ? ' is-actif' : '' ?>" href="admin-demandes.php"
                <?= $actif === 'demandes' ? ' aria-current="page"' : '' ?>>
                <span>Mots de passe</span>
                <b class="menu__badge" id="menu-demandes" title="Demandes en attente"<?= $enAttente === 0 ? ' hidden' : '' ?>><?= $enAttente ?></b>
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </nav>

      <nav class="menu menu--secondaire" aria-label="Navigation secondaire">
        <a class="menu__lien<?= $actif === 'parametres' ? ' is-actif' : '' ?>" href="parametres"
          <?= $actif === 'parametres' ? ' aria-current="page"' : '' ?>>
          <span>Paramètres</span>
        </a>
        <a class="menu__lien" href="./#faq">
          <span>Aide</span>
        </a>
        <form method="post" action="deconnexion">
          <input type="hidden" name="jeton" value="<?= e(auth_jeton()) ?>">
          <button class="menu__lien menu__lien--sortie" type="submit">
            <span>Déconnexion</span>
          </button>
        </form>
      </nav>

      <?php if ($etudiant): ?>
        <a class="joueur" href="profil">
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
      </div>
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

  <?php // Mascotte de surveillance (joueurs seulement) ; accueil sur le dashboard.
  surveillance_balises(auth_etudiant(), 'tableau', basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'dashboard.php'); ?>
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
