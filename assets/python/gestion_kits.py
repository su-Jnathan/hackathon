# -*- coding: utf-8 -*-
# =====================================================================
# TD 1 - IGL2 : gestion de la distribution de kits numeriques
# Fichier : gestion_kits.py  ->  LOGIQUE METIER (aucune saisie, aucun print)
#
# Lancement de l'application :  python compete.py
#
# Les textes sont ecrits sans accent pour eviter les problemes
# d'affichage dans la console. Les statuts reprennent le cycle de vie
# de la specification : BROUILLON, SOUMISE, INCOMPLETE, RECEVABLE,
# REFUSEE, VALIDEE, ATTRIBUEE, ANNULEE.
#
# Convention de retour :
#   - une fonction d'action renvoie un couple (succes, message)
#         succes = True  -> operation acceptee
#         succes = False -> operation refusee, les donnees ne changent pas
#   - une fonction de consultation renvoie directement la donnee demandee.
#
# Couverture des cas de test de l'annexe A :
#   T01 T02  -> ajouter_etudiant        (RG01 identifiant obligatoire/unique)
#   T03      -> ajouter_etudiant        (RG02 identite)
#   T04..T07 -> ajouter_etudiant        (RG03 age 16 a 35 inclus)
#   T08      -> ajouter_etudiant        (RG04 niveau autorise)
#   T09 T10  -> ajouter_etudiant        (RG05 moyenne 0 a 20 inclus)
#   T11      -> ajouter_etudiant        (RG06 revenu >= 0)
#   T12      -> est_faible_revenu       (RG11 seuil 100 000 FCFA)
#   T13      -> verifier_completude     (RG07 pieces -> statut INCOMPLETE)
#                ajouter_piece permet ensuite de completer le dossier
#   T14 T15  -> calculer_priorite       (RG08 social, RG09 moyenne >= 14)
#   T16 T27  -> attribuer_kit           (RG12 stock jamais negatif/inchange)
#   T17 T25  -> attribuer_kit           (RG13 un seul kit par campagne)
#   T18      -> changer_statut, journal (RG14 tracabilite)
#   T19      -> rechercher_etudiant     (consultation d'un etudiant)
#   T20      -> soumettre_demande       (RG15 campagne cloturee)
#   T21      -> modifier_etudiant       (modification du nom)
#   T22      -> annuler_demande         (RG19 attribution refusee ensuite)
#   T23      -> attribuer_kit           (RG17 stock 5 -> 4)
#   T24 T28  -> classer_demandes        (RG23 tri par score decroissant)
#   T26      -> sauvegarder_donnees / charger_donnees (RG21 conservation)
# =====================================================================

import json
import os


# --- 1. Constantes : seuils et valeurs autorisees ---------------------

NIVEAUX_AUTORISES = ["L1", "L2", "L3", "M1", "M2"]   # RG04
AGE_MINIMUM = 16                                     # RG03
AGE_MAXIMUM = 35                                     # RG03
MOYENNE_MINIMUM = 0                                  # RG05
MOYENNE_MAXIMUM = 20                                 # RG05
REVENU_MINIMUM = 0                                   # RG06
SEUIL_FAIBLE_REVENU = 100000                         # RG11
MOYENNE_PRIORITAIRE = 14                             # RG09

# RG07 : liste des pieces exigees pour qu'une demande soit complete
PIECES_OBLIGATOIRES = ["certificat_scolarite", "piece_identite"]

# RG02 : en dehors des lettres, seuls ces caracteres sont admis dans un nom
CARACTERES_AUTORISES_NOM = " -'"

# Statuts d'une demande (cycle de vie)
BROUILLON = "BROUILLON"
SOUMISE = "SOUMISE"
INCOMPLETE = "INCOMPLETE"
RECEVABLE = "RECEVABLE"
REFUSEE = "REFUSEE"
VALIDEE = "VALIDEE"
ATTRIBUEE = "ATTRIBUEE"
ANNULEE = "ANNULEE"

LISTE_STATUTS = [BROUILLON, SOUMISE, INCOMPLETE, RECEVABLE,
                 REFUSEE, VALIDEE, ATTRIBUEE, ANNULEE]

# Etats d'une campagne (RG15)
OUVERTE = "OUVERTE"
CLOTUREE = "CLOTUREE"

# RG21 : fichier utilise pour conserver les donnees d'une execution a l'autre
FICHIER_DONNEES = "donnees_kits.json"


# --- 2. Donnees conservees en memoire ---------------------------------

etudiants = []          # liste de dictionnaires (un dictionnaire par etudiant)
demandes = []           # liste de dictionnaires (une demande = un dictionnaire)
stock = {}              # type de kit -> quantite disponible
campagnes = {}          # nom de la campagne -> OUVERTE ou CLOTUREE
compteur_demande = 0    # sert a numeroter les demandes : DEM1, DEM2, ...


def reinitialiser_donnees():
    """Vide toutes les donnees (utile avant de rejouer une serie de tests)."""
    global compteur_demande
    etudiants.clear()
    demandes.clear()
    stock.clear()
    campagnes.clear()
    compteur_demande = 0


# --- 3. Petits outils communs -----------------------------------------

def nettoyer_texte(valeur):
    """Transforme une valeur en texte sans espaces inutiles.
    None devient une chaine vide : la regle de gestion peut la rejeter."""
    if valeur is None:
        return ""
    return str(valeur).strip()


def est_nombre(valeur):
    """True si la valeur est un entier ou un decimal (True/False sont refuses)."""
    if type(valeur) == int or type(valeur) == float:
        return True
    return False


def ecrire_journal(demande, texte):
    """RG14 : toute decision est conservee dans la demande concernee."""
    demande["journal"].append(texte)


def changer_statut(demande, nouveau_statut, raison):
    """RG14 : change le statut de la demande et garde la trace de la decision."""
    ancien_statut = demande["statut"]
    demande["statut"] = nouveau_statut
    ecrire_journal(demande, ancien_statut + " -> " + nouveau_statut + " : " + raison)


# --- 4. Etudiants (RG01 a RG06) ---------------------------------------

def rechercher_etudiant(identifiant):
    """T19 : retrouve un etudiant par son identifiant, None s'il n'existe pas."""
    identifiant = nettoyer_texte(identifiant)
    for etudiant in etudiants:
        if etudiant["identifiant"] == identifiant:
            return etudiant
    return None


def nom_est_valide(nom_complet):
    """RG02 : le nom est obligatoire, contient au moins une lettre et
    uniquement des lettres, des espaces, des tirets ou des apostrophes."""
    nom_complet = nettoyer_texte(nom_complet)
    if nom_complet == "":
        return False
    nombre_de_lettres = 0
    for caractere in nom_complet:
        if caractere.isalpha() == True:
            nombre_de_lettres = nombre_de_lettres + 1
        elif caractere not in CARACTERES_AUTORISES_NOM:
            return False
    return nombre_de_lettres > 0


def niveau_est_valide(niveau):
    """RG04 : le niveau s'ecrit avec une lettre suivie d'un chiffre
    et doit appartenir a la liste L1, L2, L3, M1, M2."""
    niveau = nettoyer_texte(niveau).upper()
    if len(niveau) != 2:
        return False
    if niveau[0].isalpha() == False or niveau[1].isdigit() == False:
        return False
    return niveau in NIVEAUX_AUTORISES


def age_est_valide(age):
    """RG03 : entier compris entre 16 et 35 ans inclus."""
    if type(age) != int:
        return False
    return age >= AGE_MINIMUM and age <= AGE_MAXIMUM


def moyenne_est_valide(moyenne):
    """RG05 : nombre compris entre 0 et 20 inclus."""
    if est_nombre(moyenne) == False:
        return False
    return moyenne >= MOYENNE_MINIMUM and moyenne <= MOYENNE_MAXIMUM


def revenu_est_valide(revenu_menage):
    """RG06 : nombre superieur ou egal a zero."""
    if est_nombre(revenu_menage) == False:
        return False
    return revenu_menage >= REVENU_MINIMUM


def verifier_etudiant(identifiant, nom_complet, age, niveau, moyenne, revenu_menage):
    """Controle les champs d'un etudiant et renvoie la liste des erreurs."""
    erreurs = []

    # RG01 : identifiant obligatoire et unique
    if nettoyer_texte(identifiant) == "":
        erreurs.append("RG01 : l'identifiant est obligatoire.")
    elif rechercher_etudiant(identifiant) is not None:
        erreurs.append("RG01 : l'identifiant " + nettoyer_texte(identifiant) + " existe deja.")

    # RG02 : nom obligatoire, uniquement des lettres
    if nettoyer_texte(nom_complet) == "":
        erreurs.append("RG02 : le nom complet est obligatoire et ne peut pas etre vide.")
    elif nom_est_valide(nom_complet) == False:
        erreurs.append("RG02 : le nom complet ne doit contenir que des lettres "
                       "(espaces, tirets et apostrophes autorises).")

    # RG03 : age entier compris entre 16 et 35 inclus
    if type(age) != int:
        erreurs.append("RG03 : l'age doit etre un nombre entier.")
    elif age_est_valide(age) == False:
        erreurs.append("RG03 : l'age doit etre compris entre " + str(AGE_MINIMUM) +
                       " et " + str(AGE_MAXIMUM) + " ans inclus.")

    # RG04 : une lettre suivie d'un chiffre, parmi L1, L2, L3, M1, M2
    if niveau_est_valide(niveau) == False:
        erreurs.append("RG04 : le niveau doit etre une lettre suivie d'un chiffre : "
                       "L1, L2, L3, M1 ou M2.")

    # RG05 : moyenne comprise entre 0 et 20 inclus
    if est_nombre(moyenne) == False:
        erreurs.append("RG05 : la moyenne doit etre un nombre.")
    elif moyenne_est_valide(moyenne) == False:
        erreurs.append("RG05 : la moyenne doit etre comprise entre " + str(MOYENNE_MINIMUM) +
                       " et " + str(MOYENNE_MAXIMUM) + " inclus.")

    # RG06 : revenu numerique et superieur ou egal a zero
    if est_nombre(revenu_menage) == False:
        erreurs.append("RG06 : le revenu doit etre un nombre.")
    elif revenu_est_valide(revenu_menage) == False:
        erreurs.append("RG06 : le revenu doit etre superieur ou egal a zero.")

    return erreurs


def ajouter_etudiant(identifiant, nom_complet, age, niveau, moyenne, revenu_menage,
                     situation_sociale="", situation_handicap=False,
                     parents_decedes=False, pieces_fournies=None):
    """T01 a T11 : valide puis enregistre un etudiant.
    Si une seule regle echoue, aucun enregistrement partiel n'est cree."""
    erreurs = verifier_etudiant(identifiant, nom_complet, age, niveau,
                                moyenne, revenu_menage)
    if len(erreurs) > 0:
        return False, " / ".join(erreurs)

    if pieces_fournies is None:
        pieces_fournies = []

    etudiant = {
        "identifiant": nettoyer_texte(identifiant),
        "nom_complet": nettoyer_texte(nom_complet),
        "age": age,
        "niveau": nettoyer_texte(niveau).upper(),
        "moyenne": moyenne,
        "revenu_menage": revenu_menage,
        "situation_sociale": nettoyer_texte(situation_sociale),
        "situation_handicap": situation_handicap == True,
        "parents_decedes": parents_decedes == True,
        "pieces_fournies": list(pieces_fournies)
    }
    etudiants.append(etudiant)
    return True, "Etudiant " + etudiant["identifiant"] + " enregistre."


def etudiant_a_recu_un_kit(identifiant_etudiant):
    """True si au moins une demande de cet etudiant est au statut ATTRIBUEE."""
    for demande in demandes:
        if demande["identifiant_etudiant"] == identifiant_etudiant:
            if demande["statut"] == ATTRIBUEE:
                return True
    return False


def modifier_etudiant(identifiant, nouveau_nom):
    """T21 : modifie le nom d'un etudiant qui n'a pas encore recu de kit."""
    etudiant = rechercher_etudiant(identifiant)
    if etudiant is None:
        return False, "Etudiant introuvable : " + nettoyer_texte(identifiant)
    if etudiant_a_recu_un_kit(etudiant["identifiant"]) == True:
        return False, "Modification refusee : un kit a deja ete attribue a cet etudiant."
    if nom_est_valide(nouveau_nom) == False:
        return False, ("RG02 : le nom complet est obligatoire et ne doit contenir "
                       "que des lettres (espaces, tirets et apostrophes autorises).")
    etudiant["nom_complet"] = nettoyer_texte(nouveau_nom)
    return True, "Modification enregistree : " + etudiant["identifiant"] + " = " + etudiant["nom_complet"]


def ajouter_piece(identifiant, piece):
    """RG07 : enregistre une piece justificative remise apres coup, pour
    qu'une demande au statut INCOMPLETE puisse redevenir complete."""
    etudiant = rechercher_etudiant(identifiant)
    if etudiant is None:
        return False, "Etudiant introuvable : " + nettoyer_texte(identifiant)
    piece = nettoyer_texte(piece)
    if piece == "":
        return False, "Le nom de la piece est obligatoire."
    if piece in etudiant["pieces_fournies"]:
        return False, "La piece " + piece + " est deja enregistree."
    etudiant["pieces_fournies"].append(piece)
    return True, "Piece " + piece + " enregistree pour " + etudiant["identifiant"] + "."


# --- 5. Campagnes (RG15) ----------------------------------------------

def ouvrir_campagne(nom_campagne):
    """Declare une campagne et la rend ouverte aux soumissions."""
    nom_campagne = nettoyer_texte(nom_campagne)
    if nom_campagne == "":
        return False, "Le nom de la campagne est obligatoire."
    campagnes[nom_campagne] = OUVERTE
    return True, "Campagne " + nom_campagne + " " + OUVERTE + "."


def cloturer_campagne(nom_campagne):
    """T20 : une campagne cloturee n'accepte plus de soumission."""
    nom_campagne = nettoyer_texte(nom_campagne)
    if nom_campagne not in campagnes:
        return False, "Campagne inconnue : " + nom_campagne
    campagnes[nom_campagne] = CLOTUREE
    return True, "Campagne " + nom_campagne + " " + CLOTUREE + "."


def campagne_est_ouverte(nom_campagne):
    """True si la campagne existe et si elle est ouverte."""
    nom_campagne = nettoyer_texte(nom_campagne)
    if nom_campagne in campagnes and campagnes[nom_campagne] == OUVERTE:
        return True
    return False


# --- 6. Stock des kits (RG12 et RG17) ---------------------------------

def definir_stock(type_kit, quantite):
    """Fixe la quantite disponible pour un type de kit."""
    type_kit = nettoyer_texte(type_kit)
    if type_kit == "":
        return False, "Le type de kit est obligatoire."
    if type(quantite) != int or quantite < 0:
        return False, "RG12 : la quantite doit etre un entier positif ou nul."
    stock[type_kit] = quantite
    return True, "Stock du kit " + type_kit + " : " + str(quantite) + " unite(s)."


def consulter_stock(type_kit):
    """Renvoie la quantite disponible pour un type de kit (0 si inconnu)."""
    type_kit = nettoyer_texte(type_kit)
    if type_kit in stock:
        return stock[type_kit]
    return 0


# --- 7. Priorite (RG08, RG09, RG11) -----------------------------------
# Formule retenue, score sur 10 points :
#     + 3 points : etudiant en situation de handicap        (RG08)
#     + 3 points : les deux parents sont decedes            (RG08)
#     + 2 points : revenu du menage <= 100 000 FCFA         (RG08 + RG11)
#     + 2 points : moyenne superieure ou egale a 14 / 20    (RG09)
#
# Exemples de calcul :
#   1) handicap oui, parents vivants, revenu 50 000, moyenne 10
#      -> 3 + 0 + 2 + 0 = 5 points
#   2) handicap non, parents vivants, revenu 100 000, moyenne 14
#      -> 0 + 0 + 2 + 2 = 4 points
#   3) handicap oui, parents decedes, revenu 20 000, moyenne 16
#      -> 3 + 3 + 2 + 2 = 10 points

def est_faible_revenu(revenu_menage):
    """T12 / RG11 : un revenu inferieur ou egal a 100 000 FCFA est faible."""
    if est_nombre(revenu_menage) == False:
        return False
    return revenu_menage <= SEUIL_FAIBLE_REVENU


def calculer_priorite(identifiant_etudiant):
    """T14 et T15 : calcule le score de priorite d'un etudiant."""
    etudiant = rechercher_etudiant(identifiant_etudiant)
    if etudiant is None:
        return 0

    score = 0
    if etudiant["situation_handicap"] == True:          # RG08
        score = score + 3
    if etudiant["parents_decedes"] == True:             # RG08
        score = score + 3
    if est_faible_revenu(etudiant["revenu_menage"]):    # RG08 + RG11
        score = score + 2
    if etudiant["moyenne"] >= MOYENNE_PRIORITAIRE:      # RG09
        score = score + 2
    return score


# --- 8. Demandes : creation et cycle de vie ---------------------------

def rechercher_demande(identifiant_demande):
    """Retrouve une demande par son identifiant, None si elle n'existe pas."""
    identifiant_demande = nettoyer_texte(identifiant_demande).upper()
    for demande in demandes:
        if demande["identifiant"] == identifiant_demande:
            return demande
    return None


def creer_demande(identifiant_etudiant, campagne, type_kit):
    """Cree une demande de kit au statut BROUILLON pour une campagne donnee."""
    global compteur_demande

    etudiant = rechercher_etudiant(identifiant_etudiant)
    if etudiant is None:
        return False, "Etudiant introuvable : " + nettoyer_texte(identifiant_etudiant)

    campagne = nettoyer_texte(campagne)
    if campagne not in campagnes:
        return False, "Campagne inconnue : " + campagne + " (ouvrez d'abord la campagne)."

    type_kit = nettoyer_texte(type_kit)
    if type_kit == "":
        return False, "Le type de kit est obligatoire."

    compteur_demande = compteur_demande + 1
    demande = {
        "identifiant": "DEM" + str(compteur_demande),
        "identifiant_etudiant": etudiant["identifiant"],
        "campagne": campagne,
        "type_kit": type_kit,
        "statut": BROUILLON,
        "score": 0,
        "journal": []
    }
    ecrire_journal(demande, "Creation de la demande au statut " + BROUILLON + ".")
    demandes.append(demande)
    return True, "Demande " + demande["identifiant"] + " creee au statut " + BROUILLON + "."


def soumettre_demande(identifiant_demande):
    """BROUILLON -> SOUMISE. T20 : refus si la campagne est cloturee."""
    demande = rechercher_demande(identifiant_demande)
    if demande is None:
        return False, "Demande introuvable : " + nettoyer_texte(identifiant_demande)
    if demande["statut"] != BROUILLON:
        return False, ("Transition interdite : seule une demande " + BROUILLON +
                       " peut etre soumise (statut actuel : " + demande["statut"] + ").")
    if campagne_est_ouverte(demande["campagne"]) == False:
        return False, ("Soumission refusee : la campagne " + demande["campagne"] +
                       " est " + CLOTUREE + ". Statut inchange.")
    changer_statut(demande, SOUMISE, "Soumission de la demande.")
    return True, "Demande " + demande["identifiant"] + " " + SOUMISE + "."


def verifier_completude(identifiant_demande):
    """T13 / RG07 : la demande est complete si toutes les pieces obligatoires
    sont fournies. Sinon la demande passe au statut INCOMPLETE."""
    demande = rechercher_demande(identifiant_demande)
    if demande is None:
        return False, "Demande introuvable : " + nettoyer_texte(identifiant_demande)
    if demande["statut"] not in [BROUILLON, SOUMISE, INCOMPLETE]:
        return False, ("Transition interdite : la demande est deja au statut " +
                       demande["statut"] + ".")

    etudiant = rechercher_etudiant(demande["identifiant_etudiant"])
    if etudiant is None:
        return False, "Etudiant introuvable pour la demande " + demande["identifiant"] + "."

    manquantes = []
    for piece in PIECES_OBLIGATOIRES:
        if piece not in etudiant["pieces_fournies"]:
            manquantes.append(piece)

    if len(manquantes) > 0:
        changer_statut(demande, INCOMPLETE, "Pieces manquantes : " + ", ".join(manquantes))
        return False, ("Demande " + demande["identifiant"] + " au statut " + INCOMPLETE +
                       ". Pieces manquantes : " + ", ".join(manquantes))

    if demande["statut"] == INCOMPLETE:
        changer_statut(demande, SOUMISE, "Pieces manquantes fournies.")
    else:
        ecrire_journal(demande, "Controle de completude : toutes les pieces sont fournies.")
    return True, "Demande " + demande["identifiant"] + " complete : toutes les pieces sont fournies."


def verifier_eligibilite(identifiant_demande):
    """Applique les regles d'eligibilite : campagne ouverte (RG15) puis
    dossier complet (RG07). Resultat : RECEVABLE, INCOMPLETE ou REFUSEE."""
    demande = rechercher_demande(identifiant_demande)
    if demande is None:
        return False, "Demande introuvable : " + nettoyer_texte(identifiant_demande)
    if demande["statut"] not in [SOUMISE, INCOMPLETE]:
        return False, ("Transition interdite : la demande doit etre " + SOUMISE +
                       " (statut actuel : " + demande["statut"] + ").")

    if campagne_est_ouverte(demande["campagne"]) == False:
        changer_statut(demande, REFUSEE, "Campagne " + demande["campagne"] + " " + CLOTUREE + ".")
        return False, ("Demande " + demande["identifiant"] + " " + REFUSEE +
                       " : campagne " + demande["campagne"] + " cloturee.")

    resultat = verifier_completude(demande["identifiant"])
    if resultat[0] == False:
        return False, resultat[1]

    demande["score"] = calculer_priorite(demande["identifiant_etudiant"])
    changer_statut(demande, RECEVABLE,
                   "Dossier complet et eligible, score de priorite = " + str(demande["score"]))
    return True, ("Demande " + demande["identifiant"] + " " + RECEVABLE +
                  " (score = " + str(demande["score"]) + ").")


def valider_demande(identifiant_demande):
    """RECEVABLE -> VALIDEE : la demande recevable est retenue apres examen."""
    demande = rechercher_demande(identifiant_demande)
    if demande is None:
        return False, "Demande introuvable : " + nettoyer_texte(identifiant_demande)
    if demande["statut"] != RECEVABLE:
        return False, ("Transition interdite : seule une demande " + RECEVABLE +
                       " peut etre validee (statut actuel : " + demande["statut"] + ").")
    changer_statut(demande, VALIDEE, "Demande retenue apres examen.")
    return True, "Demande " + demande["identifiant"] + " " + VALIDEE + "."


def annuler_demande(identifiant_demande):
    """T22 : une demande annulee ne peut plus recevoir de kit."""
    demande = rechercher_demande(identifiant_demande)
    if demande is None:
        return False, "Demande introuvable : " + nettoyer_texte(identifiant_demande)
    if demande["statut"] == ATTRIBUEE:
        return False, "Annulation refusee : un kit a deja ete attribue pour cette demande."
    if demande["statut"] == ANNULEE:
        return False, "La demande " + demande["identifiant"] + " est deja " + ANNULEE + "."
    changer_statut(demande, ANNULEE, "Annulation de la demande.")
    return True, "Demande " + demande["identifiant"] + " " + ANNULEE + "."


def kit_deja_attribue(identifiant_etudiant, campagne):
    """RG13 (T17 et T25) : l'unicite est controlee campagne par campagne."""
    for demande in demandes:
        if demande["identifiant_etudiant"] == identifiant_etudiant:
            if demande["campagne"] == campagne:
                if demande["statut"] == ATTRIBUEE:
                    return True
    return False


def attribuer_kit(identifiant_demande):
    """Attribue un kit a une demande VALIDEE en respectant le stock (RG12)
    et l'unicite par campagne (RG13). En cas de refus, ni le stock ni les
    statuts ne sont modifies (T16, T17, T22, T27)."""
    demande = rechercher_demande(identifiant_demande)
    if demande is None:
        return False, "Demande introuvable : " + nettoyer_texte(identifiant_demande)

    if demande["statut"] == ANNULEE:
        return False, ("Attribution refusee : la demande " + demande["identifiant"] +
                       " est " + ANNULEE + ".")
    if demande["statut"] == ATTRIBUEE:
        return False, ("Attribution refusee : un kit a deja ete attribue pour la demande " +
                       demande["identifiant"] + ".")
    if demande["statut"] != VALIDEE:
        return False, ("Attribution refusee : la demande doit etre " + VALIDEE +
                       " (statut actuel : " + demande["statut"] + ").")

    if kit_deja_attribue(demande["identifiant_etudiant"], demande["campagne"]) == True:
        return False, ("RG13 : l'etudiant " + demande["identifiant_etudiant"] +
                       " a deja recu un kit pour la campagne " + demande["campagne"] + ".")

    quantite = consulter_stock(demande["type_kit"])
    if quantite <= 0:
        return False, ("RG12 : stock epuise pour le kit " + demande["type_kit"] +
                       ". Attribution refusee, stock inchange (" + str(quantite) + ").")

    stock[demande["type_kit"]] = quantite - 1
    changer_statut(demande, ATTRIBUEE,
                   "Kit " + demande["type_kit"] + " attribue, stock restant : " +
                   str(stock[demande["type_kit"]]))
    return True, ("Kit " + demande["type_kit"] + " attribue a " +
                  demande["identifiant_etudiant"] + " (demande " + demande["identifiant"] +
                  "). Stock restant : " + str(stock[demande["type_kit"]]) + ".")


def lister_demandes(statut=None):
    """Renvoie les demandes, filtrees par statut si un statut est donne."""
    resultat = []
    for demande in demandes:
        if statut is None or demande["statut"] == statut:
            resultat.append(demande)
    return resultat


def classer_demandes(campagne=None):
    """T24 et T28 : renvoie les demandes RECEVABLE ou VALIDEE triees par
    score de priorite decroissant (le score le plus eleve en premier)."""
    liste = []
    for demande in demandes:
        if demande["statut"] == RECEVABLE or demande["statut"] == VALIDEE:
            if campagne is None or demande["campagne"] == nettoyer_texte(campagne):
                liste.append(demande)

    # tri par selection : on place devant la demande au meilleur score
    for i in range(len(liste)):
        position_du_maximum = i
        for j in range(i + 1, len(liste)):
            if liste[j]["score"] > liste[position_du_maximum]["score"]:
                position_du_maximum = j
        demande_gardee = liste[i]
        liste[i] = liste[position_du_maximum]
        liste[position_du_maximum] = demande_gardee

    return liste


# --- 9. Conservation des donnees (RG21 / T26) -------------------------

def sauvegarder_donnees(nom_fichier=FICHIER_DONNEES):
    """Enregistre toutes les donnees dans un fichier JSON."""
    donnees = {
        "etudiants": etudiants,
        "demandes": demandes,
        "stock": stock,
        "campagnes": campagnes,
        "compteur_demande": compteur_demande
    }
    try:
        fichier = open(nom_fichier, "w", encoding="utf-8")
        json.dump(donnees, fichier, indent=2)
        fichier.close()
    except OSError:
        return False, "Impossible d'ecrire le fichier " + nom_fichier + "."
    return True, "Donnees enregistrees dans " + nom_fichier + "."


def charger_donnees(nom_fichier=FICHIER_DONNEES):
    """T26 : recharge les donnees enregistrees lors d'une execution precedente."""
    global compteur_demande

    if os.path.exists(nom_fichier) == False:
        return False, "Aucun fichier de donnees a charger : " + nom_fichier
    try:
        fichier = open(nom_fichier, "r", encoding="utf-8")
        donnees = json.load(fichier)
        fichier.close()
    except (OSError, ValueError):
        return False, "Fichier de donnees illisible : " + nom_fichier

    reinitialiser_donnees()
    for etudiant in donnees.get("etudiants", []):
        etudiants.append(etudiant)
    for demande in donnees.get("demandes", []):
        demandes.append(demande)
    for type_kit in donnees.get("stock", {}):
        stock[type_kit] = donnees["stock"][type_kit]
    for nom_campagne in donnees.get("campagnes", {}):
        campagnes[nom_campagne] = donnees["campagnes"][nom_campagne]
    compteur_demande = donnees.get("compteur_demande", 0)

    return True, ("Donnees chargees depuis " + nom_fichier + " : " +
                  str(len(etudiants)) + " etudiant(s), " +
                  str(len(demandes)) + " demande(s).")
