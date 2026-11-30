import mediapipe as mp
import cv2
import time

# Raccourcis
BaseOptions = mp.tasks.BaseOptions
GestureRecognizer = mp.tasks.vision.GestureRecognizer
GestureRecognizerOptions = mp.tasks.vision.GestureRecognizerOptions
GestureRecognizerResult = mp.tasks.vision.GestureRecognizerResult
VisionRunningMode = mp.tasks.vision.RunningMode

# Variable pour stocker le dernier résultat reçu
dernier_resultat = None

# Fonction appelée automatiquement quand un geste est détecté
def afficher_resultat(result: GestureRecognizerResult, output_image: mp.Image, timestamp_ms: int):
    global dernier_resultat
    dernier_resultat = result
    
    # Ajoute cette ligne pour voir ce qui se passe dans le terminal
    if result.gestures:
        print(f"Geste détecté : {result.gestures[0][0].category_name}")
    else:
        print("Main visible mais aucun geste reconnu")

# Chemin vers le modèle (le r devant évite les problèmes avec les \)
model_path = r'C:\Users\HP\Documents\python\gesture_recognizer.task'

# Configuration
options = GestureRecognizerOptions(
    base_options=BaseOptions(model_asset_path=model_path),
    running_mode=VisionRunningMode.LIVE_STREAM,
    result_callback=afficher_resultat
)

# Ouvrir la caméra
cam = cv2.VideoCapture(0)

with GestureRecognizer.create_from_options(options) as recognizer:
    while cam.isOpened():
        ret, frame = cam.read()
        if not ret:
            break

        # Convertir l'image OpenCV → MediaPipe
        mp_image = mp.Image(image_format=mp.ImageFormat.SRGB, data=frame)

        # Envoyer l'image au reconnaisseur (timestamp en millisecondes)
        timestamp = int(time.time() * 1000)
        recognizer.recognize_async(mp_image, timestamp)

        # Afficher le geste détecté sur l'image
        if dernier_resultat and dernier_resultat.gestures:
            geste = dernier_resultat.gestures[0][0].category_name
            cv2.putText(frame, geste, (10, 50),
                        cv2.FONT_HERSHEY_SIMPLEX, 1.5, (0, 255, 0), 3)

        cv2.imshow("Reconnaissance de gestes", frame)

        # Quitter avec ECHAP
        if cv2.waitKey(10) == 27:
            break

cam.release()
cv2.destroyAllWindows()