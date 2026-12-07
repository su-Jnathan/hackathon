<?php
/**
 * config.php — réglages et boîte à outils du jeu « Code Challenge Evolution ».
 *
 * La connexion MySQL et la session proviennent du socle commun du projet
 * (includes/db.php et includes/auth.php) : un étudiant connecté sur le site
 * l'est donc aussi ici, et les identifiants de base ne sont écrits qu'une fois.
 */

require_once __DIR__ . '/../../../includes/auth.php';

// --- Règles du jeu ---
const NOM_JEU         = 'code_challenge'; // nom exact du jeu dans la table jeux
const NB_QUESTIONS    = 10;
const SORTIES_MAX     = 3;     // 3e sortie de page = fin de l'épreuve
const TOLERANCE_S     = 1.0;   // marge (secondes) pour le délai réseau
const RETOUR_IMMEDIAT = false; // true : le serveur dit juste/faux après chaque réponse

// --- Plateforme ---
const URL_CONNEXION   = '../../../connexion.php'; // où renvoyer un visiteur non connecté
const MODE_DEV        = false;                 // true : ignore la fenêtre horaire (tests uniquement)

auth_session();

/** Connexion PDO partagée avec le reste du projet. */
function pdo(): PDO
{
    return db();
}

/** Envoie une réponse JSON et arrête le script. */
function repondre_json(array $donnees, int $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    $donnees += ['ok' => $code < 400];
    if (isset($donnees['erreur'])) {
        $donnees += ['message' => $donnees['erreur']];
    }
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Étudiant connecté (ligne de la table etudiants) ou null. */
function etudiant_connecte()
{
    return auth_etudiant();
}

/** Comme etudiant_connecte(), mais répond 401 si personne n'est connecté. */
function exiger_etudiant(): array
{
    $e = etudiant_connecte();
    if (!$e) {
        repondre_json(['erreur' => 'Vous devez être connecté'], 401);
    }
    if ($e['statut_competition'] === 'Elimine') {
        repondre_json(['erreur' => 'Compte éliminé de la compétition'], 403);
    }
    if (!auth_filiere_autorisee($e)) {
        repondre_json(['erreur' => auth_message_filiere($e)], 403);
    }
    return $e;
}

/** Normalise une saisie pour la comparer : minuscules, sans espaces. */
function normaliser(string $texte): string
{
    return strtolower((string)preg_replace('/\s+/u', '', $texte)); // sans extension mbstring : les réponses attendues sont en ASCII
}

/**
 * Exécute une action ; si MySQL annule la transaction pour interblocage (1213) ou attente trop longue (1205),
 * on réessaie (3 essais). Rien n'a été enregistré avant l'erreur, donc le réessai est sans risque.
 */
function avec_reprise(callable $action, ...$arguments)
{
    for ($essai = 1; ; $essai++) {
        try {
            return $action(...$arguments);
        } catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            if (!in_array($code, [1213, 1205], true) || $essai >= 3) {
                throw $e;
            }
            if (pdo()->inTransaction()) {
                pdo()->rollBack();
            }
            usleep(random_int(20000, 120000)); // petite pause aléatoire avant de réessayer
        }
    }
}
