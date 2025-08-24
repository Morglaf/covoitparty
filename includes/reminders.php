<?php
/**
 * Gestion des rappels automatiques pour les événements
 * Ce script peut être exécuté via un CRON job pour vérifier et envoyer les rappels
 */

// Inclusion de la configuration et des fonctions
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

/**
 * Envoie les rappels pour les événements à venir
 */
function sendReminders() {
    $pendingReminders = getPendingReminders();
    $remindersSent = 0;
    
    foreach ($pendingReminders as $reminder) {
        // Récupération des informations de l'utilisateur et de l'événement
        $user = getUserDetails($reminder['user_id']);
        $event = getEventDetails($reminder['event_id']);
        
        // Si l'utilisateur ou l'événement n'existe pas, on passe au suivant
        if (!$user || !$event) {
            continue;
        }
        
        // Construction du message
        $subject = "Rappel pour l'événement : " . $event['title'];
        $message = "Bonjour " . $user['name'] . ",\n\n";
        $message .= "Ceci est un rappel pour l'événement \"" . $event['title'] . "\" qui aura lieu le " . date('d/m/Y H:i', strtotime($event['start_date'])) . ".\n\n";
        $message .= "Lieu : " . $event['location'] . "\n\n";
        
        // Ajout d'informations sur le trajet si l'utilisateur a un trajet associé
        $rides = loadJsonData(RIDES_FILE);
        $userRides = [];
        
        foreach ($rides['rides'] as $ride) {
            if (($ride['driver_id'] == $user['id'] || in_array($user['id'], $ride['passenger_ids'])) && $ride['event_id'] == $event['id']) {
                $userRides[] = $ride;
            }
        }
        
        if (!empty($userRides)) {
            $message .= "Informations sur votre trajet :\n";
            foreach ($userRides as $ride) {
                if ($ride['driver_id'] == $user['id']) {
                    $message .= "- Vous êtes conducteur\n";
                } else {
                    $message .= "- Vous êtes passager\n";
                    
                    // Récupération des infos du conducteur
                    $driver = getUserDetails($ride['driver_id']);
                    if ($driver) {
                        $message .= "  Conducteur : " . $driver['name'] . "\n";
                    }
                }
                $message .= "  Départ de : " . $ride['departure_location'] . " à " . date('H:i', strtotime($ride['departure_time'])) . "\n";
                $message .= "  Arrivée à : " . $ride['arrival_location'] . "\n";
            }
        } else {
            $message .= "Vous n'avez pas encore de trajet associé à cet événement.\n";
        }
        
        $message .= "\nN'hésitez pas à vous connecter sur CovoitParty pour plus de détails.\n\n";
        $message .= "À bientôt,\nL'équipe CovoitParty";
        
        // Dans un environnement réel, on enverrait un email
        // Pour l'exemple, on simule l'envoi
        $headers = "From: noreply@covoitparty.fr\r\n";
        
        // Simulation d'envoi d'email (à remplacer par mail() dans un environnement réel)
        echo "Envoi du rappel à " . $user['email'] . " pour l'événement " . $event['title'] . "\n";
        
        // Incrémenter le compteur
        $remindersSent++;
    }
    
    return $remindersSent;
}

// Exécution du script si appelé directement (et pas inclus)
if (basename(__FILE__) == basename($_SERVER['SCRIPT_FILENAME'])) {
    $sent = sendReminders();
    echo "Rappels envoyés : " . $sent . "\n";
} 