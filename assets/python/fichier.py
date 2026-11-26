# ouvrire et afficher le fichier 
with open('names.txt') as file_object:
    contents = file_object.read()
    print(contents)

#file_path = '/home/ehmatthes/other_files/text_files/filename.txt'
# with open(file_path) as file_object:
# pour indiquer l'amplacement du fichier
liste = 'names.txt'
with open(liste) as liste_nom:
    lignes = liste_nom.readlines()
pi_string = ''
for ligne in lignes:
    pi_string += ligne.rstrip()
birthday = input("enter votre nom: ")
if birthday in pi_string:
    print("votre nom est belle et bien present dans la liste!")
else:
    print("desoler vous n'etes pas sur la listes .")

# ecrire dans un fichier attentions cela efface les données existant deja 
filename = 'apprendre.txt'
with open(filename, 'w') as file_object:
     file_object.write("I love programming.\n")
     file_object.write("I want her happy.\n")
     print("le message a belle et bien été ecrire")

# ajouter a un fichier deja existant 

with open(filename, 'a') as file_object:
    file_object.write("j'utilise python.\n")
    file_object.write("i love create the game because i am the futur game design.\n")
    print(" ajouter avec succés")

# try
# except FileNotFoundError: 
# pour la gestion des erreurs si ont veut verifier l'existance d'un fichier 

def count_words(filename):
    """compter le nombres de mots dans le fichier de recuperation """

    try:
        with open(filename) as f_obj:
            contents = f_obj.read() 
    except FileNotFoundError:
        msg = "desoler le fichier " + filename + " n'existe pas ."
        print(msg)
    else:
        # Count approximate number of words in the file.
        words = contents.split()
        num_words = len(words)
        print("The file " + filename + " has about " + str(num_words) + " words.")


filename = 'names.txt'
count_words(filename)

""""""