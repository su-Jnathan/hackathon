# ============================================================
# GESTION DE DISTRIBUTION DES KITS NUMERIQUES
# Groupe 8-GS - Python 3
# Version corrigee selon les exigences fonctionnelles visibles
# ============================================================

import re
import math
from datetime import datetime


# ---------------------- VALIDATIONS -------------------------

NIVEAUX = ("L1", "L2", "L3", "M1", "M2")
TYPES_KIT = ("STANDARD", "AVANCE", "PREMIUM")


def lire_texte(message):
    return input(message).strip()


def lire_oui_non(message):
    while True:
        valeur = lire_texte(message).lower()
        if valeur in ("oui", "non"):
            return valeur
        print("Saisie invalide : repondez par oui ou non.")


def valider_age(texte):
    """Age : chiffres uniquement, sans signe, decimale ou zero initial."""
    texte = texte.strip()
    if not re.fullmatch(r"(0|[1-9][0-9]*)", texte):
        raise ValueError("L'age doit etre un entier sans signe ni zero initial.")
    age = int(texte)
    if not 16 <= age <= 35:
        raise ValueError("L'age doit etre compris entre 16 et 35 ans.")
    return age


def valider_campagne(campagne):
    campagne = campagne.strip().upper()
    if not re.fullmatch(r"(202[4-9]|2030)-S[12]", campagne):
        raise ValueError("Campagne invalide. Format attendu : AAAA-S1 ou AAAA-S2 (2024 a 2030).")
    return campagne


def valider_type_kit(type_kit):
    type_kit = type_kit.strip().upper()
    if type_kit not in TYPES_KIT:
        raise ValueError("Type invalide. Choix : STANDARD, AVANCE ou PREMIUM.")
    return type_kit


def valider_nombre(message, minimum=None, maximum=None, entier=False):
    texte = lire_texte(message).replace(",", ".")
    try:
        nombre = float(texte)
    except ValueError:
        raise ValueError("Valeur numerique invalide.")

    # Refuser NaN et les valeurs infinies.
    if not math.isfinite(nombre):
        raise ValueError("La valeur doit etre un nombre fini.")

    if entier:
        if not nombre.is_integer():
            raise ValueError("Un nombre entier est obligatoire.")
        valeur = int(nombre)
    else:
        valeur = nombre

    if minimum is not None and valeur < minimum:
        raise ValueError(f"La valeur doit etre superieure ou egale a {minimum}.")
    if maximum is not None and valeur > maximum:
        raise ValueError(f"La valeur doit etre inferieure ou egale a {maximum}.")
    return valeur


# ------------------------- ETUDIANT --------------------------

class Etudiant:
    def __init__(self, identifiant, nom, age, niveau, moyenne,
                 revenu, handicap, parents, pieces):
        self.identifiant = identifiant
        self.nom = nom
        self.age = age
        self.niveau = niveau
        self.moyenne = moyenne
        self.revenu = revenu
        self.handicap = handicap
        self.parents = parents
        self.pieces = pieces

    def afficher(self):
        print(f"Identifiant : {self.identifiant}")
        print(f"Nom         : {self.nom}")
        print(f"Age         : {self.age}")
        print(f"Niveau      : {self.niveau}")
        print(f"Moyenne     : {self.moyenne}/20")
        print(f"Revenu      : {self.revenu:,.0f} FCFA")
        print(f"Handicap    : {self.handicap}")
        print(f"Orphelin    : {self.parents}")
        print(f"Pieces      : {self.pieces}")


# -------------------------- DEMANDE --------------------------

class Demande:
    # Etats utilises par le programme. Le tableau officiel complet
    # des transitions doit etre confirme avec la section 5 du sujet.
    BROUILLON = "BROUILLON"
    SOUMISE = "SOUMISE"
    INCOMPLETE = "INCOMPLETE"
    RECEVABLE = "RECEVABLE"
    VALIDEE = "VALIDEE"
    ATTRIBUEE = "ATTRIBUEE"

    def __init__(self, numero, etudiant, campagne, type_kit):
        self.numero = numero
        self.etudiant = etudiant
        self.campagne = campagne
        self.type_kit = type_kit
        self.etat = self.BROUILLON
        self.score = None
        self.priorite = None
        self.ordre_premiere_soumission = None
        self.historique = []

    def enregistrer_evenement(self, action, detail=""):
        self.historique.append({
            "date": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
            "action": action,
            "etat": self.etat,
            "detail": detail
        })

    def calculer_score(self):
        """
        FORMULE PROVISOIRE reprise du code initial :
        handicap +30, deux parents decedes +25, revenu <=100000 +20,
        moyenne >=14 +15, niveau M1/M2 +10.
        A remplacer si la section 4 du document officiel donne une autre formule.
        """
        score = 0
        if self.etudiant.handicap == "oui":
            score += 30
        if self.etudiant.parents == "oui":
            score += 25
        if self.etudiant.revenu <= 100000:
            score += 20
        if self.etudiant.moyenne >= 14:
            score += 15
        if self.etudiant.niveau in ("M1", "M2"):
            score += 10
        return min(int(score), 100)

    def soumettre_et_verifier(self, application):
        # Une demande attribuee ou validee ne peut pas etre resoumise.
        if self.etat not in (self.BROUILLON, self.INCOMPLETE):
            print("Transition refusee : cette demande ne peut pas etre soumise dans son etat actuel.")
            return False

        # Le compteur est attribue une seule fois, a la premiere soumission.
        if self.ordre_premiere_soumission is None:
            application.compteur_soumissions += 1
            self.ordre_premiere_soumission = application.compteur_soumissions

        self.etat = self.SOUMISE
        self.enregistrer_evenement("SOUMISSION", "Demande soumise.")
        print("Demande soumise. Verification immediate...")

        if self.etudiant.pieces != "oui":
            self.etat = self.INCOMPLETE
            self.enregistrer_evenement("VERIFICATION", "Pieces justificatives incompletes.")
            print("Demande INCOMPLETE : pieces justificatives manquantes.")
            return True

        # La formule exacte de la section 4 n'etant pas presente dans
        # le fichier fourni, le calcul ci-dessous reprend provisoirement
        # la formule du programme initial.
        if self.score is None:
            self.score = self.calculer_score()
            if self.score >= 60:
                self.priorite = "HAUTE"
            elif self.score >= 30:
                self.priorite = "MOYENNE"
            else:
                self.priorite = "BASSE"

        # Le score est gele : il n'est plus recalcule lors d'une resoumission.
        self.etat = self.RECEVABLE
        self.enregistrer_evenement("VERIFICATION", "Demande recevable ; score fige.")
        print(f"Demande RECEVABLE. Score : {self.score}/100")
        print("Priorite :", self.priorite)
        return True

    def changer_etat(self, nouvel_etat, action):
        # Transitions reprises du cycle fonctionnel deja visible dans le code.
        transitions = {
            self.RECEVABLE: (self.VALIDEE,),
            self.VALIDEE: (self.ATTRIBUEE,)
        }
        autorises = transitions.get(self.etat, ())
        if nouvel_etat not in autorises:
            print(f"Transition refusee : {self.etat} -> {nouvel_etat}.")
            return False
        ancien = self.etat
        self.etat = nouvel_etat
        self.enregistrer_evenement(action, f"{ancien} -> {nouvel_etat}")
        return True

    def afficher(self):
        print("-" * 55)
        print(f"Numero : {self.numero}")
        print(f"Etudiant : {self.etudiant.nom} ({self.etudiant.identifiant})")
        print(f"Campagne : {self.campagne}")
        print(f"Type de kit : {self.type_kit}")
        print(f"Etat : {self.etat}")
        print(f"Score : {self.score if self.score is not None else 'Non calcule'}")
        print(f"Priorite : {self.priorite or 'Non calculee'}")
        print(f"Ordre premiere soumission : {self.ordre_premiere_soumission}")
        print("-" * 55)

    def afficher_historique(self):
        print(f"\nHistorique de la demande {self.numero}")
        if not self.historique:
            print("Aucun evenement.")
            return
        for evenement in self.historique:
            print(evenement["date"], "|", evenement["action"],
                  "| Etat :", evenement["etat"], "|", evenement["detail"])


# --------------------------- STOCK ---------------------------

class Stock:
    def __init__(self, campagne, type_kit, quantite=0):
        self.campagne = campagne
        self.type_kit = type_kit
        self.quantite = quantite

    def afficher(self):
        print(f"{self.campagne} | {self.type_kit} : {self.quantite} kit(s)")


# ------------------------ APPLICATION ------------------------

class Application:
    def __init__(self):
        self.etudiants = []
        self.demandes = []
        self.stocks = []
        self.numero_demande = 1
        self.compteur_soumissions = 0
        self.historique_global = []

    def journaliser(self, action, detail=""):
        self.historique_global.append({
            "date": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
            "action": action,
            "detail": detail
        })

    def rechercher_etudiant(self, identifiant):
        identifiant = identifiant.strip()
        for etudiant in self.etudiants:
            if etudiant.identifiant == identifiant:
                return etudiant
        return None

    def rechercher_demande(self, numero):
        for demande in self.demandes:
            if demande.numero == numero:
                return demande
        return None

    def rechercher_stock(self, campagne, type_kit):
        for stock in self.stocks:
            if stock.campagne == campagne and stock.type_kit == type_kit:
                return stock
        return None

    def ajouter_etudiant(self):
        print("\n--- ENREGISTRER UN ETUDIANT ---")
        identifiant = lire_texte("Identifiant : ")
        if not identifiant:
            print("Identifiant obligatoire.")
            return
        if self.rechercher_etudiant(identifiant):
            print("Cet identifiant existe deja.")
            return

        nom = lire_texte("Nom complet : ")
        if not nom or not any(c.isalpha() for c in nom):
            print("Nom invalide.")
            return

        try:
            age = valider_age(lire_texte("Age : "))
            niveau = lire_texte("Niveau (L1, L2, L3, M1, M2) : ").upper()
            if niveau not in NIVEAUX:
                raise ValueError("Niveau invalide.")
            moyenne = valider_nombre("Moyenne sur 20 : ", 0, 20)
            revenu = valider_nombre("Revenu du menage en FCFA : ", 0)
        except ValueError as erreur:
            print("Erreur :", erreur)
            return

        handicap = lire_oui_non("En situation de handicap ? (oui/non) : ")
        parents = lire_oui_non("Les deux parents sont-ils decedes ? (oui/non) : ")
        pieces = lire_oui_non("Toutes les pieces sont-elles fournies ? (oui/non) : ")

        etudiant = Etudiant(identifiant, nom, age, niveau, moyenne,
                            revenu, handicap, parents, pieces)
        self.etudiants.append(etudiant)
        self.journaliser("AJOUT_ETUDIANT", identifiant)
        print("Etudiant enregistre avec succes.")

    def rechercher_etudiant_interactif(self):
        identifiant = lire_texte("Identifiant de l'etudiant : ")
        etudiant = self.rechercher_etudiant(identifiant)
        if etudiant:
            etudiant.afficher()
        else:
            print("Etudiant introuvable.")

    def creer_demande(self):
        print("\n--- CREER UNE DEMANDE ---")
        etudiant = self.rechercher_etudiant(lire_texte("Identifiant de l'etudiant : "))
        if etudiant is None:
            print("Etudiant introuvable.")
            return

        try:
            campagne = valider_campagne(lire_texte("Campagne (AAAA-S1 ou AAAA-S2) : "))
            type_kit = valider_type_kit(lire_texte("Type de kit (STANDARD, AVANCE, PREMIUM) : "))
        except ValueError as erreur:
            print("Erreur :", erreur)
            return

        demande = Demande(self.numero_demande, etudiant, campagne, type_kit)
        self.demandes.append(demande)
        demande.enregistrer_evenement("CREATION", "Demande creee en BROUILLON.")
        self.journaliser("CREATION_DEMANDE", str(self.numero_demande))
        print("Demande creee en BROUILLON. Numero :", self.numero_demande)
        self.numero_demande += 1

    def soumettre_demande(self):
        try:
            numero = valider_nombre("Numero de la demande : ", 1, entier=True)
        except ValueError as erreur:
            print("Erreur :", erreur)
            return
        demande = self.rechercher_demande(numero)
        if demande is None:
            print("Demande introuvable.")
            return
        if demande.soumettre_et_verifier(self):
            self.journaliser("SOUMISSION_DEMANDE", str(numero))

    def ajouter_stock(self):
        print("\n--- AJOUTER DU STOCK ---")
        try:
            campagne = valider_campagne(lire_texte("Campagne : "))
            type_kit = valider_type_kit(lire_texte("Type de kit : "))
            quantite = valider_nombre("Quantite a ajouter : ", 1, entier=True)
        except ValueError as erreur:
            print("Erreur :", erreur)
            return

        stock = self.rechercher_stock(campagne, type_kit)
        if stock:
            stock.quantite += quantite
            print("Stock mis a jour.")
        else:
            self.stocks.append(Stock(campagne, type_kit, quantite))
            print("Stock ajoute.")
        self.journaliser("AJOUT_STOCK", f"{campagne} / {type_kit} / +{quantite}")

    def consulter_stock(self):
        print("\n--- STOCK DISPONIBLE ---")
        if not self.stocks:
            print("Aucun stock.")
            return
        for stock in self.stocks:
            stock.afficher()

    def valider_demande(self):
        try:
            numero = valider_nombre("Numero de la demande : ", 1, entier=True)
        except ValueError as erreur:
            print("Erreur :", erreur)
            return
        demande = self.rechercher_demande(numero)
        if demande is None:
            print("Demande introuvable.")
            return
        if demande.changer_etat(Demande.VALIDEE, "VALIDATION"):
            self.journaliser("VALIDATION_DEMANDE", str(numero))
            print("Demande validee.")

    def _controle_attribution(self, demande):
        """
        Ordre provisoire, car la liste exacte des controles EF-07 n'apparait
        pas dans le fichier fourni :
        1. demande validee ; 2. pas de kit deja attribue a cet etudiant
        pour cette campagne ; 3. stock disponible.
        """
        if demande.etat != Demande.VALIDEE:
            return "La demande doit etre VALIDEE."

        deja_attribue = any(
            autre.etudiant.identifiant == demande.etudiant.identifiant
            and autre.campagne == demande.campagne
            and autre.etat == Demande.ATTRIBUEE
            for autre in self.demandes
        )
        if deja_attribue:
            return "Cet etudiant a deja recu un kit pour cette campagne."

        stock = self.rechercher_stock(demande.campagne, demande.type_kit)
        if stock is None or stock.quantite <= 0:
            return "Stock insuffisant."

        return None

    def _attribuer(self, demande):
        erreur = self._controle_attribution(demande)
        if erreur:
            return False, erreur

        stock = self.rechercher_stock(demande.campagne, demande.type_kit)
        # Les controles sont termines avant toute modification des donnees.
        stock.quantite -= 1
        demande.changer_etat(Demande.ATTRIBUEE, "ATTRIBUTION")
        self.journaliser("ATTRIBUTION_KIT", f"Demande {demande.numero}")
        return True, "Kit attribue avec succes."

    def attribuer_kit(self):
        try:
            numero = valider_nombre("Numero de la demande : ", 1, entier=True)
        except ValueError as erreur:
            print("Erreur :", erreur)
            return
        demande = self.rechercher_demande(numero)
        if demande is None:
            print("Demande introuvable.")
            return
        succes, message = self._attribuer(demande)
        print(message)

    def attribuer_par_lot(self):
        """Attribue les demandes recevables/validees selon le classement."""
        try:
            campagne = valider_campagne(lire_texte("Campagne : "))
            type_kit = valider_type_kit(lire_texte("Type de kit : "))
        except ValueError as erreur:
            print("Erreur :", erreur)
            return

        stock = self.rechercher_stock(campagne, type_kit)
        if stock is None or stock.quantite <= 0:
            print("Aucun stock disponible pour ce couple campagne/type.")
            return

        candidates = [
            d for d in self.demandes
            if d.campagne == campagne and d.type_kit == type_kit
            and d.etat == Demande.VALIDEE
        ]
        candidates.sort(key=lambda d: (
            -(d.score if d.score is not None else -1),
            -d.etudiant.moyenne,
            d.ordre_premiere_soumission if d.ordre_premiere_soumission is not None else float("inf")
        ))

        if not candidates:
            print("Aucune demande validee a attribuer.")
            return

        attribues = 0
        for demande in candidates:
            if stock.quantite <= 0:
                break
            succes, message = self._attribuer(demande)
            if succes:
                attribues += 1
            else:
                print(f"Demande {demande.numero} : {message}")
        print(f"\nAttributions effectuees : {attribues}")
        print(f"Stock restant : {stock.quantite}")

    def classer_demandes(self):
        demandes = [d for d in self.demandes if d.etat == Demande.RECEVABLE]
        demandes.sort(key=lambda d: (
            -(d.score if d.score is not None else -1),
            -d.etudiant.moyenne,
            d.ordre_premiere_soumission if d.ordre_premiere_soumission is not None else float("inf")
        ))
        print("\n--- CLASSEMENT DES DEMANDES RECEVABLES ---")
        if not demandes:
            print("Aucune demande recevable.")
            return
        for rang, demande in enumerate(demandes, 1):
            print(f"{rang}. Demande {demande.numero} - {demande.etudiant.nom} "
                  f"- Score {demande.score} - Moyenne {demande.etudiant.moyenne} "
                  f"- Priorite {demande.priorite}")

    def consulter_demandes(self):
        print("\n--- LISTE DES DEMANDES ---")
        if not self.demandes:
            print("Aucune demande.")
            return
        for demande in self.demandes:
            demande.afficher()

    def consulter_historique(self):
        print("\n--- HISTORIQUE GLOBAL ---")
        if not self.historique_global:
            print("Aucun evenement.")
            return
        for evenement in self.historique_global:
            print(evenement["date"], "|", evenement["action"], "|", evenement["detail"])

    def consulter_historique_demande(self):
        try:
            numero = valider_nombre("Numero de la demande : ", 1, entier=True)
        except ValueError as erreur:
            print("Erreur :", erreur)
            return
        demande = self.rechercher_demande(numero)
        if demande is None:
            print("Demande introuvable.")
            return
        demande.afficher_historique()

    def menu(self):
        while True:
            print("\\n========== GESTION DES KITS NUMERIQUES ==========")
            print("1. Enregistrer un etudiant")
            print("2. Rechercher un etudiant")
            print("3. Creer une demande")
            print("4. Soumettre et verifier une demande")
            print("5. Ajouter du stock")
            print("6. Consulter le stock")
            print("7. Valider une demande")
            print("8. Attribuer un kit (individuel)")
            print("9. Attribuer les kits par lot")
            print("10. Consulter les demandes")
            print("11. Classer les demandes recevables")
            print("12. Consulter l'historique global")
            print("13. Consulter l'historique d'une demande")
            print("0. Quitter")

            choix = lire_texte("Votre choix : ")

            if choix == "1":
                self.ajouter_etudiant()
            elif choix == "2":
                self.rechercher_etudiant_interactif()
            elif choix == "3":
                self.creer_demande()
            elif choix == "4":
                self.soumettre_demande()
            elif choix == "5":
                self.ajouter_stock()
            elif choix == "6":
                self.consulter_stock()
            elif choix == "7":
                self.valider_demande()
            elif choix == "8":
                self.attribuer_kit()
            elif choix == "9":
                self.attribuer_par_lot()
            elif choix == "10":
                self.consulter_demandes()
            elif choix == "11":
                self.classer_demandes()
            elif choix == "12":
                self.consulter_historique()
            elif choix == "13":
                self.consulter_historique_demande()
            elif choix == "0":
                print("Fin du programme.")
                break
            else:
                print("Choix invalide.")


if __name__ == "__main__":
    application = Application()
    application.menu()

