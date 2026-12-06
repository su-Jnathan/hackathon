<?php
/**
 * Chasseur de bugs C — banque de questions, lue uniquement par le serveur.
 *
 * Pour en ajouter une, copier un bloc :
 *   ['categorie' => …, 'question' => …, 'code' => … (facultatif),
 *       'choix' => [réponses], 'bonneReponse' => l'un des choix, mot pour mot]
 * Ne jamais placer ces réponses dans un fichier JavaScript : il serait lisible.
 */

declare(strict_types=1);

return [
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    int a;\n    printf('Entrez votre chiffre : ');\n    scanf(\"%d\", &a);\n    printf(\"%d\", a);\n    return 0;\n}",
        'choix' => ['Utilisation de guillemets simples \' \' au lieu de doubles " " dans printf (ligne 4)', 'Présence de & devant a dans scanf (ligne 5)', 'Aucune erreur'],
        'bonneReponse' => 'Utilisation de guillemets simples \' \' au lieu de doubles " " dans printf (ligne 4)'],
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    float a = 2, b = 1;\n    int x = -b / a;\n    printf(\"La valeur de X est %f\", x);\n    return 0;\n}",
        'choix' => ['Aucune erreur', 'Incompatibilité de type : x est un int mais affiché avec %f (ligne 5)', 'Division impossible entre float et int'],
        'bonneReponse' => 'Incompatibilité de type : x est un int mais affiché avec %f (ligne 5)'],
    ['categorie' => '', 'question' => '', 'code' => "void addition(){\n    int a = 2, b = 2;\n    printf(\"Le resultat est : %d\", a + b);\n}\nint main(){\n    addition(a, b);\n    return 0;\n}",
        'choix' => ['Passage de paramètres (a, b) à une fonction déclarée sans paramètres (ligne 6)', 'Aucune erreur', 'Erreur de type : void à la ligne 1'],
        'bonneReponse' => 'Passage de paramètres (a, b) à une fonction déclarée sans paramètres (ligne 6)'],
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    int nombre = 10\n    printf(\"Nombre : %d\", nombre);\n    return 0;\n}",
        'choix' => ['Absence de point-virgule \';\' à la fin de la ligne 3', 'Aucune erreur', 'Mauvais spécificateur de format %d'],
        'bonneReponse' => 'Absence de point-virgule \';\' à la fin de la ligne 3'],
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    const int MAX = 100;\n    MAX = 200;\n    printf(\"%d\", MAX);\n    return 0;\n}",
        'choix' => ['Tentative de modification d\'une constante (const) à la ligne 4', 'Aucune erreur', 'Absence de type pour MAX'],
        'bonneReponse' => 'Tentative de modification d\'une constante (const) à la ligne 4'],
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    int x = 5;\n    if (x == 5) {\n        printf(\"Valide\");\n    return 0;\n}",
        'choix' => ['Accolade fermante \'}\' manquante pour fermer le bloc if ou main', 'Erreur dans la condition ==', 'Aucune erreur'],
        'bonneReponse' => 'Accolade fermante \'}\' manquante pour fermer le bloc if ou main'],
    ['categorie' => '', 'question' => '', 'code' => "int somme(int a, int b){\n    return a + b;\n}\nint main(){\n    int res = somme(5);\n    printf(\"%d\", res);\n    return 0;\n}",
        'choix' => ['Nombre d\'arguments insuffisant lors de l\'appel à somme(5) (ligne 5)', 'Aucune erreur', 'La fonction somme ne peut pas retourner un int'],
        'bonneReponse' => 'Nombre d\'arguments insuffisant lors de l\'appel à somme(5) (ligne 5)'],
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    int age;\n    printf(\"Votre age : \");\n    scanf(\"%d\", age);\n    return 0;\n}",
        'choix' => ['Absence de l\'opérateur d\'adresse \'&\' devant age dans scanf (ligne 5)', 'Aucune erreur', 'Il faut utiliser %f pour un int'],
        'bonneReponse' => 'Absence de l\'opérateur d\'adresse \'&\' devant age dans scanf (ligne 5)'],
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    char lettre = \"A\";\n    printf(\"%c\", lettre);\n    return 0;\n}",
        'choix' => ['Affectation d\'une chaîne "A" au lieu d\'un caractère \'A\' à un char (ligne 3)', 'Aucune erreur', 'Mauvais format %c dans printf'],
        'bonneReponse' => 'Affectation d\'une chaîne "A" au lieu d\'un caractère \'A\' à un char (ligne 3)'],
    ['categorie' => '', 'question' => '', 'code' => "#include <stdio.h>\nint main(){\n    int tab[3] = {10, 20, 30};\n    printf(\"%d\", tab(1));\n    return 0;\n}",
        'choix' => ['Utilisation de parenthèses tab(1) au lieu de crochets tab[1] (ligne 4)', 'Aucune erreur', 'Taille du tableau invalide'],
        'bonneReponse' => 'Utilisation de parenthèses tab(1) au lieu de crochets tab[1] (ligne 4)'],
];
