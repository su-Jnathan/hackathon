# -*- coding: utf-8 -*-
# =====================================================================
# Outils partages par les tests (pytest les charge automatiquement).
# =====================================================================

import pytest

import compete
import gestion_kits as gk


@pytest.fixture(autouse=True)
def donnees_vierges():
    """Chaque test part de donnees vides et ne laisse rien derriere lui.

    "autouse" veut dire que cette remise a zero est appliquee a tous les
    tests sans avoir a la demander : un test ne peut donc pas fausser le
    suivant.
    """
    gk.reinitialiser_donnees()
    yield
    gk.reinitialiser_donnees()


@pytest.fixture
def saisie(monkeypatch):
    """Simule un utilisateur au clavier.

    Utilisation dans un test :
        saisie("ETU001", "Awa Diop", "20")

    Les reponses sont consommees dans l'ordre. Si le programme en demande
    une de plus que prevu, le test echoue avec un message clair au lieu
    de tourner en boucle sans fin.
    """
    def installer(*reponses):
        file_attente = list(reponses)

        def fausse_lecture(message):
            if len(file_attente) == 0:
                raise AssertionError(
                    "Le programme demande une reponse de plus que prevu, "
                    "a la question : " + repr(message))
            return file_attente.pop(0)

        monkeypatch.setattr(compete, "lire", fausse_lecture)
        return file_attente

    return installer
