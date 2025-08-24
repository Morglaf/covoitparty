<?php
/**
 * Page de liste des demandes de trajets
 */
$pageTitle = "Demandes de trajets";

// Vérification de l'existence du fichier de demandes de trajets
$rideRequestsFile = 'data/ride_requests.json';
$rideRequests = [];

if (file_exists($rideRequestsFile)) {
    $rideRequests = json_decode(file_get_contents($rideRequestsFile), true);
} else {
    $rideRequests = ['ride_requests' => []];
    file_put_contents($rideRequestsFile, json_encode($rideRequests, JSON_PRETTY_PRINT));
}

// Récupération des événements
$events = loadJsonData(EVENTS_FILE);
$eventsById = [];
foreach ($events['events'] as $event) {
    $eventsById[$event['id']] = $event;
}

// Filtrage des demandes actives
$activeRequests = [];
foreach ($rideRequests['ride_requests'] as $request) {
    if ($request['status'] === 'active' && isset($eventsById[$request['event_id']])) {
        // Ajout des détails de l'événement
        $request['event'] = $eventsById[$request['event_id']];
        
        // Ajout des détails de l'utilisateur
        $request['user'] = getUserDetails($request['user_id']);
        
        $activeRequests[] = $request;
    }
}

// Tri des demandes par date (du plus proche au plus éloigné)
usort($activeRequests, function($a, $b) {
    return strtotime($a['departure_time']) - strtotime($b['departure_time']);
});

// Filtrage par événement si spécifié
$eventId = isset($_GET['event_id']) ? cleanInput($_GET['event_id']) : null;
if ($eventId) {
    $filteredRequests = [];
    foreach ($activeRequests as $request) {
        if ($request['event_id'] === $eventId) {
            $filteredRequests[] = $request;
        }
    }
    $activeRequests = $filteredRequests;
    
    // Récupération des détails de l'événement
    $event = getEventDetails($eventId);
    if ($event) {
        $pageTitle = "Demandes de trajets pour " . $event['title'];
    }
}
?>

<div class="ride-requests-container">
    <?php if (isset($event)): ?>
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
    <?php else: ?>
        <div class="requests-header">
            <h2>Demandes de trajets</h2>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="index.php?page=ride_request" class="btn btn-primary">Faire une demande</a>
            <?php endif; ?>
        </div>
        
        <div class="requests-filters">
            <form action="index.php" method="get" class="filter-form">
                <input type="hidden" name="page" value="ride_requests">
                
                <div class="form-group">
                    <label for="event_id">Événement</label>
                    <select id="event_id" name="event_id">
                        <option value="">Tous les événements</option>
                        <?php foreach ($events['events'] as $evt): ?>
                            <?php if (strtotime($evt['start_date']) >= time()): ?>
                                <option value="<?php echo $evt['id']; ?>" <?php echo isset($_GET['event_id']) && $_GET['event_id'] == $evt['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($evt['title']); ?> (<?php echo date('d/m/Y', strtotime($evt['start_date'])); ?>)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-submit">
                    <button type="submit" class="btn btn-secondary">Filtrer</button>
                    <a href="index.php?page=ride_requests" class="btn btn-outline">Réinitialiser</a>
                </div>
            </form>
        </div>
    <?php endif; ?>
    
    <?php if (empty($activeRequests)): ?>
        <div class="no-requests">
            <p>Aucune demande de trajet active pour le moment.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <p>Pourquoi ne pas <a href="index.php?page=ride_request<?php echo isset($event) ? '&event_id=' . $event['id'] : ''; ?>">faire une demande de trajet</a> ?</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="requests-list">
            <?php foreach ($activeRequests as $request): ?>
                <div class="request-card">
                    <div class="request-event">
                        <h3>
                            <a href="index.php?page=event_detail&id=<?php echo $request['event_id']; ?>">
                                <?php echo isset($request['event']) ? htmlspecialchars($request['event']['title']) : 'Événement inconnu'; ?>
                            </a>
                        </h3>
                        <div class="request-date">
                            <?php echo date('d/m/Y', strtotime($request['departure_time'])); ?>
                        </div>
                    </div>
                    
                    <div class="request-info">
                        <div class="request-user">
                            <i class="user-icon">👤</i> Demandeur: <?php echo isset($request['user']) ? htmlspecialchars($request['user']['name']) : 'Inconnu'; ?>
                        </div>
                        
                        <div class="request-route">
                            <div class="departure">
                                <i class="departure-icon">🚗</i> Départ souhaité: 
                                <strong><?php echo htmlspecialchars($request['departure_location']); ?></strong>
                                <span class="time"><?php echo date('H:i', strtotime($request['departure_time'])); ?></span>
                            </div>
                            <div class="arrival">
                                <i class="arrival-icon">🏁</i> Arrivée: 
                                <strong><?php echo htmlspecialchars($request['arrival_location']); ?></strong>
                            </div>
                        </div>
                        
                        <div class="request-passengers">
                            <i class="passengers-icon">👥</i> Nombre de passagers: <?php echo $request['passenger_count']; ?>
                        </div>
                        
                        <?php if ($request['is_return_trip']): ?>
                            <div class="return-trip">
                                <i class="return-icon">↩️</i> Trajet retour souhaité le <?php echo date('d/m/Y à H:i', strtotime($request['return_departure_time'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($request['notes'])): ?>
                            <div class="request-notes">
                                <i class="notes-icon">📝</i> Notes: <?php echo htmlspecialchars($request['notes']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="request-actions">
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $request['user_id']): ?>
                            <a href="index.php?page=ride_create&event_id=<?php echo $request['event_id']; ?>&for_request=<?php echo $request['id']; ?>" class="btn btn-primary">Proposer un trajet</a>
                        <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $request['user_id']): ?>
                            <a href="index.php?page=ride_request_cancel&id=<?php echo $request['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir annuler cette demande ?')">Annuler</a>
                        <?php endif; ?>
                        <a href="index.php?page=ride_search&event_id=<?php echo $request['event_id']; ?>" class="btn btn-outline">Voir les trajets disponibles</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div> 