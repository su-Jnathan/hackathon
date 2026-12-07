<?php
/**
 * tests/mot_de_passe.php — validation, mot de passe oublié, réinitialisation.
 *
 *     php tests/mot_de_passe.php
 *     php tests/mot_de_passe.php --garder   (laisse le serveur et la base ouverts)
 *
 * Crée une base jetable (seule la STRUCTURE de la vraie base est copiée), lance
 * le serveur intégré de PHP dessus, joue les scénarios en HTTP, puis supprime tout.
 * Le compte MySQL doit pouvoir créer une base (root sous WAMP).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

$racine = dirname(__DIR__);
$base = 'hackathon_test_' . bin2hex(random_bytes(4));
$port = random_int(20000, 40000);
putenv('HACKATHON_BASE=' . $base); // transmis au serveur lancé plus bas

$reglages = is_file("$racine/includes/config.local.php") ? require "$racine/includes/config.local.php" : [];
$source = (string) ($reglages['base'] ?? 'hackathon_uiya_l1');

require "$racine/includes/demandes.php";

/* ---------- Base jetable ---------- */
$serveurSql = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS);
$serveurSql->exec("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$processus = null;
register_shutdown_function(static function () use ($serveurSql, $base, &$processus): void {
    if (is_resource($processus)) {
        proc_terminate($processus);
    }
    $serveurSql->exec("DROP DATABASE IF EXISTS `$base`");
});
foreach (['etudiants', 'jeux', 'scores_jeux', 'securite_tentatives'] as $table) {
    $serveurSql->exec("CREATE TABLE `$base`.`$table` LIKE `$source`.`$table`");
}
// Vue lue par la page d'administration : même définition, sur la base jetable.
$vue = (string) $serveurSql->query("SHOW CREATE VIEW `$source`.`tableau_score`")->fetch()['Create View'];
$vue = (string) preg_replace('/^CREATE .*? VIEW /s', 'CREATE VIEW ', $vue);
db()->exec(str_replace("`$source`.", "`$base`.", $vue));

$sql = (string) file_get_contents("$racine/db/schema.sql");
if (!preg_match('/CREATE TABLE IF NOT EXISTS `demandes_mot_de_passe` .*?;\s*$/ms', $sql, $table)) {
    exit("Table demandes_mot_de_passe introuvable dans db/schema.sql.\n");
}
db()->exec($table[0]);

function compte(string $nom, string $email, string $mdp, string $role = 'joueur', ?string $pseudo = null): int
{
    db()->prepare(
        'INSERT INTO etudiants (nom, prenoms, pseudo, email, mot_de_passe, filiere, role) VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$nom, 'Test', $pseudo, $email, password_hash($mdp, PASSWORD_DEFAULT), 'igl', $role]);

    return (int) db()->lastInsertId();
}

/* ---------- Serveur et navigateur ---------- */
$processus = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $racine, "$racine/tests/routeur.php"], // règles du .htaccess
    [['pipe', 'r'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'],
        ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w']],
    $tubes
);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}

final class Navigateur
{
    private $curl;
    public int $code = 0;
    public string $vers = '';
    public string $html = '';
    public string $entetes = '';

    public function __construct(private string $site)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => '']);
    }

    public function aller(string $page, ?array $post = null): string
    {
        curl_setopt_array($this->curl, [
            CURLOPT_URL => $this->site . $page,
            CURLOPT_POST => $post !== null,
            CURLOPT_HTTPGET => $post === null,
        ]);
        if ($post !== null) {
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $reponse = (string) curl_exec($this->curl);
        $taille = (int) curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        $this->entetes = substr($reponse, 0, $taille);
        $this->html = html_entity_decode(substr($reponse, $taille), ENT_QUOTES, 'UTF-8');
        $this->code = (int) curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->vers = basename((string) parse_url((string) curl_getinfo($this->curl, CURLINFO_REDIRECT_URL), PHP_URL_PATH));

        return $this->html;
    }

    /** Ouvre la page, reprend ses champs cachés (jeton CSRF…) et envoie le formulaire. */
    public function envoyer(string $page, array $champs, string $adresse = ''): string
    {
        preg_match('#<main.*</main>#s', $this->aller($adresse ?: $page), $zone);
        preg_match_all('#type="hidden" name="(jeton|envoi|lien|suite)" value="([^"]*)"#', $zone[0] ?? '', $m);

        return $this->aller($page, $champs + array_combine($m[1], $m[2]));
    }

    public function connecter(string $email, string $mdp): bool
    {
        $this->envoyer('connexion.php', ['email' => $email, 'mot_de_passe' => $mdp]);

        return $this->code === 302;
    }
}

$site = "http://127.0.0.1:$port/igl/"; // espace IGL : les comptes de test y sont inscrits
$nav = static fn (): Navigateur => new Navigateur($site);
$echecs = 0;
$test = static function (string $nom, bool $ok) use (&$echecs): void {
    $echecs += $ok ? 0 : 1;
    echo($ok ? '  OK     ' : '  ÉCHEC  ') . $nom . "\n";
};
$nb = static fn (string $condition = '1'): int => (int) db()
    ->query("SELECT COUNT(*) FROM demandes_mot_de_passe WHERE $condition")->fetchColumn();
$oublier = static fn () => db()->exec('DELETE FROM securite_tentatives');
$etat = static fn (int $id): array => db()
    ->query("SELECT * FROM demandes_mot_de_passe WHERE id_etudiant = $id ORDER BY id_demande DESC LIMIT 1")->fetch();

$idAdmin = compte('Chef', 'chef@uiya.test', 'secret-chef', 'admin');
$idAmi = compte('Kouassi', 'ami@uiya.test', 'ancien-mdp', 'joueur', 'Ami Test');
$idAutre = compte('Autre', 'autre@uiya.test', 'autre-mdp');

echo "Inscription\n";
$fiche = ['nom' => 'N’Guessan-Koné', 'prenoms' => 'Éloïse', 'email' => 'eloise@uiya.test'];
$n = $nav();
$html = $n->envoyer('inscription.php', $fiche + ['mot_de_passe' => 'abc12!x', 'confirmation' => 'abc12!x']);
$test('mot de passe de 7 caractères refusé', $n->code === 422 && str_contains($html, 'au moins 8 caractères'));
$test('saisie conservée, mots de passe non', str_contains($html, 'value="N’Guessan-Koné"') && !preg_match('#type="password"[^>]*value=#', $html));
$html = $n->envoyer('inscription.php', $fiche + ['mot_de_passe' => 'abc123!x', 'confirmation' => 'abc123!y']);
foreach (['sans lettre' => '123456!?', 'sans chiffre' => 'abcdefg!', 'sans caractère spécial' => 'abcd5678', 'espace au lieu du spécial' => 'abcd 567'] as $cas => $mdp) {
    $n->envoyer('inscription.php', $fiche + ['mot_de_passe' => $mdp, 'confirmation' => $mdp]);
    $test("mot de passe $cas refusé", $n->code === 422 && str_contains($n->html, 'class="ux-erreur" id="mot_de_passe-erreur">' . PASSWORD_COMPOSITION));
}
$html = $n->envoyer('inscription.php', $fiche + ['mot_de_passe' => 'abc123!x', 'confirmation' => 'abc123!y']);
$test('confirmation différente refusée', str_contains($html, 'ne sont pas identiques'));
$html = $n->envoyer('inscription.php', $fiche + ['mot_de_passe' => '   ', 'confirmation' => '   ']);
$test('mot de passe composé d’espaces refusé', $n->code === 422 && str_contains($html, 'obligatoire'));
$html = $n->envoyer('inscription.php', ['nom' => " \u{00A0} ", 'email' => 'pas-un-email', 'mot_de_passe' => 'abc123!x', 'confirmation' => 'abc123!x'] + $fiche);
$test('nom vide (espaces) et e-mail invalide refusés', str_contains($html, 'id="nom-erreur"') && str_contains($html, 'id="email-erreur"'));
$html = $n->envoyer('inscription.php', ['nom' => '<b>x</b>'] + $fiche + ['mot_de_passe' => 'abc123!x', 'confirmation' => 'abc123!x']);
$test('nom avec balises refusé', $n->code === 422 && str_contains($html, 'id="nom-erreur"'));
$html = $n->envoyer('inscription.php', ['nom' => ['x']] + $fiche + ['mot_de_passe' => 'abc123!x', 'confirmation' => 'abc123!x']);
$test('tableau à la place d’un texte refusé', $n->code === 422);
$n->aller('inscription.php', $fiche + ['mot_de_passe' => 'abc123!x', 'confirmation' => 'abc123!x', 'jeton' => 'faux']);
$test('jeton CSRF faux refusé', $n->code === 403);
$n->envoyer('inscription.php', $fiche + ['mot_de_passe' => 'abc123!x', 'confirmation' => 'abc123!x']);
$test('8 caractères avec lettre, chiffre et spécial acceptés', $n->code === 302 && $n->vers === 'dashboard.php');

echo "Connexion\n";
$n = $nav();
$html = $n->aller('connexion.php');
$test('lien « J’ai oublié mon mot de passe »', str_contains($html, "J'ai oublié mon mot de passe"));
$message = static function (string $email, string $mdp) use ($nav): string {
    $n = $nav();
    preg_match('#role="alert">(.*?)</p>#', $n->envoyer('connexion.php', ['email' => $email, 'mot_de_passe' => $mdp]), $m);

    return trim($m[1] ?? '');
};
db()->exec("UPDATE etudiants SET banni = 1 WHERE id_etudiant = $idAutre");
$test('mot de passe faux', $message('ami@uiya.test', 'faux') === 'Identifiants incorrects');
$test('compte inexistant : même message', $message('rien@uiya.test', 'faux') === 'Identifiants incorrects');
$test('compte suspendu : même message', $message('autre@uiya.test', 'autre-mdp') === 'Identifiants incorrects');
db()->exec("UPDATE etudiants SET banni = 0 WHERE id_etudiant = $idAutre");
for ($i = 0; $i < 8; $i++) {
    $message('limite@uiya.test', 'faux');
}
$test('essais de connexion limités', str_starts_with($message('limite@uiya.test', 'faux'), 'Trop d’essais'));
$oublier();

echo "Demande\n";
$neutre = 'Si ce compte existe, votre demande a été transmise à l’administrateur.';
$demander = static function (string $identifiant) use ($nav): string {
    $n = $nav();
    $n->envoyer('mot-de-passe-oublie.php', ['identifiant' => $identifiant]);

    return $n->code === 303 ? $n->aller('mot-de-passe-oublie.php') : $n->html;
};
$test('compte inexistant : message neutre', str_contains($demander('rien@uiya.test'), $neutre));
$test('compte inexistant : aucune demande créée', $nb() === 0);
$test('compte existant : même message', str_contains($demander('ami@uiya.test'), $neutre));
$test('compte existant : une demande en attente', $nb("statut = 'en_attente' AND id_etudiant = $idAmi") === 1);
$test('demande en double : même message', str_contains($demander('Ami Test'), $neutre));
$test('demande en double : rien de plus en base', $nb() === 1);
$test('champ composé d’espaces refusé', str_contains($demander('   '), 'obligatoire'));
$test('e-mail mal formé refusé', str_contains($demander('a@b'), 'id="identifiant-erreur"'));
for ($i = 0; $i < DEMANDES_MAX_PAR_IP; $i++) {
    $demander('rien@uiya.test');
}
$test('demandes limitées par adresse IP', str_contains($demander('autre@uiya.test'), 'Trop de demandes') && $nb() === 1);
$oublier();

echo "Accès administrateur\n";
$joueur = $nav();
$test('connexion du joueur', $joueur->connecter('ami@uiya.test', 'ancien-mdp'));
$id = (int) $etat($idAmi)['id_demande'];
$joueur->aller('admin-demandes.php');
$test('joueur : page refusée', $joueur->code === 302 && $joueur->vers === 'dashboard.php' && trim($joueur->html) === '');
preg_match('#name="jeton" value="(\w+)"#', $joueur->aller('parametres.php'), $m);
$joueur->aller('admin-demandes.php', ['jeton' => $m[1] ?? '', 'action' => 'approuver', 'id' => $id, 'identite' => '1']);
$test('joueur : action refusée', $joueur->code === 302 && $nb("statut = 'en_attente'") === 1);
$n = $nav();
$n->aller('admin-demandes.php');
$test('visiteur : renvoyé à la connexion', $n->code === 302 && $n->vers === 'connexion.php');

$chef = $nav();
$test('connexion de l’administrateur', $chef->connecter('chef@uiya.test', 'secret-chef'));
$html = $chef->aller('admin-demandes.php');
$test('badge : 1 demande', (bool) preg_match('#id="menu-demandes"[^>]*>1</b>#', $html));
$test('liste : nom et e-mail', str_contains($html, 'Test Kouassi') && str_contains($html, 'ami@uiya.test'));
$chef->aller("api/admin.php?vue=tous");
$test('badge en direct (API)', str_contains($chef->html, '"demandes":1'));

echo "Décision\n";
$decider = static function (int $id, array $plus) use ($chef): string {
    preg_match('#name="jeton" value="(\w+)"#', $chef->aller('admin-demandes.php'), $m);

    return $chef->aller('admin-demandes.php', $plus + ['id' => $id, 'jeton' => $m[1] ?? '']);
};
$html = $decider($id, ['action' => 'approuver']);
$test('approbation sans la case refusée', $chef->code === 422 && $nb("statut = 'en_attente'") === 1);
$chef->aller('admin-demandes.php', ['jeton' => 'faux', 'action' => 'refuser', 'id' => $id]);
$test('jeton CSRF faux refusé', $chef->code === 403 && $nb("statut = 'en_attente'") === 1);
$decider($id, ['action' => 'refuser']);
$ligne = $etat($idAmi);
$test('refus : enregistré avec l’admin et la date, sans lien', $chef->code === 303 && $ligne['statut'] === 'refusee'
    && (int) $ligne['id_admin'] === $idAdmin && $ligne['traitee_le'] !== null && $ligne['hash_lien'] === null);
$decider($id, ['action' => 'approuver', 'identite' => '1']);
$test('demande déjà traitée : approbation refusée', $chef->code === 409 && $etat($idAmi)['statut'] === 'refusee');

$demander('chef@uiya.test');
$decider((int) $etat($idAdmin)['id_demande'], ['action' => 'approuver', 'identite' => '1']);
$test('un admin n’approuve pas sa propre demande', $chef->code === 409 && $etat($idAdmin)['statut'] === 'en_attente');

$idParti = compte('Parti', 'parti@uiya.test', 'parti-mdp');
$demander('parti@uiya.test');
$demandePartie = (int) $etat($idParti)['id_demande'];
db()->exec("DELETE FROM etudiants WHERE id_etudiant = $idParti");
$decider($demandePartie, ['action' => 'approuver', 'identite' => '1']);
$test('compte supprimé entre-temps : approbation refusée', $chef->code === 409);

$approuver = static function (int $idEtudiant, string $email) use ($demander, $decider, $etat): string {
    $demander($email);
    $html = $decider((int) $etat($idEtudiant)['id_demande'], ['action' => 'approuver', 'identite' => '1']);

    return preg_match('#reinitialisation\.php\?lien=([0-9a-f]{64})#', $html, $m) ? $m[1] : '';
};
$lien = $approuver($idAmi, 'ami@uiya.test');
$ligne = $etat($idAmi);
$test('approbation : lien affiché', $chef->code === 200 && $lien !== '');
$test('page du lien jamais mise en cache', str_contains($chef->entetes, 'no-store'));
$test('seul le hash est en base', $ligne['hash_lien'] === hash('sha256', $lien) && !in_array($lien, $ligne, true));
$test('validité de 30 minutes', abs(strtotime($ligne['expire_le'] . ' UTC') - time() - 1800) < 10);
$test('lien affiché une seule fois', !str_contains($chef->aller('admin-demandes.php'), $lien));

echo "Réinitialisation\n";
$n = $nav();
$page = 'reinitialisation.php?lien=';
$changer = static fn (string $lien, string $mdp, ?string $conf = null) => $n
    ->envoyer('reinitialisation.php', ['nouveau' => $mdp, 'confirmation' => $conf ?? $mdp], $page . $lien);
$n->aller($page . str_repeat('0', 64));
$test('lien inconnu refusé', $n->code === 410 && str_contains($n->html, 'n’est pas valide'));
$test('7 caractères refusés', str_contains($changer($lien, 'abc12!x'), 'au moins 8 caractères') && $n->code === 422);
$test('confirmation différente refusée', str_contains($changer($lien, 'abc123!x', 'abc123!y'), 'ne sont pas identiques'));
$n->aller('reinitialisation.php', ['lien' => $lien, 'nouveau' => 'abc123!x', 'confirmation' => 'abc123!x', 'jeton' => 'faux']);
$test('jeton CSRF faux refusé', $n->code === 403 && $etat($idAmi)['utilise_le'] === null);
$test('session du joueur ouverte avant', $joueur->aller('parametres.php') !== '' && $joueur->code === 200);
$changer($lien, ' abc123!');
$test('8 caractères (dont un espace) acceptés', $n->code === 303 && $n->vers === 'connexion'); // /igl/connexion
$joueur->aller('parametres.php');
$test('session du joueur fermée après', $joueur->code === 302 && $joueur->vers === 'connexion.php');
$test('ancien mot de passe refusé', !$nav()->connecter('ami@uiya.test', 'ancien-mdp'));
$test('espaces du mot de passe conservés', !$nav()->connecter('ami@uiya.test', 'abc123!') && $nav()->connecter('ami@uiya.test', ' abc123!'));
$n->aller($page . $lien);
$test('lien déjà utilisé refusé (ouverture)', $n->code === 410 && str_contains($n->html, 'déjà été utilisé'));
$changer($lien, 'zzz123!z');
$test('lien déjà utilisé refusé (envoi)', $n->code === 410 && $nav()->connecter('ami@uiya.test', ' abc123!'));
$oublier();

$lien = $approuver($idAmi, 'ami@uiya.test');
db()->exec("UPDATE demandes_mot_de_passe SET expire_le = UTC_TIMESTAMP() - INTERVAL 1 SECOND WHERE utilise_le IS NULL AND id_etudiant = $idAmi");
$n->aller($page . $lien);
$test('lien expiré refusé (ouverture)', $n->code === 410 && str_contains($n->html, 'expiré'));
$test('lien expiré refusé (envoi)', lien_consommer($lien, 'zzz123!z') === 'Ce lien a expiré.' && $nav()->connecter('ami@uiya.test', ' abc123!'));

$premier = $approuver($idAmi, 'ami@uiya.test');
$second = $approuver($idAmi, 'ami@uiya.test');
$n->aller($page . $premier);
$test('un nouveau lien annule le précédent', $n->code === 410 && $premier !== '' && $second !== '');

echo "Paramètres\n";
$joueur = $nav();
$joueur->connecter('ami@uiya.test', ' abc123!');
$html = $joueur->envoyer('parametres.php', ['mot_de_passe_actuel' => ' abc123!', 'nouveau' => 'abc12!q', 'confirmation' => 'abc12!q']);
$test('7 caractères refusés', $joueur->code === 422 && str_contains($html, 'au moins 8 caractères'));
$joueur->envoyer('parametres.php', ['mot_de_passe_actuel' => ' abc123!', 'nouveau' => 'qsd123!z', 'confirmation' => 'qsd123!z']);
$test('nouveau mot de passe conforme accepté', $joueur->code === 303);
$n->aller($page . $second);
$test('changer son mot de passe annule le lien actif', $n->code === 410);
$html = $joueur->envoyer('profil.php', ['pseudo' => '<script>']);
$test('pseudo avec balises refusé et échappé', $joueur->code === 422 && str_contains($html, 'id="pseudo-erreur"'));

echo $echecs === 0 ? "\nTous les tests passent.\n" : "\n$echecs échec(s).\n";

if (in_array('--garder', $argv, true)) {
    $oublier();
    $demander('autre@uiya.test');
    echo "Site de test : $site (chef@uiya.test / secret-chef). Entrée pour tout supprimer.\n";
    fgets(STDIN);
}
exit($echecs === 0 ? 0 : 1);
