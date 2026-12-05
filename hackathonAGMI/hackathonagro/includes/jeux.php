<?php
/** Catalogue commun des cinq jeux et lien avec les noms exacts de schema.sql. */
declare(strict_types=1);

const JEUX_AGRO = [
    'quiz' => ['nom'=>'Quiz Terre vivante','cours'=>'Géodynamique interne','chemin'=>'agro/quiz.php','duree'=>10,'etapes'=>10,'unite'=>'question','description'=>'Structure terrestre, séismes, volcans et roches magmatiques.'],
    'memory' => ['nom'=>'Memory du bureau','cours'=>'Informatique générale et bureautique','chemin'=>'agro/memory.php','duree'=>10,'etapes'=>10,'unite'=>'paire','description'=>'Matériel informatique et notions de Word et Excel.'],
    'cycle' => ['nom'=>'Cell Lab','cours'=>'Biologie cellulaire','chemin'=>'agro/cycle.php','duree'=>10,'etapes'=>10,'unite'=>'séquence','description'=>'Cycle cellulaire et méthodes de cytologie.'],
    'parcelle' => ['nom'=>'Atlas tectonique','cours'=>'Géodynamique interne','chemin'=>'agro/parcelle.php','duree'=>10,'etapes'=>10,'unite'=>'question','description'=>'Dorsale, subduction, collision et faille transformante.'],
    'fouille' => ['nom'=>'Enquête documentaire','cours'=>'Méthodologie de la recherche documentaire','chemin'=>'agro/fouille.php','duree'=>10,'etapes'=>10,'unite'=>'mission','description'=>'Outils de recherche et évaluation de la fiabilité des sources.'],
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
