<?php
/** Fiches d'interface et illustrations des cinq jeux du projet Agro. */
declare(strict_types=1);

require_once __DIR__ . '/jeux.php';

const JEUX_FICHES = [
    'Quiz Terre vivante' => [
        'cle'=>'quiz','icon'=>'🌋','categorie'=>'Géodynamique interne','niveau'=>'Moyen','classe'=>'moyen',
        'titre'=>'Quiz','accent'=>'Terre vivante',
        'resume'=>'Dix questions sur la structure de la Terre, les séismes, les volcans et les roches. Dix secondes par question.',
        'accroche'=>'Lis les indices géologiques et réponds avant la fin du compte à rebours.',
    ],
    'Memory du bureau' => [
        'cle'=>'memory','icon'=>'🖥️','categorie'=>'Informatique et bureautique','niveau'=>'Facile','classe'=>'facile',
        'titre'=>'Memory','accent'=>'du bureau',
        'resume'=>'Retrouve dix paires de notions sur le matériel, Word et Excel. Dix secondes par paire.',
        'accroche'=>'Repère les associations et garde le rythme dans ce défi de mémoire bureautique.',
    ],
    'Cell Lab' => [
        'cle'=>'cycle','icon'=>'🧬','categorie'=>'Biologie cellulaire','niveau'=>'Moyen','classe'=>'moyen',
        'titre'=>'Cell','accent'=>'Lab',
        'resume'=>'Dix défis sur le cycle cellulaire, les organites et les méthodes de cytologie. Dix secondes par séquence.',
        'accroche'=>'Entre dans le laboratoire et remets les étapes biologiques dans le bon ordre.',
    ],
    'Atlas tectonique' => [
        'cle'=>'parcelle','icon'=>'🌍','categorie'=>'Géodynamique interne','niveau'=>'Difficile','classe'=>'difficile',
        'titre'=>'Atlas','accent'=>'tectonique',
        'resume'=>'Interprète dix situations de dorsale, subduction, collision et faille transformante.',
        'accroche'=>'Lis les mouvements des plaques et identifie la frontière tectonique.',
    ],
    'Enquête documentaire' => [
        'cle'=>'fouille','icon'=>'🔎','categorie'=>'Méthodologie documentaire','niveau'=>'Moyen','classe'=>'moyen',
        'titre'=>'Enquête','accent'=>'documentaire',
        'resume'=>'Dix missions sur les outils, les opérateurs et la fiabilité des sources. Dix secondes par mission.',
        'accroche'=>'Examine les indices et choisis la meilleure stratégie de recherche documentaire.',
    ],
];

const JEUX_VEDETTE = ['quiz','memory','cycle','parcelle','fouille'];

function illustration_svg(string $cle, bool $hero): string
{
    $icons=['quiz'=>'◉','memory'=>'▦','cycle'=>'◎','parcelle'=>'⌁','fouille'=>'⌕'];
    $colors=['quiz'=>['#6c2f13','#f2994a'],'memory'=>['#123b30','#7be0ad'],'cycle'=>['#28206b','#c9a8ff'],'parcelle'=>['#103c4a','#63d8e7'],'fouille'=>['#43300c','#ffd166']];
    if(!isset($icons[$cle])) return '';
    [$deep,$glow]=$colors[$cle];
    $height=$hero?'420':'340';
    $id='agro-'.$cle.'-'.($hero?'hero':'card');
    return '<svg viewBox="0 0 600 '.$height.'" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">'
        .'<defs><linearGradient id="'.$id.'" x1="0" y1="0" x2="1" y2="1"><stop stop-color="'.$deep.'"/><stop offset="1" stop-color="#090b10"/></linearGradient><radialGradient id="'.$id.'-glow"><stop stop-color="'.$glow.'" stop-opacity=".65"/><stop offset="1" stop-color="'.$deep.'" stop-opacity="0"/></radialGradient></defs>'
        .'<rect width="600" height="'.$height.'" fill="url(#'.$id.')"/><circle cx="430" cy="'.$height/2 .'" r="205" fill="url(#'.$id.'-glow)"/>'
        .'<path d="M0 '.($height*.72).' Q130 '.($height*.52).' 270 '.($height*.75).' T600 '.($height*.6).' V'.$height.'H0Z" fill="#080a0d" fill-opacity=".65"/>'
        .'<circle cx="430" cy="'.($height*.48).'" r="'.($hero?86:68).'" fill="none" stroke="'.$glow.'" stroke-opacity=".48" stroke-width="2"/>'
        .'<circle cx="430" cy="'.($height*.48).'" r="'.($hero?118:94).'" fill="none" stroke="'.$glow.'" stroke-opacity=".18" stroke-width="1" stroke-dasharray="5 9"/>'
        .'<text x="430" y="'.($height*.48+25).'" text-anchor="middle" font-family="Arial,sans-serif" font-size="'.($hero?88:72).'" fill="'.$glow.'">'.$icons[$cle].'</text></svg>';
}

function illustration_heros(string $cle): string { return illustration_svg($cle,true); }
function illustration_carte(string $cle): string { return illustration_svg($cle,false); }
