<?php
/**
 * JsonDBManager - Gestionnaire de base de données JSON pour CovoitParty
 * 
 * Cette classe fournit une interface avancée pour gérer les données JSON
 * avec verrouillage de fichiers, indexation et sauvegarde
 */

class JsonDBManager {
    private $dataPath;
    private $backupPath;
    private $fileLocks = [];
    private $indexes = [];
    
    /**
     * Constructeur
     * 
     * @param string $dataPath Chemin vers le dossier de données
     * @param string $backupPath Chemin vers le dossier de sauvegarde
     */
    public function __construct($dataPath = 'data', $backupPath = 'data/backups') {
        $this->dataPath = rtrim($dataPath, '/');
        $this->backupPath = rtrim($backupPath, '/');
        
        // Création des dossiers s'ils n'existent pas
        if (!is_dir($this->dataPath)) {
            mkdir($this->dataPath, 0755, true);
        }
        
        if (!is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
    }
    
    /**
     * Charge des données depuis un fichier JSON avec verrouillage
     * 
     * @param string $entityName Nom de l'entité (events, rides, users...)
     * @return array Données chargées ou tableau vide en cas d'erreur
     */
    public function load($entityName) {
        $filePath = $this->getFilePath($entityName);
        
        if (!file_exists($filePath)) {
            return $this->createEmptyStructure($entityName);
        }
        
        // Acquisition du verrou
        $lock = $this->acquireLock($entityName, false); // Lecture seule
        
        if (!$lock) {
            error_log("Impossible d'acquérir le verrou pour lire $entityName");
            return $this->createEmptyStructure($entityName);
        }
        
        $data = file_get_contents($filePath);
        
        // Libération du verrou
        $this->releaseLock($entityName);
        
        $decodedData = json_decode($data, true);
        return $decodedData ?: $this->createEmptyStructure($entityName);
    }
    
    /**
     * Enregistre des données dans un fichier JSON avec verrouillage
     * 
     * @param string $entityName Nom de l'entité (events, rides, users...)
     * @param array $data Données à enregistrer
     * @return bool Succès ou échec de l'opération
     */
    public function save($entityName, $data) {
        $filePath = $this->getFilePath($entityName);
        
        // Acquisition du verrou
        $lock = $this->acquireLock($entityName, true); // Écriture
        
        if (!$lock) {
            error_log("Impossible d'acquérir le verrou pour écrire $entityName");
            return false;
        }
        
        // Sauvegarde avant modification
        $this->backup($entityName);
        
        // Enregistrement des données
        $result = file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT));
        
        // Mise à jour des index
        $this->updateIndexes($entityName, $data);
        
        // Libération du verrou
        $this->releaseLock($entityName);
        
        return $result !== false;
    }
    
    /**
     * Recherche par ID avec utilisation d'index
     * 
     * @param string $entityName Nom de l'entité
     * @param string $id ID à rechercher
     * @return array|null Élément trouvé ou null
     */
    public function findById($entityName, $id) {
        // Si l'index existe, l'utiliser
        if (isset($this->indexes[$entityName]['id'][$id])) {
            // Charger les données
            $data = $this->load($entityName);
            $pluralEntity = $this->getPluralName($entityName);
            
            if (isset($data[$pluralEntity][$this->indexes[$entityName]['id'][$id]])) {
                return $data[$pluralEntity][$this->indexes[$entityName]['id'][$id]];
            }
        }
        
        // Sinon, recherche standard
        $data = $this->load($entityName);
        $pluralEntity = $this->getPluralName($entityName);
        
        if (!isset($data[$pluralEntity])) {
            return null;
        }
        
        foreach ($data[$pluralEntity] as $index => $item) {
            if (isset($item['id']) && $item['id'] === $id) {
                // Enregistrer dans l'index pour les prochaines recherches
                if (!isset($this->indexes[$entityName]['id'])) {
                    $this->indexes[$entityName]['id'] = [];
                }
                $this->indexes[$entityName]['id'][$id] = $index;
                
                return $item;
            }
        }
        
        return null;
    }
    
    /**
     * Met à jour un élément par ID
     * 
     * @param string $entityName Nom de l'entité
     * @param string $id ID de l'élément à mettre à jour
     * @param array $newData Nouvelles données
     * @return bool Succès ou échec de l'opération
     */
    public function updateById($entityName, $id, $newData) {
        $data = $this->load($entityName);
        $pluralEntity = $this->getPluralName($entityName);
        
        if (!isset($data[$pluralEntity])) {
            return false;
        }
        
        foreach ($data[$pluralEntity] as $index => $item) {
            if (isset($item['id']) && $item['id'] === $id) {
                // Mettre à jour l'élément
                $data[$pluralEntity][$index] = array_merge($item, $newData);
                $data[$pluralEntity][$index]['updated_at'] = date('Y-m-d H:i:s');
                
                return $this->save($entityName, $data);
            }
        }
        
        return false;
    }
    
    /**
     * Ajoute un nouvel élément
     * 
     * @param string $entityName Nom de l'entité
     * @param array $item Nouvel élément à ajouter
     * @return string|false ID du nouvel élément ou false en cas d'échec
     */
    public function insert($entityName, $item) {
        $data = $this->load($entityName);
        $pluralEntity = $this->getPluralName($entityName);
        
        // Générer un ID si non fourni
        if (!isset($item['id'])) {
            $prefix = substr($entityName, 0, 3) . '_';
            $item['id'] = $prefix . uniqid() . bin2hex(random_bytes(4));
        }
        
        // Ajouter les timestamps
        $now = date('Y-m-d H:i:s');
        if (!isset($item['created_at'])) {
            $item['created_at'] = $now;
        }
        $item['updated_at'] = $now;
        
        // Ajouter l'élément
        $data[$pluralEntity][] = $item;
        
        if ($this->save($entityName, $data)) {
            return $item['id'];
        }
        
        return false;
    }
    
    /**
     * Supprime un élément par ID
     * 
     * @param string $entityName Nom de l'entité
     * @param string $id ID de l'élément à supprimer
     * @return bool Succès ou échec de l'opération
     */
    public function deleteById($entityName, $id) {
        $data = $this->load($entityName);
        $pluralEntity = $this->getPluralName($entityName);
        
        if (!isset($data[$pluralEntity])) {
            return false;
        }
        
        foreach ($data[$pluralEntity] as $index => $item) {
            if (isset($item['id']) && $item['id'] === $id) {
                // Supprimer l'élément
                array_splice($data[$pluralEntity], $index, 1);
                
                // Mettre à jour les index
                if (isset($this->indexes[$entityName]['id'][$id])) {
                    unset($this->indexes[$entityName]['id'][$id]);
                }
                
                return $this->save($entityName, $data);
            }
        }
        
        return false;
    }
    
    /**
     * Recherche d'éléments avec filtres
     * 
     * @param string $entityName Nom de l'entité
     * @param array $filters Conditions de filtre (clé => valeur)
     * @return array Éléments correspondants
     */
    public function find($entityName, $filters = []) {
        $data = $this->load($entityName);
        $pluralEntity = $this->getPluralName($entityName);
        
        if (!isset($data[$pluralEntity]) || empty($filters)) {
            return isset($data[$pluralEntity]) ? $data[$pluralEntity] : [];
        }
        
        $results = [];
        
        foreach ($data[$pluralEntity] as $item) {
            $match = true;
            
            foreach ($filters as $key => $value) {
                if (!isset($item[$key]) || $item[$key] !== $value) {
                    $match = false;
                    break;
                }
            }
            
            if ($match) {
                $results[] = $item;
            }
        }
        
        return $results;
    }
    
    /**
     * Crée une sauvegarde des données
     * 
     * @param string $entityName Nom de l'entité à sauvegarder
     * @return bool Succès ou échec de l'opération
     */
    private function backup($entityName) {
        $filePath = $this->getFilePath($entityName);
        
        if (!file_exists($filePath)) {
            return false;
        }
        
        $backupFile = $this->backupPath . '/' . $entityName . '_' . date('Y-m-d_H-i-s') . '.json';
        
        return copy($filePath, $backupFile);
    }
    
    /**
     * Acquiert un verrou sur un fichier
     * 
     * @param string $entityName Nom de l'entité
     * @param bool $exclusive Mode exclusif (écriture) ou partagé (lecture)
     * @return resource|false Ressource de verrou ou false en cas d'échec
     */
    private function acquireLock($entityName, $exclusive = false) {
        $filePath = $this->getFilePath($entityName);
        $lockFile = $filePath . '.lock';
        
        // Créer le fichier de verrou s'il n'existe pas
        if (!file_exists($lockFile)) {
            touch($lockFile);
        }
        
        // Ouvrir le fichier de verrou
        $fp = fopen($lockFile, 'r+');
        
        if (!$fp) {
            return false;
        }
        
        // Tenter d'acquérir le verrou
        $lockMode = $exclusive ? LOCK_EX : LOCK_SH;
        if (!flock($fp, $lockMode | LOCK_NB)) {
            fclose($fp);
            return false;
        }
        
        // Stocker la ressource pour libération ultérieure
        $this->fileLocks[$entityName] = $fp;
        
        return $fp;
    }
    
    /**
     * Libère un verrou sur un fichier
     * 
     * @param string $entityName Nom de l'entité
     * @return bool Succès ou échec de l'opération
     */
    private function releaseLock($entityName) {
        if (!isset($this->fileLocks[$entityName])) {
            return false;
        }
        
        $fp = $this->fileLocks[$entityName];
        
        // Libérer le verrou et fermer le fichier
        flock($fp, LOCK_UN);
        fclose($fp);
        
        unset($this->fileLocks[$entityName]);
        
        return true;
    }
    
    /**
     * Met à jour les index pour une entité
     * 
     * @param string $entityName Nom de l'entité
     * @param array $data Données
     */
    private function updateIndexes($entityName, $data) {
        $pluralEntity = $this->getPluralName($entityName);
        
        if (!isset($data[$pluralEntity])) {
            return;
        }
        
        // Index par ID
        $this->indexes[$entityName]['id'] = [];
        
        foreach ($data[$pluralEntity] as $index => $item) {
            if (isset($item['id'])) {
                $this->indexes[$entityName]['id'][$item['id']] = $index;
            }
        }
    }
    
    /**
     * Obtient le chemin du fichier pour une entité
     * 
     * @param string $entityName Nom de l'entité
     * @return string Chemin du fichier
     */
    private function getFilePath($entityName) {
        return $this->dataPath . '/' . $entityName . '.json';
    }
    
    /**
     * Crée une structure vide pour une entité
     * 
     * @param string $entityName Nom de l'entité
     * @return array Structure vide
     */
    private function createEmptyStructure($entityName) {
        $pluralEntity = $this->getPluralName($entityName);
        return [$pluralEntity => []];
    }
    
    /**
     * Obtient le nom pluriel d'une entité
     * 
     * @param string $entityName Nom de l'entité au singulier
     * @return string Nom au pluriel
     */
    private function getPluralName($entityName) {
        // Règles de pluralisation simples
        if (substr($entityName, -1) === 'y') {
            return substr($entityName, 0, -1) . 'ies';
        }
        
        return $entityName . 's';
    }
    
    /**
     * Destruction de l'objet - libération des verrous
     */
    public function __destruct() {
        // Libérer tous les verrous
        foreach (array_keys($this->fileLocks) as $entityName) {
            $this->releaseLock($entityName);
        }
    }
} 