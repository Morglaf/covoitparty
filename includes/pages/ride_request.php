<?php
/**
 * Page de demande de trajet
 */
$pageTitle = "Demander un trajet";

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour demander un trajet";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Récupération de l'ID de l'événement si spécifié
$eventId = isset($_GET['event_id']) ? cleanInput($_GET['event_id']) : null;
$event = null;

// Si un événement est spécifié, on récupère ses détails
if ($eventId) {
    $event = getEventDetails($eventId);
    
    if (!$event) {
        $_SESSION['message'] = "Événement non trouvé";
        $_SESSION['message_type'] = "danger";
        header('Location: index.php?page=events');
        exit;
    }
}

// Liste des événements à venir pour le sélecteur
$events = loadJsonData(EVENTS_FILE);
$upcomingEvents = [];
$today = date('Y-m-d');

foreach ($events['events'] as $evt) {
    if ($evt['start_date'] >= $today) {
        $upcomingEvents[] = $evt;
    }
}

// Tri des événements par date (du plus proche au plus éloigné)
usort($upcomingEvents, function($a, $b) {
    return strtotime($a['start_date']) - strtotime($b['start_date']);
});

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $eventId = cleanInput($_POST['event_id'] ?? '');
    $departure_location = cleanInput($_POST['departure_location'] ?? '');
    $departure_lat = floatval($_POST['departure_lat'] ?? 0);
    $departure_lon = floatval($_POST['departure_lon'] ?? 0);
    $departure_date = cleanInput($_POST['departure_date'] ?? '');
    $departure_time = cleanInput($_POST['departure_time'] ?? '');
    $arrival_location = cleanInput($_POST['arrival_location'] ?? '');
    $arrival_lat = floatval($_POST['arrival_lat'] ?? 0);
    $arrival_lon = floatval($_POST['arrival_lon'] ?? 0);
    $passenger_count = intval($_POST['passenger_count'] ?? 1);
    $is_return_trip = isset($_POST['is_return_trip']) ? true : false;
    $return_date = cleanInput($_POST['return_date'] ?? '');
    $return_time = cleanInput($_POST['return_time'] ?? '');
    $notes = cleanInput($_POST['notes'] ?? '');
    
    // Validation des données
    $errors = [];
    
    if (empty($eventId)) {
        $errors[] = "L'événement est obligatoire";
    }
    
    if (empty($departure_location)) {
        $errors[] = "Le lieu de départ est obligatoire";
    }
    
    if (empty($departure_date)) {
        $errors[] = "La date de départ est obligatoire";
    }
    
    if (empty($departure_time)) {
        $errors[] = "L'heure de départ est obligatoire";
    }
    
    if (empty($arrival_location)) {
        $errors[] = "Le lieu d'arrivée est obligatoire";
    }
    
    if ($passenger_count < 1) {
        $errors[] = "Le nombre de passagers doit être au moins de 1";
    }
    
    if ($is_return_trip) {
        if (empty($return_date)) {
            $errors[] = "La date de retour est obligatoire pour un trajet aller-retour";
        }
        
        if (empty($return_time)) {
            $errors[] = "L'heure de retour est obligatoire pour un trajet aller-retour";
        }
    }
    
    // Si pas d'erreurs, création de la demande de trajet
    if (empty($errors)) {
        // Chargement du fichier de demandes de trajets
        $rideRequests = [];
        $rideRequestsFile = 'data/ride_requests.json';
        
        if (file_exists($rideRequestsFile)) {
            $rideRequests = json_decode(file_get_contents($rideRequestsFile), true);
        } else {
            $rideRequests = ['ride_requests' => []];
        }
        
        $newRideRequest = [
            'id' => 'req_' . generateUniqueId(),
            'event_id' => $eventId,
            'user_id' => $_SESSION['user_id'],
            'departure_location' => $departure_location,
            'departure_lat' => $departure_lat,
            'departure_lon' => $departure_lon,
            'departure_time' => date('Y-m-d H:i:s', strtotime("$departure_date $departure_time")),
            'arrival_location' => $arrival_location,
            'arrival_lat' => $arrival_lat,
            'arrival_lon' => $arrival_lon,
            'passenger_count' => $passenger_count,
            'is_return_trip' => $is_return_trip,
            'return_departure_time' => $is_return_trip ? date('Y-m-d H:i:s', strtotime("$return_date $return_time")) : null,
            'notes' => $notes,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $rideRequests['ride_requests'][] = $newRideRequest;
        
        if (file_put_contents($rideRequestsFile, json_encode($rideRequests, JSON_PRETTY_PRINT))) {
            // Message de succès
            $_SESSION['message'] = "Votre demande de trajet a été publiée avec succès";
            $_SESSION['message_type'] = "success";
            
            // Redirection vers la page de détail de l'événement
            header('Location: index.php?page=event_detail&id=' . $eventId);
            exit;
        } else {
            $errors[] = "Erreur lors de l'enregistrement de la demande de trajet";
        }
    }
}
?>

<div class="form-container">
    <h2>Demander un trajet</h2>
    <p class="form-intro">Vous ne trouvez pas de trajet qui vous convient ? Publiez une demande pour qu'un conducteur puisse vous proposer un trajet.</p>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <form method="post" action="index.php?page=ride_request<?php echo $eventId ? '&event_id=' . $eventId : ''; ?>" class="ride-request-form">
        <div class="form-group">
            <label for="event_id">Événement *</label>
            <select id="event_id" name="event_id" required <?php echo $eventId ? 'disabled' : ''; ?>>
                <option value="">Sélectionnez un événement</option>
                <?php foreach ($upcomingEvents as $evt): ?>
                    <option value="<?php echo $evt['id']; ?>" <?php echo ($eventId && $evt['id'] == $eventId) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($evt['title']); ?> (<?php echo date('d/m/Y', strtotime($evt['start_date'])); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($eventId): ?>
                <input type="hidden" name="event_id" value="<?php echo $eventId; ?>">
            <?php endif; ?>
        </div>
        
        <fieldset>
            <legend>Informations de départ</legend>
            
            <div class="form-group">
                <label for="departure_location">Lieu de départ *</label>
                <input type="text" id="departure_location" name="departure_location" class="place-autocomplete" data-lat-field="departure_lat" data-lng-field="departure_lon" value="<?php echo isset($departure_location) ? htmlspecialchars($departure_location) : ''; ?>" required>
                <input type="hidden" id="departure_lat" name="departure_lat" value="<?php echo isset($departure_lat) ? $departure_lat : ''; ?>">
                <input type="hidden" id="departure_lon" name="departure_lon" value="<?php echo isset($departure_lon) ? $departure_lon : ''; ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group half">
                    <label for="departure_date">Date de départ *</label>
                    <input type="date" id="departure_date" name="departure_date" value="<?php echo isset($departure_date) ? htmlspecialchars($departure_date) : ($event ? date('Y-m-d', strtotime($event['start_date'])) : ''); ?>" required>
                </div>
                
                <div class="form-group half">
                    <label for="departure_time">Heure de départ *</label>
                    <input type="time" id="departure_time" name="departure_time" value="<?php echo isset($departure_time) ? htmlspecialchars($departure_time) : ''; ?>" required>
                </div>
            </div>
        </fieldset>
        
        <fieldset>
            <legend>Informations d'arrivée</legend>
            
            <div class="form-group">
                <label for="arrival_location">Lieu d'arrivée *</label>
                <input type="text" id="arrival_location" name="arrival_location" class="place-autocomplete" data-lat-field="arrival_lat" data-lng-field="arrival_lon" value="<?php echo isset($arrival_location) ? htmlspecialchars($arrival_location) : ($event ? htmlspecialchars($event['location']) : ''); ?>" required>
                <input type="hidden" id="arrival_lat" name="arrival_lat" value="<?php echo isset($arrival_lat) ? $arrival_lat : ($event ? $event['location_lat'] : ''); ?>">
                <input type="hidden" id="arrival_lon" name="arrival_lon" value="<?php echo isset($arrival_lon) ? $arrival_lon : ($event ? $event['location_lon'] : ''); ?>">
            </div>
        </fieldset>
        
        <fieldset>
            <legend>Informations supplémentaires</legend>
            
            <div class="form-group">
                <label for="passenger_count">Nombre de passagers *</label>
                <input type="number" id="passenger_count" name="passenger_count" min="1" max="10" value="<?php echo isset($passenger_count) ? $passenger_count : '1'; ?>" required>
            </div>
            
            <div class="form-group checkbox">
                <input type="checkbox" id="is_return_trip" name="is_return_trip" <?php echo isset($is_return_trip) && $is_return_trip ? 'checked' : ''; ?>>
                <label for="is_return_trip">J'ai également besoin d'un trajet retour</label>
            </div>
            
            <div id="return_container" class="form-row" style="display: <?php echo isset($is_return_trip) && $is_return_trip ? 'flex' : 'none'; ?>;">
                <div class="form-group half">
                    <label for="return_date">Date de retour *</label>
                    <input type="date" id="return_date" name="return_date" value="<?php echo isset($return_date) ? htmlspecialchars($return_date) : ($event && $event['is_multi_day'] ? date('Y-m-d', strtotime($event['end_date'])) : ($event ? date('Y-m-d', strtotime($event['start_date'])) : '')); ?>">
                </div>
                
                <div class="form-group half">
                    <label for="return_time">Heure de retour *</label>
                    <input type="time" id="return_time" name="return_time" value="<?php echo isset($return_time) ? htmlspecialchars($return_time) : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes">Informations complémentaires</label>
                <textarea id="notes" name="notes" rows="3"><?php echo isset($notes) ? htmlspecialchars($notes) : ''; ?></textarea>
                <small>Précisez vos besoins particuliers, contraintes horaires, etc.</small>
            </div>
        </fieldset>
        
        <div class="form-submit">
            <button type="submit" class="btn btn-primary">Publier ma demande</button>
            <a href="<?php echo $eventId ? 'index.php?page=event_detail&id=' . $eventId : 'index.php?page=transport&tab=requests'; ?>" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
// Script pour afficher/masquer les champs de retour selon si le trajet est aller-retour
document.addEventListener('DOMContentLoaded', function() {
    const isReturnCheckbox = document.getElementById('is_return_trip');
    const returnContainer = document.getElementById('return_container');
    
    isReturnCheckbox.addEventListener('change', function() {
        returnContainer.style.display = this.checked ? 'flex' : 'none';
    });
});
</script> 