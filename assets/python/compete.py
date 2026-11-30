# -*- coding: utf-8 -*-
# =====================================================================
# TD 1 - IGL2 : gestion de la distribution de kits numeriques
# Fichier : compete.py  ->  INTERFACE CONSOLE (saisie et affichage)
#
# La logique metier est dans gestion_kits.py : ce fichier ne contient
# aucune regle de gestion, il se contente de demander les donnees,
# d'appeler une fonction metier et d'afficher le resultat.
#
# Saisie controlee : chaque valeur est redemandee tant qu'elle ne
# respecte pas sa regle. Le programme n'avance pas avec une valeur
# fausse. Taper "annuler" a n'importe quelle question abandonne la
# saisie en cours et revient au menu.
#
# Lancement :  python compete.py
#              (les deux fichiers doivent etre dans le meme dossier)
#
# Tests    :  python -m pytest -v test_compete.py
#             Toutes les lectures du clavier passent par la fonction
#             "lire" ci-dessous. Un test la remplace par une fonction
#             qui renvoie des reponses preparees : l'interface est donc
#             testable sans clavier et sans intervention humaine.
# =====================================================================

import gestion_kits as gk

MOT_ANNULER = "annuler"
MESSAGE_ABANDON = "  Saisie abandonnee, aucune donnee enregistree."


# --- Lecture du clavier ------------------------------------------------
# Tout le fichier passe par cette seule fonction pour lire une reponse.
# C'est ce qui rend l'interface testable : un test remplace "lire" par
# une fonction qui renvoie des reponses preparees, sans clavier reel.
#   Exemple (dans un test) :
#       compete.lire = lambda message: "ETU001"
# En utilisation normale, "lire" appelle simplement input().

def lire(message):
    """Seul point du fichier qui lit une reponse au clavier."""
    return input(message)


# --- Saisies controlees ------------------------------------------------
# Chaque fonction boucle tant que la valeur est fausse.
# Elle renvoie None uniquement si l'utilisateur tape "annuler".

def demander_texte(message):
    """Texte libre, le vide est accepte (exemple : situation sociale)."""
    return lire(message).strip()


def demander_texte_obligatoire(message):
    """Redemande tant que la reponse est vide."""
    while True:
        texte = lire(message).strip()
        if texte.lower() == MOT_ANNULER:
            return None
        if texte != "":
            return texte
        print("  >> Valeur obligatoire : tapez quelque chose.")


def demander_nom(message):
    """RG02 : redemande tant que le nom n'est pas compose de lettres."""
    while True:
        texte = lire(message).strip()
        if texte.lower() == MOT_ANNULER:
            return None
        if gk.nom_est_valide(texte) == True:
            return texte
        print("  >> RG02 : uniquement des lettres (espaces, tirets et "
              "apostrophes autorises), pas de chiffre.")


def demander_niveau(message):
    """RG04 : redemande tant que le niveau n'est pas une lettre + un chiffre."""
    while True:
        texte = lire(message).strip().upper()
        if texte.lower() == MOT_ANNULER:
            return None
        if gk.niveau_est_valide(texte) == True:
            return texte
        print("  >> RG04 : une lettre suivie d'un chiffre, parmi " +
              ", ".join(gk.NIVEAUX_AUTORISES) + ".")


def demander_entier_entre(message, minimum, maximum):
    """Redemande tant que la valeur n'est pas un entier dans les bornes."""
    while True:
        texte = lire(message).strip()
        if texte.lower() == MOT_ANNULER:
            return None
        try:
            valeur = int(texte)
        except ValueError:
            print("  >> Tapez un nombre entier, sans lettre.")
            continue
        if valeur < minimum or valeur > maximum:
            print("  >> Valeur obligatoirement comprise entre " + str(minimum) +
                  " et " + str(maximum) + " inclus.")
            continue
        return valeur


def demander_nombre_entre(message, minimum, maximum):
    """Redemande tant que la valeur n'est pas un nombre dans les bornes."""
    while True:
        texte = lire(message).strip().replace(",", ".")
        if texte.lower() == MOT_ANNULER:
            return None
        try:
            valeur = float(texte)
        except ValueError:
            print("  >> Tapez un nombre, sans lettre.")
            continue
        if valeur < minimum or valeur > maximum:
            print("  >> Valeur obligatoirement comprise entre " + str(minimum) +
                  " et " + str(maximum) + " inclus.")
            continue
        return valeur


def demander_nombre_positif(message):
    """Redemande tant que la valeur n'est pas un nombre superieur ou egal a 0."""
    while True:
        texte = lire(message).strip().replace(",", ".")
        if texte.lower() == MOT_ANNULER:
            return None
        try:
            valeur = float(texte)
        except ValueError:
            print("  >> Tapez un nombre, sans lettre.")
            continue
        if valeur < 0:
            print("  >> La valeur doit etre superieure ou egale a zero.")
            continue
        return valeur


def demander_entier_positif(message):
    """Redemande tant que la valeur n'est pas un entier superieur ou egal a 0."""
    while True:
        texte = lire(message).strip()
        if texte.lower() == MOT_ANNULER:
            return None
        try:
            valeur = int(texte)
        except ValueError:
            print("  >> Tapez un nombre entier, sans lettre.")
            continue
        if valeur < 0:
            print("  >> La quantite doit etre superieure ou egale a zero.")
            continue
        return valeur


def demander_oui_non(message):
    """Redemande tant que la reponse n'est pas o ou n."""
    while True:
        reponse = lire(message + " (o/n) : ").strip().lower()
        if reponse == MOT_ANNULER:
            return None
        if reponse == "o" or reponse == "oui":
            return True
        if reponse == "n" or reponse == "non":
            return False
        print("  >> Repondez par o (oui) ou n (non).")


def demander_choix_menu(message):
    """Choix du menu : le texte est renvoye tel quel, le menu le controle."""
    return lire(message).strip()


def demander_pieces(message):
    """Transforme une saisie du type 'piece1, piece2' en liste de pieces."""
    texte = lire(message).strip()
    pieces = []
    if texte == "":
        return pieces
    for morceau in texte.split(","):
        morceau = morceau.strip()
        if morceau != "":
            pieces.append(morceau)
    return pieces


# --- Affichages --------------------------------------------------------

def afficher_resultat(resultat):
    """Affiche le couple (succes, message) renvoye par la logique metier."""
    succes = resultat[0]
    message = resultat[1]
    if succes == True:
        print("  [OK]    " + message)
    else:
        print("  [REFUS] " + message)


def oui_non(valeur):
    if valeur == True:
        return "Oui"
    return "Non"


def nombre_affiche(valeur):
    """Affiche 15 plutot que 15.0 quand le nombre est entier."""
    if valeur == int(valeur):
        return str(int(valeur))
    return str(valeur)


def afficher_etudiant(etudiant):
    print("  Identifiant       :", etudiant["identifiant"])
    print("  Nom complet       :", etudiant["nom_complet"])
    print("  Age               :", etudiant["age"])
    print("  Niveau            :", etudiant["niveau"])
    print("  Moyenne           :", nombre_affiche(etudiant["moyenne"]), "/ 20")
    print("  Revenu du menage  :", nombre_affiche(etudiant["revenu_menage"]), "FCFA")
    print("  Faible revenu     :", oui_non(gk.est_faible_revenu(etudiant["revenu_menage"])))
    print("  Situation sociale :", etudiant["situation_sociale"])
    print("  Handicap          :", oui_non(etudiant["situation_handicap"]))
    print("  Parents decedes   :", oui_non(etudiant["parents_decedes"]))
    if len(etudiant["pieces_fournies"]) == 0:
        print("  Pieces fournies   : aucune")
    else:
        print("  Pieces fournies   :", ", ".join(etudiant["pieces_fournies"]))
    print("  Score de priorite :", gk.calculer_priorite(etudiant["identifiant"]), "/ 10")


def afficher_demande(demande):
    print("  " + demande["identifiant"] +
          " | etudiant : " + demande["identifiant_etudiant"] +
          " | campagne : " + demande["campagne"] +
          " | kit : " + demande["type_kit"] +
          " | statut : " + demande["statut"] +
          " | score : " + str(demande["score"]))


# --- Actions du menu ---------------------------------------------------

def action_ajouter_etudiant():
    print("\n--- Enregistrer un etudiant ---")
    print("  (tapez 'annuler' a tout moment pour abandonner)")

    identifiant = demander_texte_obligatoire("Identifiant (ex : ETU001)  : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return

    nom_complet = demander_nom("Nom complet (lettres)      : ")
    if nom_complet is None:
        print(MESSAGE_ABANDON)
        return

    age = demander_entier_entre("Age (16 a 35)              : ",
                                gk.AGE_MINIMUM, gk.AGE_MAXIMUM)
    if age is None:
        print(MESSAGE_ABANDON)
        return

    niveau = demander_niveau("Niveau (L1/L2/L3/M1/M2)    : ")
    if niveau is None:
        print(MESSAGE_ABANDON)
        return

    moyenne = demander_nombre_entre("Moyenne (0 a 20)           : ",
                                    gk.MOYENNE_MINIMUM, gk.MOYENNE_MAXIMUM)
    if moyenne is None:
        print(MESSAGE_ABANDON)
        return

    revenu = demander_nombre_positif("Revenu du menage (FCFA)    : ")
    if revenu is None:
        print(MESSAGE_ABANDON)
        return

    situation = demander_texte("Situation sociale          : ")

    handicap = demander_oui_non("Situation de handicap ?")
    if handicap is None:
        print(MESSAGE_ABANDON)
        return

    parents = demander_oui_non("Les deux parents sont decedes ?")
    if parents is None:
        print(MESSAGE_ABANDON)
        return

    print("Pieces obligatoires :", ", ".join(gk.PIECES_OBLIGATOIRES))
    pieces = demander_pieces("Pieces fournies (separees par des virgules) : ")

    afficher_resultat(gk.ajouter_etudiant(identifiant, nom_complet, age, niveau,
                                          moyenne, revenu, situation,
                                          handicap, parents, pieces))


def action_rechercher_etudiant():
    print("\n--- Rechercher un etudiant ---")
    identifiant = demander_texte_obligatoire("Identifiant : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    etudiant = gk.rechercher_etudiant(identifiant)
    if etudiant is None:
        print("  [REFUS] Etudiant introuvable :", identifiant)
    else:
        afficher_etudiant(etudiant)


def action_modifier_etudiant():
    print("\n--- Modifier le nom d'un etudiant ---")
    identifiant = demander_texte_obligatoire("Identifiant         : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    nouveau_nom = demander_nom("Nouveau nom complet : ")
    if nouveau_nom is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.modifier_etudiant(identifiant, nouveau_nom))


def action_ajouter_piece():
    print("\n--- Ajouter une piece justificative a un etudiant ---")
    identifiant = demander_texte_obligatoire("Identifiant : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    print("Pieces obligatoires :", ", ".join(gk.PIECES_OBLIGATOIRES))
    piece = demander_texte_obligatoire("Piece remise : ")
    if piece is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.ajouter_piece(identifiant, piece))


def action_ouvrir_campagne():
    print("\n--- Ouvrir une campagne ---")
    nom = demander_texte_obligatoire("Nom de la campagne : ")
    if nom is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.ouvrir_campagne(nom))


def action_cloturer_campagne():
    print("\n--- Cloturer une campagne ---")
    nom = demander_texte_obligatoire("Nom de la campagne : ")
    if nom is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.cloturer_campagne(nom))


def action_definir_stock():
    print("\n--- Definir le stock d'un type de kit ---")
    type_kit = demander_texte_obligatoire("Type de kit         : ")
    if type_kit is None:
        print(MESSAGE_ABANDON)
        return
    quantite = demander_entier_positif("Quantite disponible : ")
    if quantite is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.definir_stock(type_kit, quantite))


def action_consulter_stock():
    print("\n--- Consulter le stock d'un type de kit ---")
    type_kit = demander_texte_obligatoire("Type de kit : ")
    if type_kit is None:
        print(MESSAGE_ABANDON)
        return
    print("  Stock disponible pour", type_kit, ":", gk.consulter_stock(type_kit), "unite(s)")


def action_creer_demande():
    print("\n--- Creer une demande ---")
    identifiant = demander_texte_obligatoire("Identifiant de l'etudiant : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    campagne = demander_texte_obligatoire("Nom de la campagne        : ")
    if campagne is None:
        print(MESSAGE_ABANDON)
        return
    type_kit = demander_texte_obligatoire("Type de kit               : ")
    if type_kit is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.creer_demande(identifiant, campagne, type_kit))


def demander_demande(message):
    """Demande l'identifiant d'une demande, obligatoire."""
    return demander_texte_obligatoire(message)


def action_soumettre_demande():
    print("\n--- Soumettre une demande ---")
    identifiant = demander_demande("Identifiant de la demande (ex : DEM1) : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.soumettre_demande(identifiant))


def action_verifier_completude():
    print("\n--- Verifier la completude d'une demande ---")
    identifiant = demander_demande("Identifiant de la demande : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.verifier_completude(identifiant))


def action_verifier_eligibilite():
    print("\n--- Verifier l'eligibilite d'une demande ---")
    identifiant = demander_demande("Identifiant de la demande : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.verifier_eligibilite(identifiant))


def action_valider_demande():
    print("\n--- Valider une demande recevable ---")
    identifiant = demander_demande("Identifiant de la demande : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.valider_demande(identifiant))


def action_attribuer_kit():
    print("\n--- Attribuer un kit ---")
    identifiant = demander_demande("Identifiant de la demande : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.attribuer_kit(identifiant))


def action_annuler_demande():
    print("\n--- Annuler une demande ---")
    identifiant = demander_demande("Identifiant de la demande : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    afficher_resultat(gk.annuler_demande(identifiant))


def action_lister_demandes():
    print("\n--- Consulter les demandes ---")
    print("   0 - toutes les demandes")
    numero = 1
    for statut in gk.LISTE_STATUTS:
        print("  ", numero, "-", statut)
        numero = numero + 1
    choix = demander_entier_entre("Votre choix : ", 0, len(gk.LISTE_STATUTS))
    if choix is None:
        print(MESSAGE_ABANDON)
        return

    statut_choisi = None
    if choix >= 1:
        statut_choisi = gk.LISTE_STATUTS[choix - 1]

    liste = gk.lister_demandes(statut_choisi)
    if len(liste) == 0:
        print("  Aucune demande a afficher.")
    else:
        for demande in liste:
            afficher_demande(demande)
        print("  Total :", len(liste), "demande(s)")


def action_classer_demandes():
    print("\n--- Classement des demandes par score decroissant ---")
    campagne = demander_texte("Campagne (laisser vide pour toutes) : ")
    if campagne == "":
        liste = gk.classer_demandes()
    else:
        liste = gk.classer_demandes(campagne)

    if len(liste) == 0:
        print("  Aucune demande recevable ou validee a classer.")
    else:
        rang = 1
        for demande in liste:
            print("  Rang " + str(rang) + " -> score " + str(demande["score"]) +
                  " : " + demande["identifiant"] +
                  " (" + demande["identifiant_etudiant"] +
                  ", campagne " + demande["campagne"] + ")")
            rang = rang + 1


def action_calculer_priorite():
    print("\n--- Score de priorite d'un etudiant ---")
    identifiant = demander_texte_obligatoire("Identifiant : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    etudiant = gk.rechercher_etudiant(identifiant)
    if etudiant is None:
        print("  [REFUS] Etudiant introuvable :", identifiant)
    else:
        print("  Score de priorite de", etudiant["identifiant"], ":",
              gk.calculer_priorite(etudiant["identifiant"]), "/ 10")


def action_afficher_journal():
    print("\n--- Journal d'une demande (tracabilite) ---")
    identifiant = demander_demande("Identifiant de la demande : ")
    if identifiant is None:
        print(MESSAGE_ABANDON)
        return
    demande = gk.rechercher_demande(identifiant)
    if demande is None:
        print("  [REFUS] Demande introuvable :", identifiant)
    else:
        afficher_demande(demande)
        for ligne in demande["journal"]:
            print("     -", ligne)


def action_sauvegarder():
    print("\n--- Sauvegarder les donnees ---")
    afficher_resultat(gk.sauvegarder_donnees())


def action_charger():
    print("\n--- Charger les donnees ---")
    afficher_resultat(gk.charger_donnees())


# --- Menu principal ----------------------------------------------------

def afficher_menu():
    print("\n==============================================================")
    print("  GESTION DE LA DISTRIBUTION DE KITS NUMERIQUES AUX ETUDIANTS")
    print("==============================================================")
    print("   1 - Enregistrer un etudiant")
    print("   2 - Rechercher un etudiant")
    print("   3 - Modifier le nom d'un etudiant")
    print("   4 - Ajouter une piece justificative a un etudiant")
    print("   5 - Ouvrir une campagne")
    print("   6 - Cloturer une campagne")
    print("   7 - Definir le stock d'un type de kit")
    print("   8 - Consulter le stock d'un type de kit")
    print("   9 - Creer une demande")
    print("  10 - Soumettre une demande")
    print("  11 - Verifier la completude d'une demande")
    print("  12 - Verifier l'eligibilite d'une demande")
    print("  13 - Valider une demande recevable")
    print("  14 - Attribuer un kit")
    print("  15 - Annuler une demande")
    print("  16 - Consulter les demandes")
    print("  17 - Afficher le classement des demandes")
    print("  18 - Calculer le score de priorite d'un etudiant")
    print("  19 - Afficher le journal d'une demande")
    print("  20 - Sauvegarder les donnees")
    print("  21 - Charger les donnees")
    print("   0 - Quitter")


def main():
    continuer = True
    while continuer:
        afficher_menu()
        choix = demander_choix_menu("Votre choix : ")

        if choix == "1":
            action_ajouter_etudiant()
        elif choix == "2":
            action_rechercher_etudiant()
        elif choix == "3":
            action_modifier_etudiant()
        elif choix == "4":
            action_ajouter_piece()
        elif choix == "5":
            action_ouvrir_campagne()
        elif choix == "6":
            action_cloturer_campagne()
        elif choix == "7":
            action_definir_stock()
        elif choix == "8":
            action_consulter_stock()
        elif choix == "9":
            action_creer_demande()
        elif choix == "10":
            action_soumettre_demande()
        elif choix == "11":
            action_verifier_completude()
        elif choix == "12":
            action_verifier_eligibilite()
        elif choix == "13":
            action_valider_demande()
        elif choix == "14":
            action_attribuer_kit()
        elif choix == "15":
            action_annuler_demande()
        elif choix == "16":
            action_lister_demandes()
        elif choix == "17":
            action_classer_demandes()
        elif choix == "18":
            action_calculer_priorite()
        elif choix == "19":
            action_afficher_journal()
        elif choix == "20":
            action_sauvegarder()
        elif choix == "21":
            action_charger()
        elif choix == "0":
            continuer = False
        else:
            print("  Choix invalide : tapez un numero du menu.")

    print("\nFin du programme. Au revoir.")


# on lance le menu seulement si on execute ce fichier
if __name__ == "__main__":
    main()
