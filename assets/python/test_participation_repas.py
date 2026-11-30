# -*- coding: utf-8 -*-
# =====================================================================
# TD 0 - IGL2 : tests du programme
# Chaque test porte le nom de la regle verifiee (ENF-07 : tracabilite).
# Lancer avec :  python -m pytest -v test_participation_repas.py
# =====================================================================

import pytest

from participation_repas import (calculer_taux_brut, appliquer_plafond,
                                 nom_valide, situation_valide,
                                 entier_valide, salaire_valide)


def taux_final(situation, nb_enfants, salaire):
    """Calcul complet : taux brut puis plafond."""
    return appliquer_plafond(calculer_taux_brut(situation, nb_enfants, salaire))


# --- Section 7 : regles de calcul ------------------------------------

@pytest.mark.parametrize(
    "situation, nb_enfants, salaire, attendu",
    [
        ("celibataire", 0, 100000, 20),
        ("marie",       0, 100000, 25),
        ("celibataire", 1, 100000, 30),
        ("celibataire", 2, 100000, 40),
        ("celibataire", 0,  79999, 30),
        ("celibataire", 0,  80000, 20),
        ("marie",       0, 150000, 25),
        ("marie",      10,  50000, 50),
        ("marie",       2,  75000, 50),
        ("celibataire", 0,      0, 30),
    ],
    ids=[
        "EF-05 celibataire : taux de base 20",
        "EF-05 marie : taux de base 25",
        "EF-06 un enfant ajoute 10 points",
        "EF-06 deux enfants ajoutent 20 points",
        "EF-07 salaire 79999 : majoration de 10 points",
        "EF-07 salaire 80000 : aucune majoration",
        "EF-07 salaire 150000 : aucune majoration",
        "EF-08 le taux final ne depasse jamais 50",
        "Section 10 - exemple du cahier : taux final 50",
        "Cas limite : salaire 0 et 0 enfant",
    ],
)
def test_taux_final(situation, nb_enfants, salaire, attendu):
    assert taux_final(situation, nb_enfants, salaire) == attendu


def test_taux_brut_exemple_du_cahier():
    """Section 10 - exemple du cahier : taux brut 55 (avant plafond)."""
    assert calculer_taux_brut("marie", 2, 75000) == 55


# --- Section 5 : donnees valides et invalides ------------------------

@pytest.mark.parametrize(
    "saisie, attendu",
    [("   ", None), ("  Awa Diop ", "Awa Diop")],
    ids=["EF-01 un nom vide est refuse",
         "EF-01 un nom correct est accepte"],
)
def test_nom_valide(saisie, attendu):
    assert nom_valide(saisie) == attendu


@pytest.mark.parametrize(
    "saisie, attendu",
    [
        ("divorce", None),
        ("MARIE", "marie"),
        (" Marié ", "marie"),
        ("Célibataire", "celibataire"),
    ],
    ids=[
        "EF-02 'divorce' est refuse",
        "EF-12 'MARIE' est accepte",
        "EF-12 'Marie' avec accent et espaces est accepte",
        "EF-12 'Celibataire' avec accent est accepte",
    ],
)
def test_situation_valide(saisie, attendu):
    assert situation_valide(saisie) == attendu


@pytest.mark.parametrize(
    "saisie, attendu",
    [("-1", None), ("2.5", None), ("0", 0)],
    ids=["EF-03 un nombre d'enfants negatif est refuse",
         "EF-03 une valeur non entiere est refusee",
         "EF-03 zero enfant est accepte"],
)
def test_entier_valide(saisie, attendu):
    assert entier_valide(saisie) == attendu


@pytest.mark.parametrize(
    "saisie, attendu",
    [("-75000", None), ("abc", None), ("75 000", 75000)],
    ids=["EF-04 un salaire negatif est refuse",
         "EF-04 un salaire non numerique est refuse",
         "EF-04 le salaire 75 000 est accepte"],
)
def test_salaire_valide(saisie, attendu):
    assert salaire_valide(saisie) == attendu
