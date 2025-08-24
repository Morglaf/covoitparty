<?php
/**
 * Page de liste des événements
 */
$pageTitle = "Événements";

// Récupération des événements
$events = loadJsonData(EVENTS_FILE);
$today = date('Y-m-d');

// Filtrage des événements à venir
$upcomingEvents = [];
foreach ($events['events'] as $event) {
    if ($event['start_date'] >= $today) {
        $upcomingEvents[] = $event;
    }
}

// Tri des événements par date (du plus proche au plus éloigné)
usort($upcomingEvents, function($a, $b) {
    return strtotime($a['start_date']) - strtotime($b['start_date']);
});
?>

<div class="events-container">
    <div class="events-header">
        <h2>Événements à venir</h2>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php?page=event_create" class="btn btn-primary">Créer un événement</a>
        <?php endif; ?>
    </div>
    
    <div class="events-filters">
        <form action="index.php" method="get" class="filter-form">
            <input type="hidden" name="page" value="events">
            
            <div class="form-group">
                <label for="search">Rechercher</label>
                <input type="text" id="search" name="search" placeholder="Nom ou lieu de l'événement" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="date_from">À partir de</label>
                <input type="date" id="date_from" name="date_from" value="<?php echo isset($_GET['date_from']) ? htmlspecialchars($_GET['date_from']) : date('Y-m-d'); ?>">
            </div>
            
            <div class="form-group">
                <label for="date_to">Jusqu'à</label>
                <input type="date" id="date_to" name="date_to" value="<?php echo isset($_GET['date_to']) ? htmlspecialchars($_GET['date_to']) : ''; ?>">
            </div>
            
            <div class="form-submit">
                <button type="submit" class="btn btn-secondary">Filtrer</button>
                <a href="index.php?page=events" class="btn btn-outline">Réinitialiser</a>
            </div>
        </form>
    </div>
    
    <?php if (empty($upcomingEvents)): ?>
        <div class="no-events">
            <p>Aucun événement à venir pour le moment.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <p>Pourquoi ne pas <a href="index.php?page=event_create">créer un événement</a> ?</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="events-list">
            <?php foreach ($upcomingEvents as $event): ?>
                <div class="event-card">
                    <div class="event-date">
                        <?php echo date('d/m/Y', strtotime($event['start_date'])); ?>
                        <?php if ($event['is_multi_day']): ?>
                            <span class="multi-day">Multi-jours</span>
                        <?php endif; ?>
                    </div>
                    
                    <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                    <p class="event-description"><?php echo htmlspecialchars(substr($event['description'], 0, 150)) . (strlen($event['description']) > 150 ? '...' : ''); ?></p>
                    
                    <div class="event-details">
                        <div class="event-location">
                            <i class="location-icon">📍</i> <?php echo htmlspecialchars($event['location']); ?>
                        </div>
                        <div class="event-time">
                            <i class="time-icon">🕒</i> <?php echo date('H:i', strtotime($event['start_date'])); ?>
                        </div>
                    </div>
                    
                    <div class="event-actions">
                        <a href="index.php?page=event_detail&id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">Voir détails</a>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="index.php?page=ride_search&event_id=<?php echo $event['id']; ?>" class="btn btn-secondary btn-sm">Trouver un trajet</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div> 