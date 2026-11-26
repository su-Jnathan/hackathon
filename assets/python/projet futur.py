import cv2

# Ouvrir la caméra le "0" c'est pour la camera par defaut mais bon j'ai une seul camera donc 
camera = cv2.VideoCapture(0)

# Lire deux images consécutives NB: ici ont utilise les pixel a ne pas oublié , A BOSSER 
ret, frame1 = camera.read()
ret, frame2 = camera.read()

while camera.isOpened():
    # Calculer la différence entre les deux images
    diff = cv2.absdiff(frame1, frame2)
    
    # Convertir en niveaux de gris pour permettre de voir mieux 
    gris = cv2.cvtColor(diff, cv2.COLOR_BGR2GRAY)
    
    # Appliquer un flou pour réduire le bruit NB: approfondire les recherche j'ai pas piquer la partie
    flou = cv2.GaussianBlur(gris, (5, 5), 0)
    
    # limite  pour détecter les zones en mouvement
    _, seuil = cv2.threshold(flou, 20, 255, cv2.THRESH_BINARY)
    
    # Dilater l’image pour mieux voir les formes
    dilate = cv2.dilate(seuil, None, iterations=3)
    
    # Trouver les contours des images pour mieux voir 
    contours, _ = cv2.findContours(dilate, cv2.RETR_TREE, cv2.CHAIN_APPROX_SIMPLE)

    for contour in contours:
        # Ignorer les petits mouvements NB: bon cette partie orrrrr c'est pas troop necessaire je trouve mais bon c'est un debut 
        if cv2.contourArea(contour) < 1000:
            continue
        
        # Dessiner un rectangle autour du mouvement ( voir 3eme MDRRRRR  )
        (x, y, w, h) = cv2.boundingRect(contour)
        cv2.rectangle(frame1, (x, y), (x+w, y+h), (0, 255, 0), 2)
        cv2.putText(frame1, "MOUVEMENT", (10, 20),
                    cv2.FONT_HERSHEY_SIMPLEX, 0.7, (0, 0, 255), 2)

    # Afficher la vidéo avec les mouvements détectés mais les 2 image son en detection bonnn a revoir cette partie tchaiiiiii
    cv2.imshow("Détection de mouvement", frame1)

    # Préparer l'image suivante
    frame1 = frame2
    ret, frame2 = camera.read()

    # Quitter avec la touche ÉCHAP
    if cv2.waitKey(40) == 27:
        break

# Libérer la caméra et fermer les fenêtres
camera.release()
cv2.destroyAllWindows()
