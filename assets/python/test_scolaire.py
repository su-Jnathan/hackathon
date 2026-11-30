import pytest

@pytest.fixture
def liste_etudiant_initial ():
    """ FIXTURE"""
    print("\n [setup] preparation de la ressource partagée ")
    etudiants = [{"nom":"kouakou","moyenne":14.5},
             {"nom":"aya","moyenne":16.0},
              {"nom":"yao","moyenne":9.5},
              
              ]
    yield etudiants
    print("----[TEARDOWN] nettoyage de la ressource et des données ---")
    etudiants.clear

def test_nombre_etudiants(liste_etudiant_initial):
    assert len(liste_etudiant_initial)


print(liste_etudiant_initial)