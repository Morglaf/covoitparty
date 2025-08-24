<?php
/**
 * Page de recherche de trajets pour un événement
 */
$pageTitle = "Rechercher un trajet";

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
    
    $pageTitle = "Trajets pour " . $event['title'];
}

// Récupération des trajets
$rides = loadJsonData(RIDES_FILE);
$filteredRides = [];
$today = date('Y-m-d H:i:s');

// Paramètres de filtrage
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$dateFrom = isset($_GET['date_from']) ? cleanInput($_GET['date_from']) : date('Y-m-d');
$availableSeats = isset($_GET['available_seats']) ? intval($_GET['available_seats']) : 1;

// Filtrage des trajets
foreach ($rides['rides'] as $ride) {
    // Filtrage par événement si spécifié
    if ($eventId && $ride['event_id'] != $eventId) {
        continue;
    }
    
    // Filtrage par date
    if (strtotime($ride['departure_time']) < strtotime($dateFrom)) {
        continue;
    }
    
    // Filtrage par places disponibles
    if ($ride['available_seats'] < $availableSeats) {
        continue;
    }
    
    // Filtrage par recherche textuelle
    if (!empty($search)) {
        $searchLower = strtolower($search);
        $departLower = strtolower($ride['departure_location']);
        $arrivalLower = strtolower($ride['arrival_location']);
        
        if (strpos($departLower, $searchLower) === false && strpos($arrivalLower, $searchLower) === false) {
            continue;
        }
    }
    
    // Récupération des détails de l'événement associé
    foreach (loadJsonData(EVENTS_FILE)['events'] as $evt) {
        if ($evt['id'] == $ride['event_id']) {
            $ride['event'] = $evt;
            break;
        }
    }
    
    // Récupération des détails du conducteur
    $ride['driver'] = getUserDetails($ride['driver_id']);
    
    $filteredRides[] = $ride;
}

// Tri des trajets par date (du plus proche au plus éloigné)
usort($filteredRides, function($a, $b) {
    return strtotime($a['departure_time']) - strtotime($b['departure_time']);
});
?>

<div class="ride-search-container">
    <?php if ($event): ?>
        <div class="event-info">
            <h3><?php echo htmlspecialchars($event['title']); ?></h3>
            <div class="event-date">
                <i class="calendar-icon">📅</i> 
                <?php echo date('d/m/Y', strtotime($event['start_date'])); ?>
                <?php if ($event['is_multi_day']): ?>
                    - <?php echo date('d/m/Y', strtotime($event['end_date'])); ?>
                <?php endif; ?>
            </div>
            <div class="event-location">
                <i class="location-icon">📍</i> 
                <?php echo htmlspecialchars($event['location']); ?>
            </div>
            <div class="event-actions">
                <a href="index.php?page=event_detail&id=<?php echo $event['id']; ?>" class="btn btn-outline">Détails de l'événement</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="index.php?page=ride_create&event_id=<?php echo $event['id']; ?>" class="btn btn-primary">Proposer un trajet</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="rides-filters">
        <form action="index.php" method="get" class="filter-form">
            <input type="hidden" name="page" value="ride_search">
            <?php if ($eventId): ?>
                <input type="hidden" name="event_id" value="<?php echo $eventId; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="search">Rechercher</label>
                <input type="text" id="search" name="search" placeholder="Lieu de départ ou d'arrivée" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="form-group">
                <label for="date_from">À partir de</label>
                <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
            </div>
            
            <div class="form-group">
                <label for="available_seats">Places minimum</label>
                <input type="number" id="available_seats" name="available_seats" min="1" max="10" value="<?php echo $availableSeats; ?>">
            </div>
            
            <div class="form-submit">
                <button type="submit" class="btn btn-secondary">Filtrer</button>
                <a href="index.php?page=ride_search<?php echo $eventId ? '&event_id=' . $eventId : ''; ?>" class="btn btn-outline">Réinitialiser</a>
            </div>
        </form>
    </div>
    
    <?php if (empty($filteredRides)): ?>
        <div class="no-rides">
            <p>Aucun trajet disponible correspondant à vos critères.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <p>Pourquoi ne pas <a href="index.php?page=ride_create<?php echo $eventId ? '&event_id=' . $eventId : ''; ?>">proposer un trajet</a> ou <a href="index.php?page=ride_request<?php echo $eventId ? '&event_id=' . $eventId : ''; ?>">faire une demande de trajet</a> ?</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="rides-list">
            <?php foreach ($filteredRides as $ride): ?>
                <div class="ride-card">
                    <div class="ride-event">
                        <h3>
                            <a href="index.php?page=event_detail&id=<?php echo $ride['event_id']; ?>">
                                <?php echo isset($ride['event']) ? htmlspecialchars($ride['event']['title']) : 'Événement inconnu'; ?>
                            </a>
                        </h3>
                        <div class="ride-date">
                            <?php echo date('d/m/Y', strtotime($ride['departure_time'])); ?>
                        </div>
                    </div>
                    
                    <div class="ride-info">
                        <div class="ride-driver">
                            <i class="driver-icon">👤</i> Conducteur: <?php echo isset($ride['driver']) ? htmlspecialchars($ride['driver']['name']) : 'Inconnu'; ?>
                        </div>
                        
                        <div class="ride-route">
                            <div class="departure">
                                <i class="departure-icon">🚗</i> Départ: 
                                <strong><?php echo htmlspecialchars($ride['departure_location']); ?></strong>
                                <span class="time"><?php echo date('H:i', strtotime($ride['departure_time'])); ?></span>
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
                    
                    <div class="ride-actions">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($_SESSION['user_id'] != $ride['driver_id'] && $ride['available_seats'] > 0): ?>
                                <a href="index.php?page=ride_join&id=<?php echo $ride['id']; ?>" class="btn btn-primary">Réserver</a>
                            <?php elseif ($_SESSION['user_id'] == $ride['driver_id']): ?>
                                <a href="index.php?page=ride_edit&id=<?php echo $ride['id']; ?>" class="btn btn-secondary">Modifier</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="index.php?page=login" class="btn btn-primary">Se connecter pour réserver</a>
                        <?php endif; ?>
                        <a href="index.php?page=ride_detail&id=<?php echo $ride['id']; ?>" class="btn btn-outline">Détails</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div> 