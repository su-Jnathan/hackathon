from tkinter import *
import pyfiglet
from colorama import Fore, Style, init
# cree une ppremiere fenetre 
window = Tk()
init(autoreset=True)

# personnaliser la fenetre 
window.title("infinity kill")
window.geometry("500x500")
window.minsize(480,360)
""" chager l'icone et la couleur des elements"""
window.iconbitmap("iconekill.ico")
window.config(background="black")

# crée la boite 

"""cree du texte """
debut_title =Label(window, text=pyfiglet.figlet_format("infinity \n kill"), font=("Courier", 10), bg="black", fg="red")
debut_title.pack(expand=True)

titre_second =Label(window, text="bienvenue sur infinity hack manipuler causialement", font=("Courier", 10), bg="black", fg="white")
titre_second.pack(side=LEFT)

window.mainloop()