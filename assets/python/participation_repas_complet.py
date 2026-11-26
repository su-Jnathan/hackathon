# -*- coding: utf-8 -*-
"""
TD 0 - IGL2 : calcul du taux de participation de l'entreprise aux frais de repas.

Regles de gestion (section 2 de la specification) :
    - taux de base : 20 % si celibataire, 25 % si marie       (EF-05)
    - + 10 points de pourcentage par enfant                   (EF-06)
    - + 10 points si salaire < 80 000 FCFA (seuil strict)     (EF-07)
    - taux final plafonne a 50 %                              (EF-08)

Le prix du repas n'est pas demande : le programme affiche uniquement un
pourcentage, jamais un montant en FCFA.

Organisation du fichier (ENF-03 : maintenabilite) :
    1. Constantes metier
    2. Validation / normalisation des donnees (fonctions pures)
    3. Calcul du taux (fonction pure, testable sans clavier ni affichage)
    4. Saisies clavier
    5. Affichages, export CSV et programme principal

Python 3 standard, sans dependance externe (ENF-06).
"""

import csv
import sys
import unicodedata

# --------------------------------------------------------------------------
# 1. Constantes metier
# --------------------------------------------------------------------------

CELIBATAIRE = "celibataire"
MARIE = "marie"

TAUX_BASE = {CELIBATAIRE: 20.0, MARIE: 25.0}
MAJORATION_PAR_ENFANT = 10.0
MAJORATION_SALAIRE = 10.0
SEUIL_SALAIRE = 80000.0          # seuil strict : < 80 000 => majoration
PLAFOND = 50.0                   # taux final maximal

LIBELLE_SITUATION = {CELIBATAIRE: "Celibataire", MARIE: "Marie"}


# --------------------------------------------------------------------------
# 2. Validation et normalisation (EF-01 a EF-04, EF-12)
# --------------------------------------------------------------------------

def _sans_accents(texte):
    """Retourne le texte sans accents (e accent aigu -> e)."""
    decompose = unicodedata.normalize("NFD", texte)
    return "".join(c for c in decompose if not unicodedata.combining(c))


def valider_nom(valeur):
    """EF-01 : le nom est obligatoire et non vide (espaces seuls refuses)."""
    nom = str(valeur).strip()
    if not nom:
        raise ValueError("Le nom ne doit pas etre vide.")
    return nom


def normaliser_situation(valeur):
    """EF-02 / EF-12 : accepte les variantes de casse, d'espaces et d'accents.

    Seules les valeurs 'celibataire' et 'marie' sont acceptees ;
    toute autre valeur est rejetee.
    """
    texte = _sans_accents(str(valeur)).strip().lower()
    texte = " ".join(texte.split())          # espaces multiples -> un seul
    equivalences = {
        "celibataire": CELIBATAIRE,
        "celib": CELIBATAIRE,
        "c": CELIBATAIRE,
        "1": CELIBATAIRE,
        "marie": MARIE,
        "mariee": MARIE,
        "m": MARIE,
        "2": MARIE,
    }
    if texte in equivalences:
        return equivalences[texte]
    raise ValueError("Situation invalide : saisir 'celibataire' ou 'marie'.")


def valider_nb_enfants(valeur):
    """EF-03 : entier superieur ou egal a zero."""
    if isinstance(valeur, bool):
        raise ValueError("Le nombre d'enfants doit etre un entier (ex. 0, 1, 2).")
    if isinstance(valeur, int):
        nombre = valeur
    else:
        texte = str(valeur).strip().replace(" ", "")
        if not texte:
            raise ValueError("Le nombre d'enfants est obligatoire.")
        try:
            nombre = int(texte)
        except ValueError:
            raise ValueError("Le nombre d'enfants doit etre un entier (ex. 0, 1, 2).")
    if nombre < 0:
        raise ValueError("Le nombre d'enfants ne peut pas etre negatif.")
    return nombre


def valider_nb_salaries(valeur):
    """Nombre de salaries a traiter : entier superieur ou egal a zero."""
    try:
        return valider_nb_enfants(valeur)
    except ValueError:
        raise ValueError("Le nombre de salaries doit etre un entier positif ou nul.")


def valider_salaire(valeur):
    """EF-04 : nombre positif ou nul, exprime en FCFA."""
    if isinstance(valeur, bool):
        raise ValueError("Le salaire doit etre un nombre (ex. 75000).")
    if isinstance(valeur, (int, float)):
        montant = float(valeur)
    else:
        texte = str(valeur).strip().replace(" ", "").replace(" ", "")
        texte = texte.replace(",", ".")
        if not texte:
            raise ValueError("Le salaire est obligatoire.")
        try:
            montant = float(texte)
        except ValueError:
            raise ValueError("Le salaire doit etre un nombre (ex. 75000).")
    if montant < 0:
        raise ValueError("Le salaire ne peut pas etre negatif.")
    return montant


# --------------------------------------------------------------------------
# 3. Calcul du taux (ENF-02 fiabilite, ENF-03 maintenabilite, EF-13)
# --------------------------------------------------------------------------

def calculer_taux(situation, nb_enfants, salaire):
    """Calcule le taux de participation et retourne le detail du calcul.

    Fonction pure : aucune saisie clavier, aucun affichage. Elle peut donc
    etre testee independamment des entrees/sorties (ENF-03).

    Retourne un dictionnaire contenant :
        situation, nb_enfants, salaire, taux_base, majoration_enfants,
        majoration_salaire, taux_brut, taux_final, plafond_applique
    """
    situation = normaliser_situation(situation)
    nb_enfants = valider_nb_enfants(nb_enfants)
    salaire = valider_salaire(salaire)

    taux_base = TAUX_BASE[situation]                                            # EF-05
    majoration_enfants = MAJORATION_PAR_ENFANT * nb_enfants                     # EF-06
    majoration_salaire = MAJORATION_SALAIRE if salaire < SEUIL_SALAIRE else 0.0  # EF-07

    taux_brut = taux_base + majoration_enfants + majoration_salaire
    taux_final = min(PLAFOND, taux_brut)                                        # EF-08

    return {
        "situation": situation,
        "nb_enfants": nb_enfants,
        "salaire": salaire,
        "taux_base": taux_base,
        "majoration_enfants": majoration_enfants,
        "majoration_salaire": majoration_salaire,
        "taux_brut": taux_brut,
        "taux_final": taux_final,
        "plafond_applique": taux_brut > PLAFOND,                                # EF-14
    }


# --------------------------------------------------------------------------
# 4. Saisies clavier (EF-10 : une saisie invalide n'arrete jamais le programme)
# --------------------------------------------------------------------------

def _demander(invite, validateur):
    """Redemande la valeur tant que la saisie est refusee (EF-10)."""
    while True:
        try:
            saisie = input(invite)
        except (EOFError, KeyboardInterrupt):
            print("\nSaisie interrompue.")
            raise SystemExit(0)
        try:
            return validateur(saisie)
        except ValueError as erreur:
            print("  Erreur : %s Merci de recommencer." % erreur)


def saisir_salarie(numero):
    """Saisit une fiche salarie complete, puis propose de la corriger (EF-11)."""
    print("\n--- Salarie n%d ---" % numero)
    fiche = {
        "nom": _demander("Nom ou identifiant : ", valider_nom),
        "situation": _demander("Situation (celibataire / marie) : ", normaliser_situation),
        "nb_enfants": _demander("Nombre d'enfants : ", valider_nb_enfants),
        "salaire": _demander("Salaire mensuel (FCFA) : ", valider_salaire),
    }

    while True:
        print("\nRecapitulatif : %s | %s | %d enfant(s) | %s FCFA"
              % (fiche["nom"], LIBELLE_SITUATION[fiche["situation"]],
                 fiche["nb_enfants"], format_montant(fiche["salaire"])))
        reponse = input("Valider cette fiche ? (o = oui / n = corriger) : ").strip().lower()
        if reponse in ("", "o", "oui"):
            return fiche
        if reponse in ("n", "non"):
            corriger_fiche(fiche)
        else:
            print("  Reponse non comprise : repondre 'o' ou 'n'.")


def corriger_fiche(fiche):
    """EF-11 : correction d'un champ avant validation du calcul."""
    print("Que voulez-vous corriger ?")
    print("  1. Nom    2. Situation    3. Enfants    4. Salaire    5. Rien")
    choix = input("Votre choix : ").strip()
    if choix == "1":
        fiche["nom"] = _demander("Nom ou identifiant : ", valider_nom)
    elif choix == "2":
        fiche["situation"] = _demander("Situation (celibataire / marie) : ",
                                       normaliser_situation)
    elif choix == "3":
        fiche["nb_enfants"] = _demander("Nombre d'enfants : ", valider_nb_enfants)
    elif choix == "4":
        fiche["salaire"] = _demander("Salaire mensuel (FCFA) : ", valider_salaire)
    elif choix == "5":
        return
    else:
        print("  Choix non reconnu.")


# --------------------------------------------------------------------------
# 5. Affichages, export CSV et programme principal
# --------------------------------------------------------------------------

def format_pourcentage(valeur):
    """Affiche 25 % au lieu de 25.0 %, mais garde une decimale si besoin."""
    if float(valeur) == int(valeur):
        return "%d %%" % int(valeur)
    return ("%.1f %%" % valeur).replace(".", ",")


def format_montant(valeur):
    """Affiche 75000 sous la forme 75 000."""
    if float(valeur) == int(valeur):
        return "{:,}".format(int(valeur)).replace(",", " ")
    return "{:,.2f}".format(valeur).replace(",", " ")


def afficher_resultat(nom, detail):
    """EF-01, EF-13, EF-14 : nom, detail du calcul et signalement du plafond."""
    print("\nResultat pour %s" % nom)
    print("  %-26s : %6s" % ("Taux de base (%s)" % LIBELLE_SITUATION[detail["situation"]],
                             format_pourcentage(detail["taux_base"])))
    print("  %-26s : %6s" % ("Majoration enfants (%d)" % detail["nb_enfants"],
                             "+ " + format_pourcentage(detail["majoration_enfants"])))
    print("  %-26s : %6s" % ("Majoration salariale",
                             "+ " + format_pourcentage(detail["majoration_salaire"])))
    print("  %-26s : %6s" % ("Taux brut", format_pourcentage(detail["taux_brut"])))
    if detail["plafond_applique"]:
        print("  Plafond applique : le taux brut depassait 50 %, il est ramene a 50 %.")
    print("  >> Taux final de %s : %s" % (nom, format_pourcentage(detail["taux_final"])))


def exporter_csv(resultats, chemin="resultats_participation.csv"):
    """EF-17 : enregistrement des resultats dans un fichier CSV.

    ENF-05 : le salaire exact n'est pas enregistre ; seule l'information
    reellement utile au calcul (majoration salariale appliquee ou non)
    est conservee.
    """
    with open(chemin, "w", newline="", encoding="utf-8") as fichier:
        redacteur = csv.writer(fichier, delimiter=";")
        redacteur.writerow(["nom", "situation", "nombre_enfants",
                            "majoration_salariale", "taux_brut", "taux_final"])
        for nom, detail in resultats:
            redacteur.writerow([
                nom,
                LIBELLE_SITUATION[detail["situation"]],
                detail["nb_enfants"],
                "oui" if detail["majoration_salaire"] else "non",
                detail["taux_brut"],
                detail["taux_final"],
            ])
    return chemin


def traiter_une_serie():
    """Traite une serie de salaries et retourne (nb_traites, nb_rejetes)."""
    nb_salaries = _demander("\nNombre de salaries a traiter : ", valider_nb_salaries)
    resultats = []
    rejetes = 0

    for numero in range(1, nb_salaries + 1):
        fiche = saisir_salarie(numero)
        try:
            detail = calculer_taux(fiche["situation"], fiche["nb_enfants"],
                                   fiche["salaire"])
        except ValueError as erreur:
            print("  Dossier rejete : %s" % erreur)          # EF-10 / EF-15
            rejetes += 1
            continue
        afficher_resultat(fiche["nom"], detail)              # EF-09
        resultats.append((fiche["nom"], detail))

    # EF-15 : bilan de traitement
    print("\n===== Bilan du traitement =====")
    print("  Salaries traites : %d" % len(resultats))
    print("  Dossiers rejetes : %d" % rejetes)

    if resultats:
        reponse = input("\nEnregistrer les resultats dans un fichier CSV ? (o/n) : ")
        if reponse.strip().lower() in ("o", "oui"):
            chemin = exporter_csv(resultats)
            print("  Resultats enregistres dans : %s" % chemin)

    return len(resultats), rejetes


def main():
    try:
        sys.stdout.reconfigure(encoding="utf-8")
    except Exception:
        pass

    print("=" * 60)
    print(" Participation de l'entreprise aux frais de repas (en %)")
    print("=" * 60)

    while True:
        traiter_une_serie()
        # EF-16 : nouvelle serie ou sortie
        reponse = input("\nTraiter une nouvelle serie de salaries ? (o/n) : ")
        if reponse.strip().lower() not in ("o", "oui"):
            print("Fin du programme. Au revoir.")
            break


if __name__ == "__main__":
    main()
