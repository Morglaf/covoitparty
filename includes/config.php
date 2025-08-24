<?php
/**
 * Configuration du site CovoitParty
 */

// Informations de base du site
define('SITE_TITLE', 'CovoitParty');
define('SITE_DESCRIPTION', 'Plateforme de covoiturage pour événements');

// Configuration des chemins
define('BASE_PATH', __DIR__ . '/..');
define('DATA_PATH', BASE_PATH . '/data');
define('INCLUDES_PATH', BASE_PATH . '/includes');

// Configuration des fichiers de données JSON
define('USERS_FILE', DATA_PATH . '/users.json');
define('EVENTS_FILE', DATA_PATH . '/events.json');
define('RIDES_FILE', DATA_PATH . '/rides.json');
define('REMINDERS_FILE', DATA_PATH . '/reminders.json');

// Configuration des sessions
session_start();

// Fonction pour initialiser les fichiers de données s'ils n'existent pas
function initDataFiles() {
    $dataFiles = [
        USERS_FILE => [
            'users' => []
        ],
        EVENTS_FILE => [
            'events' => []
        ],
        RIDES_FILE => [
            'rides' => []
        ],
        REMINDERS_FILE => [
            'reminders' => []
        ]
    ];

    foreach ($dataFiles as $file => $defaultContent) {
        if (!file_exists($file)) {
            // Créer le répertoire parent s'il n'existe pas
            $dir = dirname($file);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            // Enregistrer le fichier JSON par défaut
            file_put_contents($file, json_encode($defaultContent, JSON_PRETTY_PRINT));
        }
    }
}

// Initialiser les fichiers de données
initDataFiles();
?> 