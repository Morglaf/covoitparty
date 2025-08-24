<?php
/**
 * Page d'annulation d'une réservation de trajet
 */

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour annuler une réservation";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Récupération de l'ID du trajet
$rideId = isset($_GET['id']) ? cleanInput($_GET['id']) : null;

if (!$rideId) {
    $_SESSION['message'] = "Aucun trajet spécifié";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=dashboard');
    exit;
}

// Récupération des détails du trajet
$rides = loadJsonData(RIDES_FILE);
$ride = null;
$rideIndex = -1;

foreach ($rides['rides'] as $index => $r) {
    if ($r['id'] == $rideId) {
        $ride = $r;
        $rideIndex = $index;
        break;
    }
}

if (!$ride) {
    $_SESSION['message'] = "Trajet non trouvé";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=dashboard');
    exit;
}

// Vérification que l'utilisateur est bien un passager de ce trajet
if (!in_array($_SESSION['user_id'], $ride['passenger_ids'])) {
    $_SESSION['message'] = "Vous n'êtes pas inscrit à ce trajet";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=ride_detail&id=' . $rideId);
    exit;
}

// Annulation de la réservation
$passengerIndex = array_search($_SESSION['user_id'], $ride['passenger_ids']);
if ($passengerIndex !== false) {
    // Suppression de l'utilisateur de la liste des passagers
    unset($rides['rides'][$rideIndex]['passenger_ids'][$passengerIndex]);
    // Réindexation du tableau
    $rides['rides'][$rideIndex]['passenger_ids'] = array_values($rides['rides'][$rideIndex]['passenger_ids']);
    // Augmentation du nombre de places disponibles
    $rides['rides'][$rideIndex]['available_seats']++;
    
    if (saveJsonData(RIDES_FILE, $rides)) {
        // Suppression des rappels associés à ce trajet pour l'utilisateur
        $reminders = loadJsonData(REMINDERS_FILE);
        $updatedReminders = [];
        
        foreach ($reminders['reminders'] as $reminder) {
            // Garde tous les rappels sauf ceux pour cet événement et cet utilisateur et qui sont en attente
            if (!($reminder['event_id'] == $ride['event_id'] && 
                  $reminder['user_id'] == $_SESSION['user_id'] && 
                  $reminder['status'] == 'pending')) {
                $updatedReminders[] = $reminder;
            }
        }
        
        $reminders['reminders'] = $updatedReminders;
        saveJsonData(REMINDERS_FILE, $reminders);
        
        $_SESSION['message'] = "Votre réservation a été annulée avec succès";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Erreur lors de l'annulation de la réservation";
        $_SESSION['message_type'] = "danger";
    }
} else {
    $_SESSION['message'] = "Erreur: passager non trouvé dans la liste";
    $_SESSION['message_type'] = "danger";
}

// Redirection vers la page de détail du trajet
header('Location: index.php?page=ride_detail&id=' . $rideId);
exit;
?> 