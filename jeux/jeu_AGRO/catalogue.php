<?php
/** Catalogue des cinq jeux Agro : noms exacts de la table `jeux` (db/schema.sql). */
declare(strict_types=1);

const JEUX_AGRO = [
    'quiz' => ['resume'=>'Dix questions sur la structure de la Terre, les séismes, les volcans et les roches. Dix secondes par question.','nom'=>'Quiz Terre vivante','cours'=>'Géodynamique interne','chemin'=>'jeux/jeu_AGRO/quiz.php','duree'=>10,'etapes'=>10,'unite'=>'question','description'=>'Structure terrestre, séismes, volcans et roches magmatiques.'],
    'memory' => ['resume'=>'Retrouve dix paires de notions sur le matériel, Word et Excel. Dix secondes par paire.','nom'=>'Memory du bureau','cours'=>'Informatique générale et bureautique','chemin'=>'jeux/jeu_AGRO/memory.php','duree'=>10,'etapes'=>10,'unite'=>'paire','description'=>'Matériel informatique et notions de Word et Excel.'],
    'cycle' => ['resume'=>'Dix défis sur le cycle cellulaire, les organites et les méthodes de cytologie. Dix secondes par séquence.','nom'=>'Cell Lab','cours'=>'Biologie cellulaire','chemin'=>'jeux/jeu_AGRO/cycle.php','duree'=>10,'etapes'=>10,'unite'=>'séquence','description'=>'Cycle cellulaire et méthodes de cytologie.'],
    'parcelle' => ['resume'=>'Interprète dix situations de dorsale, subduction, collision et faille transformante.','nom'=>'Atlas tectonique','cours'=>'Géodynamique interne','chemin'=>'jeux/jeu_AGRO/parcelle.php','duree'=>10,'etapes'=>10,'unite'=>'question','description'=>'Dorsale, subduction, collision et faille transformante.'],
    'fouille' => ['resume'=>'Dix missions sur les outils, les opérateurs et la fiabilité des sources. Dix secondes par mission.','nom'=>'Enquête documentaire','cours'=>'Méthodologie de la recherche documentaire','chemin'=>'jeux/jeu_AGRO/fouille.php','duree'=>10,'etapes'=>10,'unite'=>'mission','description'=>'Outils de recherche et évaluation de la fiabilité des sources.'],
];

function jeu_agro(string $slug): ?array
{
    return JEUX_AGRO[$slug] ?? null;
}

function jeu_agro_par_nom(string $nom): ?array
{
    foreach (JEUX_AGRO as $slug => $jeu) {
        if ($jeu['nom'] === $nom) return ['slug'=>$slug] + $jeu;
    }
    return null;
}
