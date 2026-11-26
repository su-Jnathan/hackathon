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
   case 2:
    print(a*b)
    
 except ValueError:
    print("CE N'est pas un nombre veiller entrer un nombre svp")
 break


while True :

 try:
    chaine = input("entrer un nombre svp! :")
    nombre = float(chaine)
    inverse = 1.0/nombre 
    print("la valeur entrer est:",chaine)
    break
 except ValueError:
    print(chaine,"n n'est pas nombre !")

    
n=int(input("entre un nombre"))
som=0
for i in range(1,n+1):
  note = int(input("entrer les notes :"))
  som +=note

print("la somme donne :",som)



z=int(input("entre un nombre"))
i=0
summ =0
while(i<z):
  ss = int(input("enter vos note:"))
  summ += ss
  i+=1

print("la somme donne:",summ)


h=int(input("entre un nombre"))
i=0
fact =0
while(i<h+1):
  fact *= i
  i+=1

print("le factoriel donne :",fact)