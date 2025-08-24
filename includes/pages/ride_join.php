<?php
/**
 * Page de réservation d'un trajet
 */

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour réserver un trajet";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Récupération de l'ID du trajet
$rideId = isset($_GET['id']) ? cleanInput($_GET['id']) : null;

if (!$rideId) {
    $_SESSION['message'] = "Aucun trajet spécifié";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=rides');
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
    header('Location: index.php?page=rides');
    exit;
}

// Vérification que l'utilisateur n'est pas le conducteur
if ($ride['driver_id'] == $_SESSION['user_id']) {
    $_SESSION['message'] = "Vous ne pouvez pas réserver votre propre trajet";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=ride_detail&id=' . $rideId);
    exit;
}

// Vérification que l'utilisateur n'a pas déjà réservé ce trajet
if (in_array($_SESSION['user_id'], $ride['passenger_ids'])) {
    $_SESSION['message'] = "Vous avez déjà réservé ce trajet";
    $_SESSION['message_type'] = "warning";
    header('Location: index.php?page=ride_detail&id=' . $rideId);
    exit;
}

// Vérification qu'il reste des places disponibles
if ($ride['available_seats'] <= 0) {
    $_SESSION['message'] = "Désolé, il n'y a plus de places disponibles pour ce trajet";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=ride_detail&id=' . $rideId);
    exit;
}

// Récupération des détails de l'événement
$event = getEventDetails($ride['event_id']);

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Mise à jour du trajet
    $rides['rides'][$rideIndex]['passenger_ids'][] = $_SESSION['user_id'];
    $rides['rides'][$rideIndex]['available_seats']--;
    
    if (saveJsonData(RIDES_FILE, $rides)) {
        // Création d'un rappel automatique pour le trajet si l'événement est à venir
        $eventDate = strtotime($event['start_date']);
        $now = time();
        
        if ($eventDate > $now) {
            // Création d'un rappel 24h avant l'événement
            createEventReminder($event['id'], $_SESSION['user_id'], 24);
        }
        
        $_SESSION['message'] = "Votre place a été réservée avec succès";
        $_SESSION['message_type'] = "success";
        header('Location: index.php?page=dashboard');
        exit;
    } else {
        $_SESSION['message'] = "Erreur lors de la réservation";
        $_SESSION['message_type'] = "danger";
    }
}

// Récupération des détails du conducteur
$driver = getUserDetails($ride['driver_id']);

$pageTitle = "Réserver un trajet";
?>

<div class="form-container">
    <h2>Réserver un trajet</h2>
    
    <div class="ride-details">
        <div class="ride-event">
            <h3>
                <a href="index.php?page=event_detail&id=<?php echo $ride['event_id']; ?>">
                    <?php echo isset($event) ? htmlspecialchars($event['title']) : 'Événement inconnu'; ?>
                </a>
            </h3>
            <div class="event-date">
                <?php echo isset($event) ? date('d/m/Y', strtotime($event['start_date'])) : ''; ?>
            </div>
        </div>
        
        <div class="ride-info">
            <div class="ride-driver">
                <i class="driver-icon">👤</i> Conducteur: <?php echo isset($driver) ? htmlspecialchars($driver['name']) : 'Inconnu'; ?>
            </div>
            
            <div class="ride-route">
                <div class="departure">
                    <i class="departure-icon">🚗</i> Départ: 
                    <strong><?php echo htmlspecialchars($ride['departure_location']); ?></strong>
                    <span class="time"><?php echo date('d/m/Y H:i', strtotime($ride['departure_time'])); ?></span>
                </div>
                <div class="arrival">
                    <i class="arrival-icon">🏁</i> Arrivée: 
                    <strong><?php echo htmlspecialchars($ride['arrival_location']); ?></strong>
                </div>
            </div>
            
            <div class="ride-seats">
                <i class="seats-icon">💺</i> Places disponibles: <?php echo $ride['available_seats']; ?>/<?php echo $ride['total_seats']; ?>
            </div>
            
            <?php if ($ride['is_return_trip']): ?>
                <div class="return-trip">
                    <i class="return-icon">↩️</i> Trajet retour disponible le <?php echo date('d/m/Y à H:i', strtotime($ride['return_departure_time'])); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($ride['notes'])): ?>
                <div class="ride-notes">
                    <i class="notes-icon">📝</i> Notes: <?php echo htmlspecialchars($ride['notes']); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <form method="post" action="index.php?page=ride_join&id=<?php echo $rideId; ?>" class="join-form">
        <div class="confirmation-message">
            <p>Vous êtes sur le point de réserver une place pour ce trajet.</p>
            <p>En confirmant, vous vous engagez à être présent au lieu et à l'heure de départ indiqués.</p>
            <p>Un rappel sera automatiquement créé pour vous 24h avant l'événement.</p>
        </div>
        
        <div class="form-submit">
            <button type="submit" class="btn btn-primary">Confirmer la réservation</button>
            <a href="index.php?page=ride_detail&id=<?php echo $rideId; ?>" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div> 