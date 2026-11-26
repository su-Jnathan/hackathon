#/ boucle simple 
while True:
 try:
  n = int(input("entrer un nombre :"))
  som=0
  for i in range(1,n+1):
    nmb = int(input("entrerla note:"))
    som += nmb
  print("la somme donne:",som)
  break
 except ValueError:
    print("veilleer entere un nomnbre : ")

while True:
 try:

  a= int(input("entrer un nombre:"))
  b= int(input("entrer un nombre:"))
  print("1-addition")
  print("2-multiplication")
  choix = int(input("votre choix est :"))
 
  match choix :
   case 1:
    print(a+b)
    break
   case 2:
    print(a*b)
    break
 except ValueError:
    print("entrer un nombre svp")
# ont decider d'envoir un message a plusieur num defferent 

num = ["012", "245", "542", "245", "154"]
inter = ["012"]

for number in num :
   print("le numero est :",number)

for mess in num:
    if mess in inter:
        print("le numero {} est interdit d'envoi".format(mess))
        continue
    
    print("envoyer à", mess)