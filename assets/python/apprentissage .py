k = []

n = int(input("vous avez combien de nombres : "))

for i in range(n):
    k.append(int(input(f"Entrer le nombre {i+1} : ")))

print("Liste :", k)

for i in range(n):
    if k[i] % 2 == 0:
        print(k[i], "est pair")

   