<?php
/**
 * QCM Ultime — banque de questions, lue uniquement par le serveur.
 *
 * Pour en ajouter une, copier un bloc :
 *   ['categorie' => …, 'question' => …, 'code' => … (facultatif),
 *       'choix' => [réponses], 'bonneReponse' => l'un des choix, mot pour mot]
 * Ne jamais placer ces réponses dans un fichier JavaScript : il serait lisible.
 */

declare(strict_types=1);

return [
    ['categorie' => 'JavaScript — Coercition', 'question' => 'Quel est le résultat exact de ces trois instructions ?', 'code' => "console.log(typeof NaN);\nconsole.log(NaN === NaN);\nconsole.log(Object.is(NaN, NaN));",
        'choix' => ['number, false, true', 'NaN, true, true', 'number, true, false', 'undefined, false, false'],
        'bonneReponse' => 'number, false, true'],
    ['categorie' => 'Python — Mutabilité', 'question' => 'Quel sera le résultat exact de ce programme ?', 'code' => "def modifier(liste, valeur=[]):\n    valeur.append(liste[0])\n    return valeur\n\na = modifier([10])\nb = modifier([20])\nc = modifier([30], [])\nprint(a, b, c)",
        'choix' => ['[10, 20] [10, 20] [30]', '[10] [20] [30]', '[10] [10, 20] [30]', '[10, 20, 30] [10, 20, 30] [30]'],
        'bonneReponse' => '[10, 20] [10, 20] [30]'],
    ['categorie' => 'Algorithmique — Complexité amortie', 'question' => 'Un tableau dynamique double sa capacité chaque fois qu\'il est plein. Quelle est la complexité amortie totale de n insertions successives, en partant d\'un tableau vide ?',
        'choix' => ['O(n)', 'O(n²)', 'O(n log n)', 'O(log n)'],
        'bonneReponse' => 'O(n)'],
    ['categorie' => 'Réseaux — TCP', 'question' => 'Un récepteur TCP reçoit des segments dans le désordre. Quel mécanisme permet de reconstituer le flux d\'octets dans le bon ordre ?',
        'choix' => ['Les numéros de séquence TCP et la mise en tampon', 'Les tables ARP', 'La résolution DNS', 'La traduction d’adresses NAT'],
        'bonneReponse' => 'Les numéros de séquence TCP et la mise en tampon'],
    ['categorie' => 'Théorie de la complexité — NP', 'question' => 'Si un seul problème NP-complet possède un algorithme déterministe en temps polynomial, quelle conséquence théorique s\'ensuit ?',
        'choix' => ['P = NP', 'P ≠ NP', 'Tous les problèmes NP deviennent indécidables', 'La classe NP disparaît'],
        'bonneReponse' => 'P = NP'],
    ['categorie' => 'Java — Gestion mémoire', 'question' => 'En Java, que peut-il arriver à un objet qui n\'est plus accessible depuis aucune référence vivante ?',
        'choix' => ['Il devient éligible à la récupération par le Garbage Collector', 'Il est détruit immédiatement', 'Il est automatiquement déplacé dans la pile', 'Il est conservé définitivement dans le tas'],
        'bonneReponse' => 'Il devient éligible à la récupération par le Garbage Collector'],
    ['categorie' => 'Git — Rebase avancé', 'question' => 'Que fait exactement la commande `git rebase --onto origin/main feature~3 feature` ?', 'code' => 'git rebase --onto origin/main feature~3 feature',
        'choix' => ['Rejoue sur origin/main les commits de feature situés après feature~3, puis déplace feature sur le nouvel historique', 'Fusionne origin/main dans feature en créant systématiquement un commit de merge', 'Supprime les trois derniers commits de feature sans modifier origin/main', 'Rejoue tous les commits de origin/main sur feature'],
        'bonneReponse' => 'Rejoue sur origin/main les commits de feature situés après feature~3, puis déplace feature sur le nouvel historique'],
    ['categorie' => 'Bases de données — Transactions', 'question' => 'Quel niveau d\'isolation SQL vise à garantir un résultat équivalent à une exécution séquentielle des transactions concurrentes ?',
        'choix' => ['SERIALIZABLE', 'READ UNCOMMITTED', 'READ COMMITTED', 'REPEATABLE READ'],
        'bonneReponse' => 'SERIALIZABLE'],
    ['categorie' => 'Algorithmique — Graphes', 'question' => 'Dans un graphe pondéré contenant des arêtes de poids négatif, quelle affirmation décrit correctement l\'algorithme de Dijkstra ?',
        'choix' => ['Il ne garantit généralement plus les plus courts chemins', 'Il garantit toujours les plus courts chemins', 'Il fonctionne uniquement sur les graphes orientés', 'Il devient équivalent à Bellman-Ford'],
        'bonneReponse' => 'Il ne garantit généralement plus les plus courts chemins'],
    ['categorie' => 'Systèmes distribués — Théorème FLP', 'question' => 'Dans un système distribué entièrement asynchrone, que démontre le théorème FLP pour un algorithme déterministe de consensus lorsqu\'une seule panne par arrêt est possible ?',
        'choix' => ['Il est impossible de garantir la terminaison dans tous les cas, même si au plus un processus tombe en panne', 'Il est impossible de garantir que deux processus décident des valeurs différentes', 'Le consensus devient toujours possible dès que trois processus sont disponibles', 'Chaque message doit être reçu dans un délai maximal connu'],
        'bonneReponse' => 'Il est impossible de garantir la terminaison dans tous les cas, même si au plus un processus tombe en panne'],
];
