# -*- coding: utf-8 -*-
# =====================================================================
# TD 0 - IGL2 : taux de participation de l'entreprise aux frais de repas
# Programme ecrit a partir du cahier des charges (specification TD 0)
#
# Section 2 - Regles de gestion :
#   celibataire = 20 %, marie = 25 %
#   + 10 points par enfant
#   + 10 points si le salaire est strictement inferieur a 80 000 FCFA
#   taux final plafonne a 50 %
#   le prix du repas n'est pas demande : on affiche un pourcentage
#
# Section 9 - Formule :  taux brut = B + (10 x N) + S
#                        taux final = min(50, taux brut)
# =====================================================================


# --- Constantes (section 2 et section 9 du cahier) -------------------

TAUX_CELIBATAIRE = 20
TAUX_MARIE = 25
POINTS_PAR_ENFANT = 10
POINTS_PETIT_SALAIRE = 10
SEUIL_SALAIRE = 80000       # seuil strict : majoration si salaire < 80000
PLAFOND = 50


# --- Verification des donnees (section 3 et section 5 du cahier) -----
# Ces fonctions ne font ni saisie ni affichage : elles renvoient la
# valeur correcte, ou None si la valeur est invalide.

def nom_valide(texte):
    """EF-01 : le nom est obligatoire et non vide."""
    nom = texte.strip()
    if nom == "":
        return None
    return nom


def situation_valide(texte):
    """EF-02 et EF-12 : seulement celibataire ou marie,
    en acceptant les majuscules, les accents et les espaces en trop."""
    mot = texte.strip().lower()
    mot = mot.replace("é", "e").replace("è", "e").replace("ê", "e")
    if mot == "c" or mot.startswith("celib"):
        return "celibataire"
    if mot == "m" or mot.startswith("mari"):
        return "marie"
    return None


def entier_valide(texte):
    """EF-03 : nombre entier superieur ou egal a zero."""
    try:
        nombre = int(texte.strip())
    except ValueError:
        return None
    if nombre < 0:
        return None
    return nombre


def salaire_valide(texte):
    """EF-04 : nombre superieur ou egal a zero, exprime en FCFA."""
    mot = texte.strip().replace(" ", "").replace(",", ".")
    try:
        salaire = float(mot)
    except ValueError:
        return None
    if salaire < 0:
        return None
    if salaire == int(salaire):      # 75000.0 est affiche 75000
        return int(salaire)
    return salaire


# --- Calcul du taux (section 9 du cahier) ----------------------------
# ENF-03 : le calcul est separe des saisies et des affichages,
# il peut donc etre teste tout seul.

def calculer_taux_base(situation):
    """EF-05 : 20 % pour un celibataire, 25 % pour un marie."""
    if situation == "marie":
        return TAUX_MARIE
    return TAUX_CELIBATAIRE


def calculer_majoration_enfants(nb_enfants):
    """EF-06 : 10 points par enfant."""
    return POINTS_PAR_ENFANT * nb_enfants


def calculer_majoration_salaire(salaire):
    """EF-07 : 10 points si le salaire est strictement inferieur au seuil."""
    if salaire < SEUIL_SALAIRE:
        return POINTS_PETIT_SALAIRE
    return 0


def calculer_taux_brut(situation, nb_enfants, salaire):
    """Taux brut = B + (10 x N) + S."""
    return (calculer_taux_base(situation)
            + calculer_majoration_enfants(nb_enfants)
            + calculer_majoration_salaire(salaire))


def appliquer_plafond(taux_brut):
    """EF-08 : taux final = min(50, taux brut)."""
    if taux_brut > PLAFOND:
        return PLAFOND
    return taux_brut


# --- Saisies au clavier (EF-10 : une erreur n'arrete pas le programme)

def demander_nom(message):
    while True:
        nom = nom_valide(input(message))
        if nom is not None:
            return nom
        print("  Erreur : le nom ne doit pas etre vide.")


def demander_situation(message):
    while True:
        situation = situation_valide(input(message))
        if situation is not None:
            return situation
        print("  Erreur : repondre 'celibataire' ou 'marie'.")


def demander_entier(message):
    while True:
        nombre = entier_valide(input(message))
        if nombre is not None:
            return nombre
        print("  Erreur : il faut un nombre entier positif ou nul.")


def demander_salaire(message):
    while True:
        salaire = salaire_valide(input(message))
        if salaire is not None:
            return salaire
        print("  Erreur : il faut un nombre positif ou nul (exemple : 75000).")


def saisir_salarie(numero):
    """Section 4 du cahier : saisie d'un salarie, avec possibilite de
    corriger la fiche avant le calcul (EF-11) ou de l'abandonner."""
    print("\n--- Salarie numero", numero, "---")
    nom = demander_nom("Nom ou identifiant : ")
    situation = demander_situation("Situation (celibataire / marie) : ")
    nb_enfants = demander_entier("Nombre d'enfants : ")
    salaire = demander_salaire("Salaire mensuel (FCFA) : ")

    while True:
        print("\nRecapitulatif :", nom, "|", situation, "|",
              nb_enfants, "enfant(s) |", salaire, "FCFA")
        choix = input("Valider (v) / Corriger (c) / Abandonner (a) : ").strip().lower()

        if choix == "v" or choix == "":
            return [nom, situation, nb_enfants, salaire]

        if choix == "a":
            return None          # fiche abandonnee : dossier rejete (EF-15)

        if choix == "c":
            print("  1. Nom   2. Situation   3. Enfants   4. Salaire")
            champ = input("  Quel champ corriger ? ").strip()
            if champ == "1":
                nom = demander_nom("Nom ou identifiant : ")
            elif champ == "2":
                situation = demander_situation("Situation (celibataire / marie) : ")
            elif champ == "3":
                nb_enfants = demander_entier("Nombre d'enfants : ")
            elif champ == "4":
                salaire = demander_salaire("Salaire mensuel (FCFA) : ")
            else:
                print("  Choix inconnu.")
        else:
            print("  Reponse inconnue : repondre v, c ou a.")


# --- Affichage du resultat (EF-01, EF-09, EF-13, EF-14) --------------

def afficher_resultat(nom, situation, nb_enfants, salaire, taux_brut, taux_final):
    print("\nResultat pour", nom)
    print("  Taux de base (" + situation + ") :", calculer_taux_base(situation), "%")
    print("  Majoration enfants (" + str(nb_enfants) + ") :",
          calculer_majoration_enfants(nb_enfants), "%")
    print("  Majoration salariale :", calculer_majoration_salaire(salaire), "%")
    print("  Taux brut :", taux_brut, "%")
    if taux_brut > PLAFOND:
        print("  Le plafond de 50 % a ete applique.")      # EF-14
    print("  >>> Taux final de", nom, ":", taux_final, "%")


# --- Enregistrement des resultats (EF-17) ----------------------------
# ENF-05 : on n'enregistre que ce qui est utile au calcul,
# le salaire exact n'est donc pas ecrit dans le fichier.

def enregistrer_csv(resultats, nom_fichier="resultats_participation.csv"):
    fichier = open(nom_fichier, "w", encoding="utf-8")
    fichier.write("nom;situation;nombre_enfants;taux_brut;taux_final\n")
    for ligne in resultats:
        fichier.write(str(ligne[0]) + ";" + str(ligne[1]) + ";" +
                      str(ligne[2]) + ";" + str(ligne[3]) + ";" +
                      str(ligne[4]) + "\n")
    fichier.close()
    return nom_fichier


# --- Programme principal (section 4 du cahier) -----------------------

def traiter_une_serie():
    nb_salaries = demander_entier("\nNombre de salaries a traiter : ")

    resultats = []      # lignes a enregistrer
    traites = 0
    rejetes = 0

    for i in range(nb_salaries):
        fiche = saisir_salarie(i + 1)

        if fiche is None:
            print("  Fiche abandonnee : dossier rejete.")
            rejetes = rejetes + 1
            continue

        nom = fiche[0]
        situation = fiche[1]
        nb_enfants = fiche[2]
        salaire = fiche[3]

        taux_brut = calculer_taux_brut(situation, nb_enfants, salaire)
        taux_final = appliquer_plafond(taux_brut)

        afficher_resultat(nom, situation, nb_enfants, salaire, taux_brut, taux_final)
        resultats.append([nom, situation, nb_enfants, taux_brut, taux_final])
        traites = traites + 1

    # EF-15 : bilan du traitement
    print("\n===== Bilan =====")
    print("  Salaries traites :", traites)
    print("  Dossiers rejetes :", rejetes)

    # EF-17 : enregistrement facultatif
    if traites > 0:
        reponse = input("\nEnregistrer les resultats dans un fichier CSV ? (o/n) : ")
        if reponse.strip().lower() == "o":
            nom_fichier = enregistrer_csv(resultats)
            print("  Resultats enregistres dans", nom_fichier)


def main():
    print("=========================================================")
    print(" Participation de l'entreprise aux frais de repas (en %)")
    print("=========================================================")

    continuer = True
    while continuer:
        traiter_une_serie()
        # EF-16 : proposer une nouvelle serie ou quitter
        reponse = input("\nTraiter une nouvelle serie de salaries ? (o/n) : ")
        if reponse.strip().lower() != "o":
            continuer = False

    print("Fin du programme. Au revoir.")


# on lance le programme seulement si on execute ce fichier
# (et pas quand le fichier de tests l'importe)
if __name__ == "__main__":
    main()
