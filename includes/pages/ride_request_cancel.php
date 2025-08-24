<?php
/**
 * Page d'annulation d'une demande de trajet
 */

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour annuler une demande de trajet";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Récupération de l'ID de la demande
$requestId = isset($_GET['id']) ? cleanInput($_GET['id']) : null;

if (!$requestId) {
    $_SESSION['message'] = "Aucune demande spécifiée";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=ride_requests');
    exit;
}

// Récupération des détails de la demande
$rideRequestsFile = 'data/ride_requests.json';
if (!file_exists($rideRequestsFile)) {
    $_SESSION['message'] = "Erreur: fichier de demandes introuvable";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=ride_requests');
    exit;
}

$rideRequests = json_decode(file_get_contents($rideRequestsFile), true);
$requestFound = false;
$eventId = null;

foreach ($rideRequests['ride_requests'] as $index => $request) {
    if ($request['id'] == $requestId) {
        // Vérification que l'utilisateur est bien le propriétaire de la demande
        if ($request['user_id'] != $_SESSION['user_id']) {
            $_SESSION['message'] = "Vous n'êtes pas autorisé à annuler cette demande";
            $_SESSION['message_type'] = "danger";
            header('Location: index.php?page=ride_requests');
            exit;
        }
        
        // Mise à jour du statut de la demande
        $rideRequests['ride_requests'][$index]['status'] = 'cancelled';
        $rideRequests['ride_requests'][$index]['updated_at'] = date('Y-m-d H:i:s');
        $requestFound = true;
        $eventId = $request['event_id'];
        break;
    }
}

if (!$requestFound) {
    $_SESSION['message'] = "Demande non trouvée";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=ride_requests');
    exit;
}

// Sauvegarde des modifications
if (file_put_contents($rideRequestsFile, json_encode($rideRequests, JSON_PRETTY_PRINT))) {
    $_SESSION['message'] = "Votre demande de trajet a été annulée avec succès";
    $_SESSION['message_type'] = "success";
} else {
    $_SESSION['message'] = "Erreur lors de l'annulation de la demande";
    $_SESSION['message_type'] = "danger";
}

// Redirection vers la page appropriée
if ($eventId) {
    header('Location: index.php?page=event_detail&id=' . $eventId);
} else {
    header('Location: index.php?page=ride_requests');
}
exit;
?> 