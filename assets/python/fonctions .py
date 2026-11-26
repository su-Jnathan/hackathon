#celle qui ne retourne rien
def welcome():
    print(" bienvenue sur la chaine youtube ")
    print(" sl sa va le futur hacker ")


welcome()
welcome()

def new_year ():
    global year
    print("nouvelle année en approches ")
    year= year+1
    print("debut de l'année ",year,)


year=2018
new_year()


# qui return quelque chose 
def division ():
    resultat= 5*5
    return resultat


print (" le resultat ent ",division)

