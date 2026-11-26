# -*- coding: utf-8 -*-
# =====================================================================
# TD 1 - IGL2 : tests de l'interface console (compete.py)
#
# compete.py ne contient aucune regle de gestion : on verifie donc ici
# qu'il lit correctement les reponses, qu'il redemande tant qu'une
# valeur est fausse, qu'il abandonne sur "annuler", et qu'il transmet
# bien les donnees a la logique metier.
#
# Lancer avec :  python -m pytest -v test_compete.py
# =====================================================================

import pytest

import compete
import gestion_kits as gk


# --- Les saisies acceptent une valeur correcte -----------------------

def test_demander_texte_obligatoire_accepte_une_reponse(saisie):
    saisie("ETU001")
    assert compete.demander_texte_obligatoire("Identifiant : ") == "ETU001"


def test_demander_texte_enleve_les_espaces(saisie):
    saisie("   orphelin   ")
    assert compete.demander_texte("Situation : ") == "orphelin"


def test_demander_nom_accepte_un_nom_en_lettres(saisie):
    saisie("Awa Diop")
    assert compete.demander_nom("Nom : ") == "Awa Diop"


def test_demander_niveau_met_en_majuscules(saisie):
    """RG04 : 'l2' saisi en minuscules doit etre accepte et devenir 'L2'."""
    saisie("l2")
    assert compete.demander_niveau("Niveau : ") == "L2"


def test_demander_entier_entre_accepte_une_borne(saisie):
    saisie("16")
    assert compete.demander_entier_entre("Age : ", 16, 35) == 16


def test_demander_nombre_entre_accepte_la_virgule(saisie):
    """Une moyenne tapee 15,5 doit etre comprise comme 15.5."""
    saisie("15,5")
    assert compete.demander_nombre_entre("Moyenne : ", 0, 20) == 15.5


def test_demander_nombre_positif_accepte_zero(saisie):
    saisie("0")
    assert compete.demander_nombre_positif("Revenu : ") == 0


def test_demander_entier_positif_accepte_une_quantite(saisie):
    saisie("25")
    assert compete.demander_entier_positif("Quantite : ") == 25


@pytest.mark.parametrize(
    "reponse, attendu",
    [("o", True), ("oui", True), ("n", False), ("non", False),
     ("O", True), ("NON", False)],
    ids=["o = oui", "oui = oui", "n = non", "non = non",
         "majuscule O = oui", "majuscule NON = non"],
)
def test_demander_oui_non(saisie, reponse, attendu):
    saisie(reponse)
    assert compete.demander_oui_non("Handicap ?") is attendu


# --- Les saisies redemandent tant que la valeur est fausse -----------
# La premiere reponse est fausse, la deuxieme est correcte : la fonction
# doit renvoyer la deuxieme. Si elle acceptait la valeur fausse, le test
# echouerait.

def test_texte_obligatoire_redemande_apres_un_vide(saisie):
    reste = saisie("", "   ", "ETU007")
    assert compete.demander_texte_obligatoire("Identifiant : ") == "ETU007"
    assert reste == [], "les trois reponses doivent avoir ete lues"


def test_nom_redemande_quand_il_contient_un_chiffre(saisie):
    """RG02 : un nom avec un chiffre est refuse puis redemande."""
    reste = saisie("Awa2", "Awa Diop")
    assert compete.demander_nom("Nom : ") == "Awa Diop"
    assert reste == []


def test_niveau_redemande_quand_il_est_inconnu(saisie):
    """RG04 : L9 n'est pas dans la liste des niveaux autorises."""
    reste = saisie("L9", "M1")
    assert compete.demander_niveau("Niveau : ") == "M1"
    assert reste == []


def test_entier_redemande_quand_ce_n_est_pas_un_nombre(saisie):
    reste = saisie("vingt", "20")
    assert compete.demander_entier_entre("Age : ", 16, 35) == 20
    assert reste == []


@pytest.mark.parametrize(
    "hors_bornes", ["15", "36"],
    ids=["RG03 age 15 trop petit", "RG03 age 36 trop grand"],
)
def test_entier_redemande_hors_des_bornes(saisie, hors_bornes):
    reste = saisie(hors_bornes, "20")
    assert compete.demander_entier_entre("Age : ", 16, 35) == 20
    assert reste == []


def test_nombre_redemande_hors_des_bornes(saisie):
    """RG05 : une moyenne de 21 est refusee."""
    reste = saisie("21", "14")
    assert compete.demander_nombre_entre("Moyenne : ", 0, 20) == 14
    assert reste == []


def test_nombre_positif_redemande_quand_il_est_negatif(saisie):
    """RG06 : un revenu negatif est refuse."""
    reste = saisie("-5000", "80000")
    assert compete.demander_nombre_positif("Revenu : ") == 80000
    assert reste == []


def test_entier_positif_redemande_quand_il_est_negatif(saisie):
    reste = saisie("-1", "10")
    assert compete.demander_entier_positif("Quantite : ") == 10
    assert reste == []


def test_oui_non_redemande_quand_la_reponse_est_autre(saisie):
    reste = saisie("peut-etre", "o")
    assert compete.demander_oui_non("Handicap ?") is True
    assert reste == []


# --- "annuler" interrompt la saisie et renvoie None ------------------

@pytest.mark.parametrize(
    "fonction",
    [
        lambda: compete.demander_texte_obligatoire("? "),
        lambda: compete.demander_nom("? "),
        lambda: compete.demander_niveau("? "),
        lambda: compete.demander_entier_entre("? ", 0, 10),
        lambda: compete.demander_nombre_entre("? ", 0, 20),
        lambda: compete.demander_nombre_positif("? "),
        lambda: compete.demander_entier_positif("? "),
        lambda: compete.demander_oui_non("? "),
    ],
    ids=["texte obligatoire", "nom", "niveau", "entier entre bornes",
         "nombre entre bornes", "nombre positif", "entier positif",
         "oui / non"],
)
def test_annuler_renvoie_none(saisie, fonction):
    saisie("annuler")
    assert fonction() is None


def test_annuler_fonctionne_en_majuscules(saisie):
    saisie("ANNULER")
    assert compete.demander_texte_obligatoire("? ") is None


# --- Decoupage des pieces justificatives -----------------------------

@pytest.mark.parametrize(
    "reponse, attendu",
    [
        ("", []),
        ("certificat_scolarite", ["certificat_scolarite"]),
        ("certificat_scolarite, piece_identite",
         ["certificat_scolarite", "piece_identite"]),
        ("  certificat_scolarite ,, piece_identite ,  ",
         ["certificat_scolarite", "piece_identite"]),
    ],
    ids=["aucune piece", "une seule piece", "deux pieces",
         "espaces et virgules en trop sont ignores"],
)
def test_demander_pieces(saisie, reponse, attendu):
    saisie(reponse)
    assert compete.demander_pieces("Pieces : ") == attendu


# --- Petites fonctions d'affichage -----------------------------------

@pytest.mark.parametrize("valeur, attendu", [(True, "Oui"), (False, "Non")],
                         ids=["True devient Oui", "False devient Non"])
def test_oui_non_affiche(valeur, attendu):
    assert compete.oui_non(valeur) == attendu


@pytest.mark.parametrize(
    "valeur, attendu",
    [(15.0, "15"), (15.5, "15.5"), (0.0, "0"), (80000.0, "80000")],
    ids=["15.0 s'affiche 15", "15.5 garde sa decimale",
         "0.0 s'affiche 0", "80000.0 s'affiche 80000"],
)
def test_nombre_affiche(valeur, attendu):
    assert compete.nombre_affiche(valeur) == attendu


def test_afficher_resultat_marque_un_succes(capsys):
    compete.afficher_resultat((True, "Etudiant enregistre."))
    sortie = capsys.readouterr().out
    assert "[OK]" in sortie
    assert "Etudiant enregistre." in sortie


def test_afficher_resultat_marque_un_refus(capsys):
    compete.afficher_resultat((False, "Identifiant deja utilise."))
    sortie = capsys.readouterr().out
    assert "[REFUS]" in sortie
    assert "Identifiant deja utilise." in sortie


# --- Une action complete du menu -------------------------------------
# On verifie que l'interface transmet bien les bonnes donnees a la
# logique metier : apres l'action, l'etudiant doit exister dans gk.

def test_action_ajouter_etudiant_enregistre_les_donnees(saisie, capsys):
    reste = saisie(
        "ETU001",                                    # identifiant
        "Awa Diop",                                  # nom complet
        "20",                                        # age
        "l2",                                        # niveau (minuscules)
        "15,5",                                      # moyenne (virgule)
        "80000",                                     # revenu
        "orpheline",                                 # situation sociale
        "o",                                         # handicap
        "n",                                         # parents decedes
        "certificat_scolarite, piece_identite",      # pieces
    )
    compete.action_ajouter_etudiant()
    assert reste == [], "toutes les questions doivent avoir ete posees"
    assert "[OK]" in capsys.readouterr().out

    etudiant = gk.rechercher_etudiant("ETU001")
    assert etudiant is not None
    assert etudiant["nom_complet"] == "Awa Diop"
    assert etudiant["age"] == 20
    assert etudiant["niveau"] == "L2"
    assert etudiant["moyenne"] == 15.5
    assert etudiant["revenu_menage"] == 80000
    assert etudiant["situation_handicap"] is True
    assert etudiant["parents_decedes"] is False
    assert etudiant["pieces_fournies"] == ["certificat_scolarite",
                                           "piece_identite"]


def test_action_ajouter_etudiant_annulee_n_enregistre_rien(saisie, capsys):
    saisie("ETU002", "annuler")
    compete.action_ajouter_etudiant()
    assert compete.MESSAGE_ABANDON in capsys.readouterr().out
    assert gk.rechercher_etudiant("ETU002") is None


def test_action_rechercher_etudiant_introuvable(saisie, capsys):
    saisie("ETU999")
    compete.action_rechercher_etudiant()
    sortie = capsys.readouterr().out
    assert "[REFUS]" in sortie
    assert "ETU999" in sortie


# --- Le menu principal -----------------------------------------------

def test_menu_quitte_sur_le_choix_zero(saisie):
    """Le 0 doit sortir de la boucle : si ce n'etait pas le cas, la
    fausse saisie serait epuisee et le test echouerait."""
    reste = saisie("0")
    compete.main()
    assert reste == []


def test_menu_refuse_un_choix_inconnu_puis_quitte(saisie):
    reste = saisie("42", "0")
    compete.main()
    assert reste == []


def test_menu_enchaine_une_action_puis_quitte(saisie, capsys):
    """Choix 5 (ouvrir une campagne), puis 0 (quitter)."""
    reste = saisie("5", "campagne2026", "0")
    compete.main()
    assert reste == []
    assert "[OK]" in capsys.readouterr().out
    assert gk.campagne_est_ouverte("campagne2026") is True
