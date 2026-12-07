<?php
/** Enregistrement commun des cinq jeux Agro selon les sessions et tables UIYA. */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/catalogue.php';

function agro_json(array $data, int $status=200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

$method=strtoupper((string)($_SERVER['REQUEST_METHOD']??''));
if($method!=='GET'&&$method!=='POST') { header('Allow: GET, POST'); agro_json(['ok'=>false,'message'=>'Méthode non autorisée.'],405); }
if($method==='POST'&&!securite_meme_origine()) { securite_journal('origine refusée',['api'=>'score Agro']); agro_json(['ok'=>false,'message'=>'Requête refusée.'],403); }
$player=auth_etudiant();
if(!$player) agro_json(['ok'=>false,'message'=>'Connecte-toi avant de jouer.'],401);
if(!auth_filiere_autorisee($player)) agro_json(['ok'=>false,'message'=>auth_message_filiere($player)],403);
if(($player['statut_competition']??'')==='Elimine') agro_json(['ok'=>false,'message'=>'Ce compte ne peut pas lancer de partie.'],403);

$payload=[];
if($method==='POST') {
    $raw=file_get_contents('php://input',false,null,0,4096);
    $decoded=json_decode((string)$raw,true);
    if(!is_array($decoded)) agro_json(['ok'=>false,'message'=>'Requête illisible.'],400);
    $payload=$decoded;
}
$slug=(string)($_GET['jeu']??$payload['jeu']??'');
$definition=jeu_agro($slug);
if(!$definition) agro_json(['ok'=>false,'message'=>'Jeu inconnu.'],404);

try {
    $game=jeu_par_nom($definition['nom']);
    if(!$game) agro_json(['ok'=>false,'message'=>'Jeu absent du catalogue. Importe db/schema.sql.'],404);
    $studentId=(int)$player['id_etudiant']; $gameId=(int)$game['id_jeu'];
    $check=db()->prepare('SELECT id_score,points_obtenus FROM scores_jeux WHERE id_etudiant=? AND id_jeu=? LIMIT 1');
    $check->execute([$studentId,$gameId]); $saved=$check->fetch();
    if($method==='GET') agro_json(['ok'=>true,'deja_joue'=>$saved!==false,'score'=>$saved!==false?(int)$saved['points_obtenus']:null,'points_max'=>(int)$game['points_max']]);

    $action=(string)($payload['action']??'');
    if($action==='start') {
        if($saved!==false) agro_json(['ok'=>false,'deja_joue'=>true,'score'=>(int)$saved['points_obtenus'],'message'=>'Une seule tentative est autorisée pour ce jeu.'],409);
        try {
            $insert=db()->prepare('INSERT INTO scores_jeux (id_etudiant,id_jeu,points_obtenus) VALUES (?,?,0)');
            $insert->execute([$studentId,$gameId]);
        } catch(PDOException $error) {
            if(in_array((string)$error->getCode(),['23000','45000'],true)) agro_json(['ok'=>false,'deja_joue'=>true,'message'=>'Une seule tentative est autorisée pour ce jeu.'],409);
            throw $error;
        }
        auth_session();
        $_SESSION['parties_agro']??=[];
        $_SESSION['parties_agro'][$slug]=['id_score'=>(int)db()->lastInsertId(),'id_etudiant'=>$studentId,'debut'=>microtime(true),'terminee'=>false];
        agro_json(['ok'=>true,'message'=>'Partie démarrée.']);
    }
    if($action==='finish') {
        auth_session(); $attempt=$_SESSION['parties_agro'][$slug]??null;
        if(!$attempt||$attempt['terminee']||$attempt['id_etudiant']!==$studentId) agro_json(['ok'=>false,'message'=>'Aucune partie active.'],409);
        $score=filter_var($payload['score']??null,FILTER_VALIDATE_INT); $max=(int)$game['points_max'];
        if($score===false||$score===null||$score<0||$score>$max) agro_json(['ok'=>false,'message'=>'Score invalide.'],422);
        $elapsed=max(0,min(600000,(int)round((microtime(true)-(float)$attempt['debut'])*1000)));
        $save=db()->prepare('UPDATE scores_jeux SET points_obtenus=?,score_dix=?,bonnes_reponses=?,temps_total_ms=?,date_enregistrement=CURRENT_TIMESTAMP WHERE id_score=? AND id_etudiant=? AND id_jeu=?');
        $save->execute([$score,$score,$score,$elapsed,$attempt['id_score'],$studentId,$gameId]);
        if($save->rowCount()!==1) agro_json(['ok'=>false,'message'=>'Enregistrement du score impossible.'],409);
        $_SESSION['parties_agro'][$slug]['terminee']=true;
        agro_json(['ok'=>true,'score'=>$score,'temps_total_ms'=>$elapsed,'message'=>'Score enregistré.']);
    }
    agro_json(['ok'=>false,'message'=>'Action inconnue.'],400);
} catch(Throwable $error) {
    error_log('[score Agro] '.$error->getMessage());
    agro_json(['ok'=>false,'message'=>'La base de données est momentanément indisponible.'],503);
}
