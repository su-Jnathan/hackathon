<?php
/**
 * Configuration et boîte à outils du quiz « VRAI ou FAUX ».
 *
 * Ce fichier ne s'exécute jamais seul : il est inclus par les endpoints
 * du dossier `api/` et par la page `quiz.php`. Il ne doit rien afficher.
 *
 * Connexion à la base et session : le quiz utilise le socle commun du
 * projet (includes/db.php et includes/auth.php), comme les autres jeux.
 * Les identifiants MySQL ne sont donc écrits qu'une seule fois.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../../includes/auth.php';

/* ============================================================
   PARAMÈTRES DU JEU — tout se règle ici
   ============================================================ */
const QUIZ_NB_QUESTIONS = 15;                       // nombre exact de questions par partie
const QUIZ_DUREE_SECONDES = 10;                     // chrono par question
const QUIZ_SCORE_MAX = 10;                          // score maximal d'une partie
const QUIZ_GRACE_MS = 1500;                         // tolérance réseau avant de compter un temps écoulé
const QUIZ_JEU_NOM = 'Vrai ou Faux — Culture informatique';

/** Répartition imposée : 5 faciles, 6 moyennes, 4 difficiles. */
const QUIZ_REPARTITION = [
    'facile' => 5,
    'moyen' => 6,
    'difficile' => 4,
];

const QUIZ_FILIERE_DEFAUT = 'Non renseignée';

/* ============================================================
   TEMPS ET ENVIRONNEMENT
   ============================================================ */
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

/** Horodatage courant en millisecondes (côté serveur, indépendant du client). */
function quiz_now_ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

/** Date UTC au format MySQL, sans dépendre du fuseau du serveur MySQL. */
function quiz_utc_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

/* ============================================================
   RÉPONSES JSON ET GESTION DES ERREURS
   ============================================================ */
class QuizApiException extends RuntimeException
{
    private int $status;

    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public function getStatus(): int
    {
        return $this->status;
    }
}

/** Envoie une réponse JSON puis termine le script. */
function quiz_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    if (isset($payload['erreur'])) {
        $payload += ['message' => $payload['erreur']];
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Lève une erreur métier destinée au client (message volontairement sûr). */
function quiz_fail(string $message, int $status = 400): void
{
    throw new QuizApiException($message, $status);
}

/**
 * Exécute un endpoint en convertissant toute erreur en réponse JSON propre.
 * Les détails techniques restent dans les logs PHP, jamais dans la réponse.
 */
function quiz_handle(callable $endpoint): void
{
    try {
        $endpoint();
    } catch (QuizApiException $e) {
        quiz_json(['ok' => false, 'erreur' => $e->getMessage()], $e->getStatus());
    } catch (Throwable $e) {
        error_log('[quiz] ' . get_class($e) . ' : ' . $e->getMessage());
        quiz_json([
            'ok' => false,
            'erreur' => 'Le service est momentanément indisponible. Réessaie dans un instant.',
        ], 500);
    }
}

/* ============================================================
   ENTRÉES
   ============================================================ */
function quiz_require_post(): void
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
    if ($method !== 'POST') {
        header('Allow: POST');
        quiz_fail('Méthode non autorisée.', 405);
    }
    if (!securite_meme_origine()) {
        securite_journal('origine refusée', ['api' => 'vrai-ou-faux']);
        quiz_fail('Requête refusée.', 403);
    }
}

/** Lit le corps JSON (taille limitée) et renvoie un tableau associatif. */
function quiz_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '' || strlen($raw) > 8192) {
        quiz_fail('Requête invalide.', 400);
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
        quiz_fail('Requête invalide.', 400);
    }

    return $data;
}

/**
 * Candidat connecté, ou erreur 401.
 * Le joueur n'est jamais envoyé par le navigateur : il vient de la session,
 * ce qui empêche de marquer des points au nom de quelqu'un d'autre.
 */
function quiz_etudiant(): array
{
    $etudiant = auth_etudiant();
    if ($etudiant === null) {
        quiz_fail('Connecte-toi pour jouer : ton score doit être rattaché à ton compte.', 401);
    }
    if ($etudiant['statut_competition'] === 'Elimine') {
        quiz_fail('Ce compte est éliminé de la compétition.', 403);
    }
    if (!auth_filiere_autorisee($etudiant)) {
        quiz_fail(auth_message_filiere($etudiant), 403);
    }

    return $etudiant;
}

/** Récupère et valide le jeton de partie envoyé par le navigateur. */
function quiz_token_from(array $body): string
{
    $token = $body['token'] ?? null;
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        quiz_fail('Cette partie n’est pas valide.', 400);
    }

    return $token;
}

/* ============================================================
   BASE DE DONNÉES
   ============================================================ */
/** Connexion partagée avec le reste du projet (includes/db.php). */
function quiz_pdo(): PDO
{
    return db();
}

/** Le jeu existe-t-il dans la table `jeux` ? */
function quiz_game(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT id_jeu, nom_jeu, points_max FROM jeux WHERE nom_jeu = ? LIMIT 1');
    $stmt->execute([QUIZ_JEU_NOM]);
    $game = $stmt->fetch();

    if (!$game) {
        quiz_fail('Le quiz n’est pas encore configuré dans la base de données.', 503);
    }

    return $game;
}

/**
 * Tire les questions de la partie : 5 faciles, 6 moyennes, 4 difficiles.
 * Chaque bloc est mélangé séparément, ce qui conserve la difficulté croissante.
 */
function quiz_pick_questions(PDO $pdo, int $idJeu): array
{
    $stmt = $pdo->prepare(
        'SELECT id_question, enonce, reponse, explication, difficulte, theme
         FROM quiz_questions
         WHERE id_jeu = ?'
    );
    $stmt->execute([$idJeu]);
    $rows = $stmt->fetchAll();

    $groupes = ['facile' => [], 'moyen' => [], 'difficile' => []];
    foreach ($rows as $row) {
        $niveau = (string) $row['difficulte'];
        if (isset($groupes[$niveau])) {
            $groupes[$niveau][] = $row;
        }
    }

    $selection = [];
    foreach (QUIZ_REPARTITION as $niveau => $nombre) {
        if (count($groupes[$niveau]) < $nombre) {
            quiz_fail('La banque de questions est incomplète. Importe le script SQL du quiz.', 503);
        }
        shuffle($groupes[$niveau]);
        $selection = array_merge($selection, array_slice($groupes[$niveau], 0, $nombre));
    }

    if (count($selection) !== QUIZ_NB_QUESTIONS) {
        throw new RuntimeException('Répartition des questions incohérente.');
    }

    return $selection;
}

/** Charge une question par son identifiant (usage interne : contient la réponse). */
function quiz_question_by_id(PDO $pdo, int $idQuestion): array
{
    $stmt = $pdo->prepare(
        'SELECT id_question, enonce, reponse, explication, difficulte, theme
         FROM quiz_questions WHERE id_question = ? LIMIT 1'
    );
    $stmt->execute([$idQuestion]);
    $question = $stmt->fetch();

    if (!$question) {
        throw new RuntimeException('Question introuvable.');
    }

    return $question;
}

/**
 * Charge une partie par son jeton.
 * Elle doit appartenir au candidat connecté : connaître le jeton ne suffit pas.
 * $verrou = true pose un SELECT ... FOR UPDATE (à utiliser dans une transaction).
 */
function quiz_partie_by_token(PDO $pdo, string $token, bool $verrou = false): array
{
    $idEtudiant = (int) quiz_etudiant()['id_etudiant'];
    $sql = 'SELECT * FROM quiz_parties WHERE token = ? AND id_etudiant = ? LIMIT 1' . ($verrou ? ' FOR UPDATE' : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token, $idEtudiant]);
    $partie = $stmt->fetch();

    if (!$partie) {
        quiz_fail('Cette partie est introuvable. Lance une nouvelle partie.', 404);
    }

    return $partie;
}

/** Décode l'ordre des questions stocké en JSON dans la partie. */
function quiz_partie_order(array $partie): array
{
    $ordre = json_decode((string) $partie['ordre_questions'], true);
    if (!is_array($ordre) || $ordre === []) {
        throw new RuntimeException('Ordre de questions corrompu.');
    }

    return array_map('intval', array_values($ordre));
}

/** Charge la question en cours de la partie (sans jamais exposer la réponse au client). */
function quiz_question_payload(array $question, int $index, int $total, int $debutMs): array
{
    return [
        'id' => (int) $question['id_question'],
        'numero' => $index + 1,
        'total' => $total,
        'enonce' => (string) $question['enonce'],
        'difficulte' => (string) $question['difficulte'],
        'theme' => (string) $question['theme'],
        'duree' => QUIZ_DUREE_SECONDES,
        'expire_at' => $debutMs + (QUIZ_DUREE_SECONDES * 1000),
        'server_time' => quiz_now_ms(),
    ];
}

/* ============================================================
   SCORE ET FIN DE PARTIE
   ============================================================ */
/** Nombre de bonnes réponses et temps cumulé d'une partie. */
function quiz_partie_stats(PDO $pdo, int $idPartie): array
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(est_correcte), 0) AS bonnes,
                COALESCE(SUM(temps_reponse_ms), 0) AS temps
         FROM quiz_reponses WHERE id_partie = ?'
    );
    $stmt->execute([$idPartie]);
    $row = $stmt->fetch() ?: ['total' => 0, 'bonnes' => 0, 'temps' => 0];

    return [
        'total' => (int) $row['total'],
        'bonnes' => (int) $row['bonnes'],
        'temps' => (int) $row['temps'],
    ];
}

/** Série de bonnes réponses en cours (pour l'affichage du combo). */
function quiz_partie_serie(PDO $pdo, int $idPartie): int
{
    $stmt = $pdo->prepare(
        'SELECT est_correcte FROM quiz_reponses WHERE id_partie = ? ORDER BY id_reponse DESC'
    );
    $stmt->execute([$idPartie]);

    $serie = 0;
    foreach ($stmt->fetchAll() as $row) {
        if ((int) $row['est_correcte'] === 1) {
            $serie++;
        } else {
            break;
        }
    }

    return $serie;
}

/**
 * Convertit un nombre entier de bonnes réponses en score sur 10.
 * Calcul en dixièmes pour éviter toute erreur d'arrondi flottant :
 * 15/15 donne exactement 100 dixièmes, donc 10,0.
 */
function quiz_score_dix(int $bonnes): float
{
    $dixiemes = (int) round($bonnes * QUIZ_SCORE_MAX * 10 / QUIZ_NB_QUESTIONS);
    return $dixiemes / 10;
}

/**
 * Enregistre le score une seule fois, dans `scores_jeux` (table existante).
 * Doit être appelée dans une transaction, avec la partie verrouillée.
 */
function quiz_finalize(PDO $pdo, array $partie): array
{
    $idPartie = (int) $partie['id_partie'];

    $stmt = $pdo->prepare(
        'SELECT points_obtenus, score_dix, bonnes_reponses, temps_total_ms
         FROM scores_jeux WHERE id_partie = ? LIMIT 1'
    );
    $stmt->execute([$idPartie]);
    $existant = $stmt->fetch();
    if ($existant) {
        return [
            'score' => (float) $existant['score_dix'],
            'bonnes' => (int) $existant['bonnes_reponses'],
            'temps' => (int) $existant['temps_total_ms'],
            'points' => (int) $existant['points_obtenus'],
        ];
    }

    $stats = quiz_partie_stats($pdo, $idPartie);
    if ($stats['total'] !== QUIZ_NB_QUESTIONS) {
        quiz_fail('La partie est incomplète : réponds à toutes les questions avant de valider.', 409);
    }

    $bonnes = $stats['bonnes'];
    $score = quiz_score_dix($bonnes);
    $points = (int) round($bonnes * QUIZ_SCORE_MAX / QUIZ_NB_QUESTIONS);

    $stmt = $pdo->prepare(
        'INSERT INTO scores_jeux
           (id_etudiant, id_jeu, id_partie, points_obtenus, score_dix, bonnes_reponses, temps_total_ms)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bindValue(1, (int) $partie['id_etudiant'], PDO::PARAM_INT);
    $stmt->bindValue(2, (int) $partie['id_jeu'], PDO::PARAM_INT);
    $stmt->bindValue(3, $idPartie, PDO::PARAM_INT);
    $stmt->bindValue(4, $points, PDO::PARAM_INT);
    $stmt->bindValue(5, number_format($score, 1, '.', ''), PDO::PARAM_STR);
    $stmt->bindValue(6, $bonnes, PDO::PARAM_INT);
    $stmt->bindValue(7, $stats['temps'], PDO::PARAM_INT);
    $stmt->execute();

    $stmt = $pdo->prepare("UPDATE quiz_parties SET statut = 'terminee', date_fin = ? WHERE id_partie = ?");
    $stmt->execute([quiz_utc_now(), $idPartie]);

    return [
        'score' => $score,
        'bonnes' => $bonnes,
        'temps' => $stats['temps'],
        'points' => $points,
    ];
}

/* ============================================================
   EN-TÊTES DE LA PAGE HTML
   ============================================================ */
function quiz_page_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self'; " .
        "style-src 'self' https://fonts.googleapis.com; " .
        "font-src https://fonts.gstatic.com; " .
        "img-src 'self' data:; " .
        "connect-src 'self'; " .
        "base-uri 'none'; form-action 'self'; frame-ancestors 'none'; object-src 'none'"
    );
}
