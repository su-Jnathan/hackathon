usa_bask=["lebron","samuel","jona","curri"]
#/ recuper le dernier element de la liste 
print(usa_bask[len(usa_bask)-1])

print("----------------------------------------")

#/ ajpoute une valeur dans la liste (lyli)
usa_bask.insert(2,"lyli")
print(usa_bask)

print("------------------------------------------")
#/ ajoute un element ou plusieur element 
usa_bask.extend(["jova","rogro"])
print(usa_bask)

print("-------------------------------------------")
#/ supprimer un nom par sa position 
del usa_bask [len(usa_bask)-1]
print(usa_bask)

usa_bask.pop(len(usa_bask)-1)
print(usa_bask)

print("---------------------------------------------")
#/ supprimer un nom par son nom 
usa_bask.remove("curri")
print(usa_bask)