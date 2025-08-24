<?php
/**
 * Fonctions utilitaires pour CovoitParty
 */

/**
 * Charge les données d'un fichier JSON
 * 
 * @param string $file Chemin vers le fichier JSON
 * @return array Données chargées ou tableau vide en cas d'erreur
 */
function loadJsonData($file) {
    if (file_exists($file)) {
        $data = file_get_contents($file);
        return json_decode($data, true) ?: [];
    }
    return [];
}

/**
 * Enregistre des données dans un fichier JSON
 * 
 * @param string $file Chemin vers le fichier JSON
 * @param array $data Données à enregistrer
 * @return bool Succès ou échec de l'opération
 */
function saveJsonData($file, $data) {
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

/**
 * Génère un identifiant unique
 * 
 * @return string Identifiant unique
 */
function generateUniqueId() {
    return uniqid() . bin2hex(random_bytes(4));
}

/**
 * Nettoie et valide les entrées utilisateur
 * 
 * @param string $input Entrée à nettoyer
 * @return string Entrée nettoyée
 */
function cleanInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input);
    return $input;
}

/**
 * Calcule la distance entre deux points géographiques (en km)
 * 
 * @param float $lat1 Latitude du point 1
 * @param float $lon1 Longitude du point 1
 * @param float $lat2 Latitude du point 2
 * @param float $lon2 Longitude du point 2
 * @return float Distance en kilomètres
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Rayon de la Terre en km
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

/**
 * Vérifie si un lieu est à proximité d'un trajet
 * 
 * @param array $location Point à vérifier (lat, lon)
 * @param array $ride Trajet avec points de départ et d'arrivée
 * @param float $maxDistance Distance maximale en km
 * @return bool Le lieu est-il à proximité
 */
function isLocationNearRide($location, $ride, $maxDistance = 5.0) {
    // Calcul simplifié : vérifie si le point est proche du point de départ ou d'arrivée
    $distanceFromStart = calculateDistance(
        $location['lat'], $location['lon'],
        $ride['departure']['lat'], $ride['departure']['lon']
    );
    
    $distanceFromEnd = calculateDistance(
        $location['lat'], $location['lon'],
        $ride['arrival']['lat'], $ride['arrival']['lon']
    );
    
    return ($distanceFromStart <= $maxDistance || $distanceFromEnd <= $maxDistance);
}

/**
 * Crée un rappel pour un événement
 * 
 * @param int $eventId ID de l'événement
 * @param string $userId ID de l'utilisateur
 * @param int $reminderTime Temps avant l'événement (en heures)
 * @return bool Succès ou échec de l'opération
 */
function createEventReminder($eventId, $userId, $reminderTime = 24) {
    $events = loadJsonData(EVENTS_FILE);
    $reminders = loadJsonData(REMINDERS_FILE);
    
    // Trouver l'événement
    $event = null;
    foreach ($events['events'] as $e) {
        if ($e['id'] == $eventId) {
            $event = $e;
            break;
        }
    }
    
    if (!$event) {
        return false;
    }
    
    // Créer le rappel
    $reminder = [
        'id' => generateUniqueId(),
        'event_id' => $eventId,
        'user_id' => $userId,
        'event_date' => $event['start_date'],
        'reminder_time' => $reminderTime,
        'reminder_date' => date('Y-m-d H:i:s', strtotime($event['start_date'] . ' -' . $reminderTime . ' hours')),
        'status' => 'pending',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $reminders['reminders'][] = $reminder;
    
    return saveJsonData(REMINDERS_FILE, $reminders);
}

/**
 * Récupère les rappels à envoyer
 * 
 * @return array Liste des rappels à envoyer
 */
function getPendingReminders() {
    $reminders = loadJsonData(REMINDERS_FILE);
    $now = date('Y-m-d H:i:s');
    
    $pendingReminders = [];
    foreach ($reminders['reminders'] as $key => $reminder) {
        if ($reminder['status'] == 'pending' && $reminder['reminder_date'] <= $now) {
            $pendingReminders[] = $reminder;
            // Marquer comme envoyé
            $reminders['reminders'][$key]['status'] = 'sent';
            $reminders['reminders'][$key]['sent_at'] = $now;
        }
    }
    
    if (!empty($pendingReminders)) {
        saveJsonData(REMINDERS_FILE, $reminders);
    }
    
    return $pendingReminders;
}

/**
 * Récupère les détails d'un utilisateur
 * 
 * @param string $userId ID de l'utilisateur
 * @return array|null Données de l'utilisateur ou null si non trouvé
 */
function getUserDetails($userId) {
    $users = loadJsonData(USERS_FILE);
    
    foreach ($users['users'] as $user) {
        if ($user['id'] == $userId) {
            return $user;
        }
    }
    
    return null;
}

/**
 * Récupère les détails d'un événement
 * 
 * @param string $eventId ID de l'événement
 * @return array|null Données de l'événement ou null si non trouvé
 */
function getEventDetails($eventId) {
    $events = loadJsonData(EVENTS_FILE);
    
    foreach ($events['events'] as $event) {
        if ($event['id'] == $eventId) {
            return $event;
        }
    }
    
    return null;
}

/**
 * Génère une URL absolue pour le partage d'un événement
 * 
 * @param string $eventId ID de l'événement
 * @return string URL absolue pour le partage
 */
function getEventShareUrl($eventId) {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $baseUrl = $protocol . '://' . $host;
    
    // Assurer que l'ID est correctement encodé pour les URLs
    $encodedId = urlencode($eventId);
    
    return $baseUrl . '/index.php?page=event_detail&id=' . $encodedId;
}

/**
 * Nettoie les chaînes de caractères en remplaçant les entités HTML
 * et en assurant que les accents sont correctement gérés
 * 
 * @param string $string Chaîne à nettoyer
 * @return string Chaîne nettoyée
 */
function cleanAccents($string) {
    // Convertit les entités HTML en caractères
    $string = html_entity_decode($string, ENT_QUOTES, 'UTF-8');
    
    // Assure que la chaîne est en UTF-8
    if (mb_detect_encoding($string, 'UTF-8', true) === false) {
        $string = mb_convert_encoding($string, 'UTF-8');
    }
    
    return $string;
}
?> 