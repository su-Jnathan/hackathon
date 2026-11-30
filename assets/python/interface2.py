from tkinter import *
import pyfiglet
from colorama import Fore, Style, init

# cree une premiere fenetre
window = Tk()
init(autoreset=True)

# personnaliser la fenetre
window.title("calculator")
window.geometry("500x600")
window.minsize(480, 360)
""" charger l'icone et la couleur des elements"""
try:
    window.iconbitmap("iconekill.ico")
except Exception:
    pass 
window.config(background="black")


"""cree du texte """
debut_title = Label(window, text=pyfiglet.figlet_format("calculatricd \n"), font=("Courier", 10), bg="black", fg="red")
debut_title.pack()

titre_second = Label(window, text=" ma premiere calculatrice", font=("Courier", 10), bg="black", fg="white")
titre_second.pack()


champs_nombres = []  # la liste des cases ou on tape les nombres


def creer_les_cases():
    """Etape 1 : on lit combien de nombres l'utilisateur veut, puis on cree les cases."""
    # on nettoie l'ancien formulaire et l'ancien resultat
    for widget in zone_nombres.winfo_children():
        widget.destroy()
    champs_nombres.clear()
    resultat.config(text="")
    bouton_calculer.pack_forget()

    try:
        combien = int(entree_combien.get())
    except ValueError:
        resultat.config(text="Entre un nombre entier valide !", fg="orange")
        return

    if combien <= 0:
        resultat.config(text="Il faut au moins 1 nombre.", fg="orange")
        return
    if combien > 20:
        resultat.config(text="20 nombres maximum.", fg="orange")
        return

    # une ligne (etiquette + case) par nombre demande
    for i in range(combien):
        ligne = Frame(zone_nombres, bg="black")
        ligne.pack(pady=2)

        Label(ligne, text="Nombre " + str(i + 1) + " :", font=("Courier", 10),
              bg="black", fg="white", width=12, anchor="e").pack(side=LEFT)

        case = Entry(ligne, font=("Courier", 10), bg="grey20", fg="white",
                     insertbackground="white", width=12, justify="center")
        case.pack(side=LEFT, padx=5)
        case.bind("<Return>", lambda event: calculer())
        champs_nombres.append(case)

    bouton_calculer.pack(pady=10)
    champs_nombres[0].focus_set()


def produit(liste):
    total = 1
    for n in liste:
        total = total * n
    return total


def calculer():
    """Etape 2 : on lit tous les nombres tapes et on affiche le resultat."""
    if not champs_nombres:
        resultat.config(text="Clique d'abord sur Valider.", fg="orange")
        return

    nombres = []
    for case in champs_nombres:
        texte = case.get().strip().replace(",", ".")
        try:
            nombres.append(float(texte))
        except ValueError:
            resultat.config(text="'" + texte + "' n'est pas un nombre valide.", fg="orange")
            return

    somme = sum(nombres)
    moyenne = somme / len(nombres)

    resultat.config(
        text="Nombres   : " + ", ".join(str(n) for n in nombres) + "\n"
             "Somme     : " + str(somme) + "\n"
             "Moyenne   : " + str(round(moyenne, 2)) + "\n"
             "Produit   : " + str(produit(nombres)) + "\n"
             "Minimum   : " + str(min(nombres)) + "\n"
             "Maximum   : " + str(max(nombres)),
        fg="red")
    # on affiche aussi le resultat dans la console, en couleur
    print(Fore.RED + Style.BRIGHT + "somme = " + str(somme) + " | moyenne = " + str(round(moyenne, 2)))


# --- la case "combien de nombres ?" ---
ligne_combien = Frame(window, bg="black")
ligne_combien.pack(pady=10)

Label(ligne_combien, text="Combien de nombres ?", font=("Courier", 10),
      bg="black", fg="white").pack(side=LEFT)

entree_combien = Entry(ligne_combien, font=("Courier", 10), bg="grey20", fg="white",
                       insertbackground="white", width=6, justify="center")
entree_combien.pack(side=LEFT, padx=5)
entree_combien.insert(0, "3")
entree_combien.bind("<Return>", lambda event: creer_les_cases())

Button(ligne_combien, text="Valider", font=("Courier", 10),
       bg="red", fg="white", command=creer_les_cases).pack(side=LEFT, padx=5)

# --- la zone ou les cases des nombres apparaissent ---
zone_nombres = Frame(window, bg="black")
zone_nombres.pack()

bouton_calculer = Button(window, text="Calculer", font=("Courier", 12, "bold"),
                         bg="red", fg="white", command=calculer)

# --- l'affichage du resultat ---
resultat = Label(window, text="", font=("Courier", 10), bg="black", fg="red", justify="left")
resultat.pack(pady=10)

window.mainloop()
