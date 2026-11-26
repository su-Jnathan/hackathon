t=[]
n= int(input("entrer le nombre pour la taille :"))
for i in range(n):
    t.append(int(input("entrer le tableau: ")))
print(t[::-1])
