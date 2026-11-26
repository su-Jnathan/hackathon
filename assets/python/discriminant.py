import math

while True :
 try:
  a = float(input("Entrez a : "))
  b = float(input("Entrez b : "))
  c = float(input("Entrez c : "))

  if a == 0:
      print("Ce n'est pas une équation du second degré.")
      break

  else:
     delta = b**2 - 4*a*c
     print("Discriminant Δ =", delta)

     if delta > 0:
          x1 = (-b - math.sqrt(delta)) / (2*a)
          x2 = (-b + math.sqrt(delta)) / (2*a)
          print("Deux solutions :")
          print("x1 =", x1)
          print("x2 =", x2)

     elif delta == 0:
          x = -b / (2*a)
          print("Une solution double :")
          print("x =", x)

     else:
          print("Pas de solution réelle")

 except ValueError:
         print("entrer un nombre valide ")



xA = float(input("Entrez xA : "))
yA = float(input("Entrez yA : "))

xB = float(input("Entrez xB : "))
yB = float(input("Entrez yB : "))

xC = float(input("Entrez xC : "))
yC = float(input("Entrez yC : "))


AB2 = (xB - xA)**2 + (yB - yA)**2
AC2 = (xC - xA)**2 + (yC - yA)**2
BC2 = (xC - xB)**2 + (yC - yB)**2

# Vérification
if AB2 + AC2 == BC2 or AB2 + BC2 == AC2 or AC2 + BC2 == AB2:
    print("Le triangle est rectangle")
else:
    print("Le triangle n'est pas rectangle")