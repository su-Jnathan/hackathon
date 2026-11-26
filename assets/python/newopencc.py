-- Active: 1779964581064@@127.0.0.1@3306
-- Active: 1779964581064@@127.0.0.1@3306
import mediapipe as mp
import cv2
import time
import pyautogui

# empêche la souris de bloquer dans un coin a ameliorer utiliser ( voir documentation et / projet python)
pyautogui.FAILSAFE = False

BaseOptions = mp.tasks.BaseOptions
HandLandmarker = mp.tasks.vision.HandLandmarker
HandLandmarkerOptions = mp.tasks.vision.HandLandmarkerOptions
HandLandmarkerResult = mp.tasks.vision.HandLandmarkerResult
VisionRunningMode = mp.tasks.vision.RunningMode

CONNECTIONS = mp.tasks.vision.HandLandmarksConnections.HAND_CONNECTIONS

dernier_resultat = None
dernier_clic_temps = 0
# quand mediapip trouve une main il appel la fonction directement (voir doc )
def sauvegarder_resultat(result: HandLandmarkerResult, output_image: mp.Image, timestamp_ms: int):
    global dernier_resultat
    dernier_resultat = result

# --- Détection des gestes ---

def index_leve_seul(points):
    """Seulement l'index levé = déplacer la souris"""
    return (
        points[8][1] < points[6][1] and   # Index levé
        points[12][1] > points[10][1] and  # Majeur baissé
        points[16][1] > points[14][1] and  # Anulaire baissé
        points[20][1] > points[18][1]      # Auriculaire baissé
    )
def clic_geste(points):
    """Index et pouce rapprochés = clic gauche"""
    distance = ((points[8][0] - points[4][0])**2 + (points[8][1] - points[4][1])**2) ** 0.5
    return distance < 40  # Si moins de 40 pixels entre pouce et index = clic

def clic_droit_geste(points):
    """ Majeur et pouce rapprochés = clic droit"""
    distance = ((points[12][0] - points[4][0])**2 + (points[12][1] - points[4][1])**2) ** 0.5
    return distance < 40

# --- Configuration ---

model_path = r'C:\Users\HP\Documents\python\hand_landmarker.task'

options = HandLandmarkerOptions(
    base_options=BaseOptions(model_asset_path=model_path),
    running_mode=VisionRunningMode.LIVE_STREAM,
    result_callback=sauvegarder_resultat,
    num_hands=1  # Une seule main suffit
)

cam = cv2.VideoCapture(0)
h, w = None, None

# Taille de l'écran
largeur_ecran, hauteur_ecran = pyautogui.size()

with HandLandmarker.create_from_options(options) as landmarker:
    while cam.isOpened():
        ret, frame = cam.read()
        if not ret:
            break

        # Retourner l'image comme un miroir (plus naturel)
        frame = cv2.flip(frame, 1)

        if h is None:
            h, w = frame.shape[:2]

        frame_rgb = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
        mp_image = mp.Image(image_format=mp.ImageFormat.SRGB, data=frame_rgb)
        landmarker.detect_async(mp_image, int(time.time() * 1000))
#Vérifie qu’une main existe avant de lanceer le programme 
        if dernier_resultat and dernier_resultat.hand_landmarks:
            for hand in dernier_resultat.hand_landmarks:
                #Transforme les coordonnées des doigts en pixels écran.
                points = [(int(lm.x * w), int(lm.y * h)) for lm in hand]

                # Dessiner les segments
                for connexion in CONNECTIONS:
                    a, b = connexion.start, connexion.end
                    cv2.line(frame, points[a], points[b], (0, 255, 0), 2)

                # Dessiner les points
                for x, y in points:
                    cv2.circle(frame, (x, y), 5, (255, 0, 0), -1)

                maintenant = time.time()

                # --- Déplacer la souris avec l'index ---
                if index_leve_seul(points):
                    # Convertir position index → position écran
                    souris_x = int(points[8][0] * largeur_ecran / w)
                    souris_y = int(points[8][1] * hauteur_ecran / h)
                    pyautogui.moveTo(souris_x, souris_y, duration=0.05)
                    cv2.putText(frame, "DEPLACEMENT", (10, 40),
                                cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0, 255, 0), 2)

                # --- Clic gauche ---
                elif clic_geste(points) and maintenant - dernier_clic_temps > 1:
                    pyautogui.click()
                    dernier_clic_temps = maintenant
                    print("Clic gauche")
                    cv2.putText(frame, "CLIC GAUCHE", (10, 40),
                                cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0, 255, 255), 2)

                # --- Clic droit ---
                elif clic_droit_geste(points) and maintenant - dernier_clic_temps > 1:
                    pyautogui.rightClick()
                    dernier_clic_temps = maintenant
                    print("Clic droit")
                    cv2.putText(frame, "CLIC DROIT", (10, 40),
                                cv2.FONT_HERSHEY_SIMPLEX, 0.8, (255, 0, 255), 2)

        # Instructions en bas de l'écran 
        cv2.putText(frame, "Index = Souris | Pouce+Index = Clic G | Pouce+Majeur = Clic D", 
                    (10, h - 20), cv2.FONT_HERSHEY_SIMPLEX, 0.5, (255, 255, 255), 1)
#Montre la fenêtre caméra
        cv2.imshow("Controle souris", frame)

        if cv2.waitKey(10) == 27:
            break

cam.release()
cv2.destroyAllWindows()