<?php
/**
 * Page de liste des trajets
 */
$pageTitle = "Trajets disponibles";

// Récupération des trajets
$rides = loadJsonData(RIDES_FILE);
$events = loadJsonData(EVENTS_FILE);

// Filtrage des trajets à venir
$upcomingRides = [];
$today = date('Y-m-d H:i:s');

foreach ($rides['rides'] as $ride) {
    if ($ride['departure_time'] >= $today) {
        // Récupération des détails de l'événement associé
        foreach ($events['events'] as $event) {
            if ($event['id'] == $ride['event_id']) {
                $ride['event'] = $event;
                break;
            }
        }
        
        // Récupération des détails du conducteur
        $ride['driver'] = getUserDetails($ride['driver_id']);
        
        $upcomingRides[] = $ride;
    }
}

// Tri des trajets par date (du plus proche au plus éloigné)
usort($upcomingRides, function($a, $b) {
    return strtotime($a['departure_time']) - strtotime($b['departure_time']);
});
?>

<div class="rides-container">
    <div class="rides-header">
        <h2>Trajets disponibles</h2>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php?page=ride_create" class="btn btn-primary">Proposer un trajet</a>
        <?php endif; ?>
    </div>
    
    <div class="rides-filters">
        <form action="index.php" method="get" class="filter-form">
            <input type="hidden" name="page" value="rides">
            
            <div class="form-group">
                <label for="search">Rechercher</label>
                <input type="text" id="search" name="search" placeholder="Lieu de départ ou d'arrivée" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="event_id">Événement</label>
                <select id="event_id" name="event_id">
                    <option value="">Tous les événements</option>
                    <?php foreach ($events['events'] as $event): ?>
                        <?php if (strtotime($event['start_date']) >= time()): ?>
                            <option value="<?php echo $event['id']; ?>" <?php echo isset($_GET['event_id']) && $_GET['event_id'] == $event['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($event['title']); ?> (<?php echo date('d/m/Y', strtotime($event['start_date'])); ?>)
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="date_from">À partir de</label>
                <input type="date" id="date_from" name="date_from" value="<?php echo isset($_GET['date_from']) ? htmlspecialchars($_GET['date_from']) : date('Y-m-d'); ?>">
            </div>
            
            <div class="form-group">
                <label for="available_seats">Places minimum</label>
                <input type="number" id="available_seats" name="available_seats" min="1" max="10" value="<?php echo isset($_GET['available_seats']) ? intval($_GET['available_seats']) : '1'; ?>">
            </div>
            
            <div class="form-submit">
                <button type="submit" class="btn btn-secondary">Filtrer</button>
                <a href="index.php?page=rides" class="btn btn-outline">Réinitialiser</a>
            </div>
        </form>
    </div>
    
    <?php if (empty($upcomingRides)): ?>
        <div class="no-rides">
            <p>Aucun trajet disponible pour le moment.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <p>Pourquoi ne pas <a href="index.php?page=ride_create">proposer un trajet</a> ?</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="rides-list">
            <?php foreach ($upcomingRides as $ride): ?>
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