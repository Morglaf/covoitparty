<?php
/**
 * Fichier d'initialisation du gestionnaire de base de données JsonDBManager
 * 
 * Ce fichier initialise une instance unique de JsonDBManager
 * et définit des fonctions d'aide pour l'utiliser.
 */

// Inclusion de la classe JsonDBManager
require_once 'JsonDBManager.php';

// Création d'une instance unique du gestionnaire de base de données
$dbManager = new JsonDBManager('data', 'data/backups');

/**
 * Obtient l'instance du gestionnaire de base de données
 * 
 * @return JsonDBManager Instance du gestionnaire
 */
function getDBManager() {
    global $dbManager;
    return $dbManager;
}

/**
 * Charge les données d'une entité
 * 
 * @param string $entityName Nom de l'entité
 * @return array Données de l'entité
 */
function loadEntity($entityName) {
    return getDBManager()->load($entityName);
}

/**
 * Sauvegarde les données d'une entité
 * 
 * @param string $entityName Nom de l'entité
 * @param array $data Données à sauvegarder
 * @return bool Succès ou échec
 */
function saveEntity($entityName, $data) {
    return getDBManager()->save($entityName, $data);
}

/**
 * Recherche un élément par ID
 * 
 * @param string $entityName Nom de l'entité
 * @param string $id ID de l'élément
 * @return array|null Élément trouvé ou null
 */
function findById($entityName, $id) {
    return getDBManager()->findById($entityName, $id);
}

/**
 * Met à jour un élément par ID
 * 
 * @param string $entityName Nom de l'entité
 * @param string $id ID de l'élément
 * @param array $data Nouvelles données
 * @return bool Succès ou échec
 */
function updateById($entityName, $id, $data) {
    return getDBManager()->updateById($entityName, $id, $data);
}

/**
 * Ajoute un nouvel élément
 * 
 * @param string $entityName Nom de l'entité
 * @param array $data Données du nouvel élément
 * @return string|false ID du nouvel élément ou false
 */
function insertEntity($entityName, $data) {
    return getDBManager()->insert($entityName, $data);
}

/**
 * Supprime un élément par ID
 * 
 * @param string $entityName Nom de l'entité
 * @param string $id ID de l'élément
 * @return bool Succès ou échec
 */
function deleteById($entityName, $id) {
    return getDBManager()->deleteById($entityName, $id);
}

/**
 * Recherche des éléments avec filtres
 * 
 * @param string $entityName Nom de l'entité
 * @param array $filters Filtres de recherche
 * @return array Éléments correspondants
 */
function findByFilters($entityName, $filters = []) {
    return getDBManager()->find($entityName, $filters);
}
?> 