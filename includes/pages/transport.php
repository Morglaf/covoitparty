<?php
/**
 * Page de transport - Combine les trajets et les demandes
 */
$pageTitle = "Transport";

// Récupération de l'onglet actif
$activeTab = isset($_GET['tab']) ? cleanInput($_GET['tab']) : 'rides';

// Récupération des trajets
$rides = loadJsonData(RIDES_FILE);
$upcomingRides = [];

// Récupération des demandes de trajet
$rideRequests = [];
$rideRequestsFile = 'data/ride_requests.json';
if (file_exists($rideRequestsFile)) {
    $rideRequests = json_decode(file_get_contents($rideRequestsFile), true);
}

// Récupération des événements pour lier les informations
$events = loadJsonData(EVENTS_FILE);
$eventsById = [];
foreach ($events['events'] as $event) {
    $eventsById[$event['id']] = $event;
}

// Filtrer les trajets à venir
foreach ($rides['rides'] as $ride) {
    if (strtotime($ride['departure_time']) >= time()) {
        $upcomingRides[] = $ride;
    }
}

// Trier les trajets par date (du plus proche au plus éloigné)
usort($upcomingRides, function($a, $b) {
    return strtotime($a['departure_time']) - strtotime($b['departure_time']);
});

// Récupérer seulement les demandes actives
$activeRequests = [];
if (isset($rideRequests['ride_requests'])) {
    foreach ($rideRequests['ride_requests'] as $request) {
        if ($request['status'] === 'active' && strtotime($request['departure_time']) >= time()) {
            $activeRequests[] = $request;
        }
    }
    
    // Trier les demandes par date
    usort($activeRequests, function($a, $b) {
        return strtotime($a['departure_time']) - strtotime($b['departure_time']);
    });
}
?>

<div class="transport-container">
    <div class="transport-header">
        <div class="transport-tabs">
            <a href="?page=transport&tab=rides" class="tab <?php echo $activeTab === 'rides' ? 'active' : ''; ?>">Trajets disponibles</a>
            <a href="?page=transport&tab=requests" class="tab <?php echo $activeTab === 'requests' ? 'active' : ''; ?>">Demandes de trajet</a>
        </div>
        <div class="transport-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="index.php?page=ride_create" class="btn btn-primary">Proposer un trajet</a>
                <a href="index.php?page=ride_request" class="btn btn-secondary">Demander un trajet</a>
                <a href="index.php?page=ride_search" class="btn btn-outline">Rechercher un trajet</a>
            <?php else: ?>
                <a href="index.php?page=login" class="btn btn-primary">Se connecter pour participer</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="transport-content">
        <?php if ($activeTab === 'rides'): ?>
            <!-- Contenu de l'onglet Trajets -->
            <div class="rides-container">
                <?php if (empty($upcomingRides)): ?>
                    <div class="no-data">
                        <p>Aucun trajet disponible pour le moment.</p>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <p>Soyez le premier à <a href="index.php?page=ride_create">proposer un trajet</a>.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="rides-list">
                        <?php foreach ($upcomingRides as $ride): ?>
                            <?php
                            // Récupération des informations sur l'événement associé
                            $event = isset($eventsById[$ride['event_id']]) ? $eventsById[$ride['event_id']] : null;
                            
                            // Récupération du conducteur
                            $driver = getUserDetails($ride['driver_id']);
                            ?>
                            <div class="ride-card">
                                <div class="ride-info">
                                    <?php if ($event): ?>
                                        <div class="ride-event">
                                            <a href="index.php?page=event_detail&id=<?php echo $event['id']; ?>">
                                                <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <div class="ride-date">
                                        <i class="calendar-icon">📅</i> 
                                        <?php echo date('d/m/Y', strtotime($ride['departure_time'])); ?>
                                    </div>
                                    <div class="ride-driver">
                                        <i class="driver-icon">👤</i> Conducteur: <?php echo $driver ? htmlspecialchars($driver['name']) : 'Inconnu'; ?>
                                    </div>
                                    <div class="ride-route">
                                        <div class="departure">
                                            <i class="departure-icon">🚗</i> Départ: <?php echo htmlspecialchars($ride['departure_location']); ?>
                                            <span class="time"><?php echo date('H:i', strtotime($ride['departure_time'])); ?></span>
                                        </div>
                                        <div class="arrival">
                                            <i class="arrival-icon">🏁</i> Arrivée: <?php echo htmlspecialchars($ride['arrival_location']); ?>
                                        </div>
                                    </div>
                                    <div class="ride-seats">
                                        <i class="seats-icon">💺</i> Places disponibles: <?php echo $ride['available_seats']; ?>/<?php echo $ride['total_seats']; ?>
                                    </div>
                                    <?php if ($ride['is_return_trip']): ?>
                                        <div class="return-trip">
                                            <i class="return-icon">↩️</i> Trajet retour disponible: <?php echo date('d/m/Y H:i', strtotime($ride['return_departure_time'])); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($ride['notes'])): ?>
                                        <div class="ride-notes">
                                            <i class="notes-icon">📝</i> Notes: <?php echo htmlspecialchars($ride['notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ride-actions">
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $ride['driver_id'] && $ride['available_seats'] > 0): ?>
                                        <a href="index.php?page=ride_join&id=<?php echo $ride['id']; ?>" class="btn btn-primary btn-sm">Réserver</a>
                                    <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $ride['driver_id']): ?>
                                        <a href="index.php?page=ride_edit&id=<?php echo $ride['id']; ?>" class="btn btn-secondary btn-sm">Modifier</a>
                                    <?php endif; ?>
                                    <a href="index.php?page=ride_detail&id=<?php echo $ride['id']; ?>" class="btn btn-outline btn-sm">Détails</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Contenu de l'onglet Demandes -->
            <div class="ride-requests-container">
                <?php if (empty($activeRequests)): ?>
                    <div class="no-data">
                        <p>Aucune demande de trajet active pour le moment.</p>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <p>Vous pouvez <a href="index.php?page=ride_request">publier une demande de trajet</a>.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="ride-requests-list">
                        <?php foreach ($activeRequests as $request): ?>
                            <?php
                            // Récupération des informations sur l'événement associé
                            $event = isset($eventsById[$request['event_id']]) ? $eventsById[$request['event_id']] : null;
                            
                            // Récupération de l'utilisateur
                            $user = getUserDetails($request['user_id']);
                            ?>
                            <div class="ride-request-card">
                                <div class="request-info">
                                    <?php if ($event): ?>
                                        <div class="request-event">
                                            <a href="index.php?page=event_detail&id=<?php echo $event['id']; ?>">
                                                <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <div class="request-date">
                                        <i class="calendar-icon">📅</i> 
                                        <?php echo date('d/m/Y', strtotime($request['departure_time'])); ?>
                                    </div>
                                    <div class="request-user">
                                        <i class="user-icon">👤</i> Demandé par: <?php echo $user ? htmlspecialchars($user['name']) : 'Inconnu'; ?>
                                    </div>
                                    <div class="request-route">
                                        <div class="departure">
                                            <i class="departure-icon">🚗</i> Départ: <?php echo htmlspecialchars($request['departure_location']); ?>
                                            <span class="time"><?php echo date('H:i', strtotime($request['departure_time'])); ?></span>
                                        </div>
                                        <div class="arrival">
                                            <i class="arrival-icon">🏁</i> Arrivée: <?php echo htmlspecialchars($request['arrival_location']); ?>
                                        </div>
                                    </div>
                                    <div class="request-passengers">
                                        <i class="passengers-icon">👥</i> Passagers: <?php echo $request['passenger_count']; ?>
                                    </div>
                                    <?php if ($request['is_return_trip']): ?>
                                        <div class="return-trip">
                                            <i class="return-icon">↩️</i> Trajet retour demandé: <?php echo date('d/m/Y H:i', strtotime($request['return_departure_time'])); ?>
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
                                        <a href="index.php?page=ride_create&event_id=<?php echo $request['event_id']; ?>" class="btn btn-primary btn-sm">Proposer un trajet</a>
                                    <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $request['user_id']): ?>
                                        <a href="index.php?page=ride_request_cancel&id=<?php echo $request['id']; ?>" class="btn btn-danger btn-sm">Annuler</a>
                                    <?php endif; ?>
                                    <a href="index.php?page=event_detail&id=<?php echo $request['event_id']; ?>" class="btn btn-outline btn-sm">Voir l'événement</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div> 