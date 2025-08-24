<?php
/**
 * Gestionnaire de base de données JSON
 * Implémente un système de verrouillage et de séparation des données
 */
class JsonDBManager {
    private $dataDir;
    private $dataCache = [];
    private $locks = [];
    
    /**
     * Constructeur
     * 
     * @param string $dataDir Répertoire de stockage des données
     */
    public function __construct($dataDir = 'data') {
        $this->dataDir = rtrim($dataDir, '/');
        
        // Vérification et création du répertoire de données si nécessaire
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
        
        // Création des sous-répertoires si nécessaires
        $subDirs = ['users', 'events', 'rides', 'ride_requests', 'reminders'];
        foreach ($subDirs as $dir) {
            $fullPath = $this->dataDir . '/' . $dir;
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }
        }
    }
    
    /**
     * Verrouille un fichier pour l'édition
     * 
     * @param string $filePath Chemin complet du fichier
     * @return bool Succès du verrouillage
     */
    private function lockFile($filePath) {
        if (isset($this->locks[$filePath])) {
            return true; // Déjà verrouillé par cette instance
        }
        
        $lockFile = $filePath . '.lock';
        
        // Tentative de verrouillage (timeout de 5 secondes)
        $startTime = microtime(true);
        while (file_exists($lockFile)) {
            // Vérifier si le verrou est obsolète (plus de 30 secondes)
            if (time() - filemtime($lockFile) > 30) {
                unlink($lockFile);
                break;
            }
            
            // Timeout après 5 secondes d'attente
            if (microtime(true) - $startTime > 5) {
                return false;
            }
            
            usleep(100000); // Attendre 100ms avant de réessayer
        }
        
        // Créer le fichier de verrouillage
        file_put_contents($lockFile, getmypid());
        $this->locks[$filePath] = true;
        
        return true;
    }
    
    /**
     * Déverrouille un fichier
     * 
     * @param string $filePath Chemin complet du fichier
     */
    private function unlockFile($filePath) {
        if (!isset($this->locks[$filePath])) {
            return;
        }
        
        $lockFile = $filePath . '.lock';
        if (file_exists($lockFile)) {
            unlink($lockFile);
        }
        
        unset($this->locks[$filePath]);
    }
    
    /**
     * Charge les données d'un fichier JSON
     * 
     * @param string $filePath Chemin du fichier
     * @return array Données chargées ou tableau vide
     */
    private function loadJson($filePath) {
        if (isset($this->dataCache[$filePath])) {
            return $this->dataCache[$filePath];
        }
        
        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            $data = json_decode($content, true);
            
            if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
                error_log('Erreur JSON lors de la lecture de ' . $filePath . ': ' . json_last_error_msg());
                // Tenter de récupérer une sauvegarde
                if (file_exists($filePath . '.bak')) {
                    $content = file_get_contents($filePath . '.bak');
                    $data = json_decode($content, true);
                }
            }
            
            $this->dataCache[$filePath] = $data ?: [];
            return $this->dataCache[$filePath];
        }
        
        $this->dataCache[$filePath] = [];
        return [];
    }
    
    /**
     * Sauvegarde des données dans un fichier JSON
     * 
     * @param string $filePath Chemin du fichier
     * @param array $data Données à sauvegarder
     * @return bool Succès ou échec
     */
    private function saveJson($filePath, $data) {
        // Créer des répertoires si nécessaire
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        // Créer une sauvegarde du fichier existant
        if (file_exists($filePath)) {
            copy($filePath, $filePath . '.bak');
        }
        
        // Écrire les nouvelles données
        $result = file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        if ($result !== false) {
            $this->dataCache[$filePath] = $data;
            return true;
        }
        
        return false;
    }
    
    /**
     * Récupère un utilisateur par son ID
     * 
     * @param string $userId ID de l'utilisateur
     * @return array|null Données de l'utilisateur ou null si non trouvé
     */
    public function getUser($userId) {
        $filePath = $this->dataDir . '/users/' . $userId . '.json';
        if (file_exists($filePath)) {
            return $this->loadJson($filePath);
        }
        return null;
    }
    
    /**
     * Sauvegarde les données d'un utilisateur
     * 
     * @param array $userData Données de l'utilisateur
     * @return bool Succès ou échec
     */
    public function saveUser($userData) {
        if (empty($userData['id'])) {
            return false;
        }
        
        $filePath = $this->dataDir . '/users/' . $userData['id'] . '.json';
        
        if (!$this->lockFile($filePath)) {
            return false;
        }
        
        $result = $this->saveJson($filePath, $userData);
        $this->unlockFile($filePath);
        
        return $result;
    }
    
    /**
     * Récupère la liste de tous les utilisateurs
     * 
     * @return array Liste des utilisateurs
     */
    public function getAllUsers() {
        $users = [];
        $userFiles = glob($this->dataDir . '/users/*.json');
        
        foreach ($userFiles as $file) {
            if (strpos($file, '.bak') !== false || strpos($file, '.lock') !== false) {
                continue;
            }
            $userData = $this->loadJson($file);
            if ($userData) {
                $users[] = $userData;
            }
        }
        
        return $users;
    }
    
    /**
     * Récupère un événement par son ID
     * 
     * @param string $eventId ID de l'événement
     * @return array|null Données de l'événement ou null si non trouvé
     */
    public function getEvent($eventId) {
        $filePath = $this->dataDir . '/events/' . $eventId . '.json';
        if (file_exists($filePath)) {
            return $this->loadJson($filePath);
        }
        return null;
    }
    
    /**
     * Sauvegarde les données d'un événement
     * 
     * @param array $eventData Données de l'événement
     * @return bool Succès ou échec
     */
    public function saveEvent($eventData) {
        if (empty($eventData['id'])) {
            return false;
        }
        
        $filePath = $this->dataDir . '/events/' . $eventData['id'] . '.json';
        
        if (!$this->lockFile($filePath)) {
            return false;
        }
        
        $result = $this->saveJson($filePath, $eventData);
        $this->unlockFile($filePath);
        
        // Mettre à jour l'index des événements
        $this->updateEventIndex($eventData);
        
        return $result;
    }
    
    /**
     * Met à jour l'index des événements
     * 
     * @param array $eventData Données de l'événement à indexer
     */
    private function updateEventIndex($eventData) {
        $indexPath = $this->dataDir . '/events/index.json';
        
        if (!$this->lockFile($indexPath)) {
            return;
        }
        
        $index = $this->loadJson($indexPath);
        
        // Créer un résumé de l'événement pour l'index
        $eventSummary = [
            'id' => $eventData['id'],
            'title' => $eventData['title'],
            'location' => $eventData['location'],
            'start_date' => $eventData['start_date'],
            'end_date' => $eventData['end_date'],
            'is_multi_day' => $eventData['is_multi_day'],
            'organizer_id' => $eventData['organizer_id'],
            'updated_at' => $eventData['updated_at']
        ];
        
        // Ajouter ou mettre à jour dans l'index
        $found = false;
        foreach ($index as $key => $item) {
            if ($item['id'] === $eventData['id']) {
                $index[$key] = $eventSummary;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $index[] = $eventSummary;
        }
        
        // Trier les événements par date
        usort($index, function($a, $b) {
            return strtotime($a['start_date']) - strtotime($b['start_date']);
        });
        
        $this->saveJson($indexPath, $index);
        $this->unlockFile($indexPath);
    }
    
    /**
     * Récupère la liste de tous les événements
     * 
     * @param bool $useIndex Utiliser l'index pour des performances améliorées
     * @return array Liste des événements
     */
    public function getAllEvents($useIndex = true) {
        if ($useIndex) {
            $indexPath = $this->dataDir . '/events/index.json';
            if (file_exists($indexPath)) {
                return $this->loadJson($indexPath);
            }
        }
        
        $events = [];
        $eventFiles = glob($this->dataDir . '/events/*.json');
        
        foreach ($eventFiles as $file) {
            if (basename($file) === 'index.json' || strpos($file, '.bak') !== false || strpos($file, '.lock') !== false) {
                continue;
            }
            $eventData = $this->loadJson($file);
            if ($eventData) {
                $events[] = $eventData;
            }
        }
        
        // Trier les événements par date
        usort($events, function($a, $b) {
            return strtotime($a['start_date']) - strtotime($b['start_date']);
        });
        
        return $events;
    }
    
    /**
     * Récupère un trajet par son ID
     * 
     * @param string $rideId ID du trajet
     * @return array|null Données du trajet ou null si non trouvé
     */
    public function getRide($rideId) {
        $filePath = $this->dataDir . '/rides/' . $rideId . '.json';
        if (file_exists($filePath)) {
            return $this->loadJson($filePath);
        }
        return null;
    }
    
    /**
     * Sauvegarde les données d'un trajet
     * 
     * @param array $rideData Données du trajet
     * @return bool Succès ou échec
     */
    public function saveRide($rideData) {
        if (empty($rideData['id'])) {
            return false;
        }
        
        $filePath = $this->dataDir . '/rides/' . $rideData['id'] . '.json';
        
        if (!$this->lockFile($filePath)) {
            return false;
        }
        
        $result = $this->saveJson($filePath, $rideData);
        $this->unlockFile($filePath);
        
        // Mettre à jour l'index des trajets par événement
        $this->updateEventRidesIndex($rideData);
        
        return $result;
    }
    
    /**
     * Met à jour l'index des trajets par événement
     * 
     * @param array $rideData Données du trajet à indexer
     */
    private function updateEventRidesIndex($rideData) {
        if (empty($rideData['event_id'])) {
            return;
        }
        
        $indexPath = $this->dataDir . '/events/' . $rideData['event_id'] . '_rides.json';
        
        if (!$this->lockFile($indexPath)) {
            return;
        }
        
        $index = $this->loadJson($indexPath);
        
        // Créer un résumé du trajet pour l'index
        $rideSummary = [
            'id' => $rideData['id'],
            'driver_id' => $rideData['driver_id'],
            'departure_location' => $rideData['departure_location'],
            'departure_time' => $rideData['departure_time'],
            'arrival_location' => $rideData['arrival_location'],
            'available_seats' => $rideData['available_seats'],
            'total_seats' => $rideData['total_seats'],
            'is_return_trip' => $rideData['is_return_trip'] ?? false,
            'updated_at' => $rideData['updated_at'] ?? date('Y-m-d H:i:s')
        ];
        
        // Ajouter ou mettre à jour dans l'index
        $found = false;
        foreach ($index as $key => $item) {
            if ($item['id'] === $rideData['id']) {
                $index[$key] = $rideSummary;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $index[] = $rideSummary;
        }
        
        // Trier les trajets par date
        usort($index, function($a, $b) {
            return strtotime($a['departure_time']) - strtotime($b['departure_time']);
        });
        
        $this->saveJson($indexPath, $index);
        $this->unlockFile($indexPath);
    }
    
    /**
     * Récupère les trajets pour un événement spécifique
     * 
     * @param string $eventId ID de l'événement
     * @return array Liste des trajets
     */
    public function getRidesForEvent($eventId) {
        $indexPath = $this->dataDir . '/events/' . $eventId . '_rides.json';
        
        if (file_exists($indexPath)) {
            return $this->loadJson($indexPath);
        }
        
        // Si l'index n'existe pas, rechercher dans tous les trajets
        $rides = [];
        $rideFiles = glob($this->dataDir . '/rides/*.json');
        
        foreach ($rideFiles as $file) {
            if (strpos($file, '.bak') !== false || strpos($file, '.lock') !== false) {
                continue;
            }
            $rideData = $this->loadJson($file);
            if ($rideData && $rideData['event_id'] === $eventId) {
                $rides[] = $rideData;
            }
        }
        
        return $rides;
    }
    
    /**
     * Récupère la liste de tous les trajets
     * 
     * @return array Liste des trajets
     */
    public function getAllRides() {
        $rides = [];
        $rideFiles = glob($this->dataDir . '/rides/*.json');
        
        foreach ($rideFiles as $file) {
            if (strpos($file, '.bak') !== false || strpos($file, '.lock') !== false) {
                continue;
            }
            $rideData = $this->loadJson($file);
            if ($rideData) {
                $rides[] = $rideData;
            }
        }
        
        // Trier les trajets par date
        usort($rides, function($a, $b) {
            return strtotime($a['departure_time']) - strtotime($b['departure_time']);
        });
        
        return $rides;
    }
    
    /**
     * Supprime un fichier de données
     * 
     * @param string $filePath Chemin du fichier
     * @return bool Succès ou échec
     */
    private function deleteFile($filePath) {
        if (!file_exists($filePath)) {
            return true;
        }
        
        if (!$this->lockFile($filePath)) {
            return false;
        }
        
        $result = unlink($filePath);
        $this->unlockFile($filePath);
        
        return $result;
    }
    
    /**
     * Supprime un événement
     * 
     * @param string $eventId ID de l'événement
     * @return bool Succès ou échec
     */
    public function deleteEvent($eventId) {
        $filePath = $this->dataDir . '/events/' . $eventId . '.json';
        $result = $this->deleteFile($filePath);
        
        // Supprimer également l'index des trajets de cet événement
        $indexPath = $this->dataDir . '/events/' . $eventId . '_rides.json';
        $this->deleteFile($indexPath);
        
        // Mettre à jour l'index global des événements
        $this->rebuildEventIndex();
        
        return $result;
    }
    
    /**
     * Reconstruit l'index des événements
     */
    private function rebuildEventIndex() {
        $indexPath = $this->dataDir . '/events/index.json';
        
        if (!$this->lockFile($indexPath)) {
            return;
        }
        
        $events = [];
        $eventFiles = glob($this->dataDir . '/events/*.json');
        
        foreach ($eventFiles as $file) {
            if (basename($file) === 'index.json' || strpos($file, '_rides.json') !== false || 
                strpos($file, '.bak') !== false || strpos($file, '.lock') !== false) {
                continue;
            }
            
            $eventData = $this->loadJson($file);
            if ($eventData) {
                $events[] = [
                    'id' => $eventData['id'],
                    'title' => $eventData['title'],
                    'location' => $eventData['location'],
                    'start_date' => $eventData['start_date'],
                    'end_date' => $eventData['end_date'],
                    'is_multi_day' => $eventData['is_multi_day'],
                    'organizer_id' => $eventData['organizer_id'],
                    'updated_at' => $eventData['updated_at']
                ];
            }
        }
        
        // Trier les événements par date
        usort($events, function($a, $b) {
            return strtotime($a['start_date']) - strtotime($b['start_date']);
        });
        
        $this->saveJson($indexPath, $events);
        $this->unlockFile($indexPath);
    }
    
    /**
     * Nettoie le cache des données
     */
    public function clearCache() {
        $this->dataCache = [];
    }
    
    /**
     * Déverrouille tous les fichiers verrouillés à la fin du script
     */
    public function __destruct() {
        foreach (array_keys($this->locks) as $filePath) {
            $this->unlockFile($filePath);
        }
    }
} 