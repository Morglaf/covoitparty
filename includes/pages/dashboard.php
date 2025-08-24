<?php
/**
 * Page de tableau de bord utilisateur
 */
$pageTitle = "Mon tableau de bord";

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour accéder à cette page";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Récupération des informations de l'utilisateur
$user = getUserDetails($_SESSION['user_id']);

// Récupération des événements à venir auxquels l'utilisateur participe
$events = loadJsonData(EVENTS_FILE);
$rides = loadJsonData(RIDES_FILE);
$reminders = loadJsonData(REMINDERS_FILE);

$userEvents = [];
$userRides = [];
$userReminders = [];
$today = date('Y-m-d H:i:s');

// Événements organisés par l'utilisateur
foreach ($events['events'] as $event) {
    if ($event['organizer_id'] == $_SESSION['user_id'] && $event['start_date'] >= $today) {
        $event['role'] = 'organizer';
        $userEvents[] = $event;
    }
}

// Trajets et événements associés
foreach ($rides['rides'] as $ride) {
    // Trajets où l'utilisateur est conducteur
    if ($ride['driver_id'] == $_SESSION['user_id'] && $ride['departure_time'] >= $today) {
        $ride['role'] = 'driver';
        $userRides[] = $ride;
        
        // Ajouter l'événement associé s'il n'est pas déjà dans la liste
        $eventFound = false;
        foreach ($userEvents as $event) {
            if ($event['id'] == $ride['event_id']) {
                $eventFound = true;
                break;
            }
        }
        
        if (!$eventFound) {
            foreach ($events['events'] as $event) {
                if ($event['id'] == $ride['event_id']) {
                    $event['role'] = 'participant';
                    $userEvents[] = $event;
                    break;
                }
            }
        }
    }
    
    // Trajets où l'utilisateur est passager
    if (in_array($_SESSION['user_id'], $ride['passenger_ids']) && $ride['departure_time'] >= $today) {
        $ride['role'] = 'passenger';
        $userRides[] = $ride;
        
        // Ajouter l'événement associé s'il n'est pas déjà dans la liste
        $eventFound = false;
        foreach ($userEvents as $event) {
            if ($event['id'] == $ride['event_id']) {
                $eventFound = true;
                break;
            }
        }
        
        if (!$eventFound) {
            foreach ($events['events'] as $event) {
                if ($event['id'] == $ride['event_id']) {
                    $event['role'] = 'participant';
                    $userEvents[] = $event;
                    break;
                }
            }
        }
    }
}

// Rappels de l'utilisateur
foreach ($reminders['reminders'] as $reminder) {
    if ($reminder['user_id'] == $_SESSION['user_id'] && $reminder['status'] == 'pending') {
        $userReminders[] = $reminder;
    }
}

// Tri des événements par date
usort($userEvents, function($a, $b) {
    return strtotime($a['start_date']) - strtotime($b['start_date']);
});

// Tri des trajets par date
usort($userRides, function($a, $b) {
    return strtotime($a['departure_time']) - strtotime($b['departure_time']);
});

// Ajout des détails des événements aux trajets
foreach ($userRides as &$ride) {
    foreach ($events['events'] as $event) {
        if ($event['id'] == $ride['event_id']) {
            $ride['event'] = $event;
            break;
        }
    }
}

// Ajout des détails des conducteurs aux trajets
foreach ($userRides as &$ride) {
    if ($ride['role'] == 'passenger') {
        $ride['driver'] = getUserDetails($ride['driver_id']);
    }
}

// Ajout des détails des événements aux rappels
foreach ($userReminders as &$reminder) {
    foreach ($events['events'] as $event) {
        if ($event['id'] == $reminder['event_id']) {
            $reminder['event'] = $event;
            break;
        }
    }
}
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h2>Bienvenue, <?php echo htmlspecialchars($user['name']); ?></h2>
    </div>
    
    <div class="dashboard-content">
        <div class="dashboard-section">
            <h3>Mes prochains événements</h3>
            <?php if (empty($userEvents)): ?>
                <p class="no-data">Vous n'avez aucun événement à venir.</p>
                <a href="index.php?page=events" class="btn btn-primary">Découvrir des événements</a>
            <?php else: ?>
                <div class="events-list">
                    <?php foreach (array_slice($userEvents, 0, 3) as $event): ?>
                        <div class="event-card">
                            <div class="event-date">
                                <?php echo date('d/m/Y', strtotime($event['start_date'])); ?>
                                <?php if ($event['is_multi_day']): ?>
                                    <span class="multi-day">Multi-jours</span>
                                <?php endif; ?>
                            </div>
                            
                            <h4><a href="index.php?page=event_detail&id=<?php echo $event['id']; ?>"><?php echo htmlspecialchars($event['title']); ?></a></h4>
                            
                            <div class="event-details">
                                <div class="event-location">
                                    <i class="location-icon">📍</i> <?php echo htmlspecialchars($event['location']); ?>
                                </div>
                                <div class="event-time">
                                    <i class="time-icon">🕒</i> <?php echo date('H:i', strtotime($event['start_date'])); ?>
                                </div>
                            </div>
                            
                            <div class="event-role">
                                <?php if ($event['role'] == 'organizer'): ?>
                                    <span class="role-badge role-organizer">Organisateur</span>
                                <?php else: ?>
                                    <span class="role-badge role-participant">Participant</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($userEvents) > 3): ?>
                    <div class="view-all">
                        <a href="index.php?page=events" class="link-arrow">Voir tous mes événements</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-section">
            <h3>Mes trajets</h3>
            <?php if (empty($userRides)): ?>
                <p class="no-data">Vous n'avez aucun trajet prévu.</p>
                <a href="index.php?page=transport" class="btn btn-primary">Trouver un trajet</a>
            <?php else: ?>
                <div class="rides-list">
                    <?php foreach (array_slice($userRides, 0, 3) as $ride): ?>
                        <div class="ride-card">
                            <div class="ride-event">
                                <h4>
                                    <a href="index.php?page=event_detail&id=<?php echo $ride['event_id']; ?>">
                                        <?php echo isset($ride['event']) ? htmlspecialchars($ride['event']['title']) : 'Événement inconnu'; ?>
                                    </a>
                                </h4>
                                <div class="ride-date">
                                    <?php echo date('d/m/Y', strtotime($ride['departure_time'])); ?>
                                </div>
                            </div>
                            
                            <div class="ride-info">
                                <?php if ($ride['role'] == 'passenger'): ?>
                                    <div class="ride-driver">
                                        <i class="driver-icon">👤</i> Conducteur: <?php echo isset($ride['driver']) ? htmlspecialchars($ride['driver']['name']) : 'Inconnu'; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="ride-driver">
                                        <i class="driver-icon">🚗</i> Vous êtes le conducteur
                                    </div>
                                <?php endif; ?>
                                
                                <div class="ride-route">
                                    <div class="departure">
                                        <i class="departure-icon">🚗</i> Départ: 
                                        <?php echo htmlspecialchars($ride['departure_location']); ?>
                                        <span class="time"><?php echo date('H:i', strtotime($ride['departure_time'])); ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="ride-actions">
                                <a href="index.php?page=ride_detail&id=<?php echo $ride['id']; ?>" class="btn btn-outline btn-sm">Détails</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($userRides) > 3): ?>
                    <div class="view-all">
                        <a href="index.php?page=transport" class="link-arrow">Voir tous mes trajets</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-section">
            <h3>Mes rappels</h3>
            <?php if (empty($userReminders)): ?>
                <p class="no-data">Vous n'avez aucun rappel configuré.</p>
                <a href="index.php?page=reminders" class="btn btn-primary">Gérer mes rappels</a>
            <?php else: ?>
                <div class="reminders-list">
                    <?php foreach (array_slice($userReminders, 0, 3) as $reminder): ?>
                        <div class="reminder-item">
                            <div class="reminder-event">
                                <h4>
                                    <a href="index.php?page=event_detail&id=<?php echo $reminder['event_id']; ?>">
                                        <?php echo isset($reminder['event']) ? htmlspecialchars($reminder['event']['title']) : 'Événement inconnu'; ?>
                                    </a>
                                </h4>
                            </div>
                            
                            <div class="reminder-info">
                                <div class="reminder-time">
                                    <i class="bell-icon">🔔</i> Rappel 
                                    <?php 
                                    if ($reminder['reminder_time'] < 24) {
                                        echo $reminder['reminder_time'] . " heure" . ($reminder['reminder_time'] > 1 ? "s" : "");
                                    } else {
                                        $days = floor($reminder['reminder_time'] / 24);
                                        $hours = $reminder['reminder_time'] % 24;
                                        echo $days . " jour" . ($days > 1 ? "s" : "");
                                        if ($hours > 0) {
                                            echo " et " . $hours . " heure" . ($hours > 1 ? "s" : "");
                                        }
                                    }
                                    ?> avant l'événement
                                </div>
                                <div class="reminder-date">
                                    Prévu le: <?php echo date('d/m/Y H:i', strtotime($reminder['reminder_date'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="view-all">
                    <a href="index.php?page=reminders" class="link-arrow">Gérer tous mes rappels</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="dashboard-actions">
        <div class="action-buttons">
            <a href="index.php?page=event_create" class="btn btn-primary">Créer un événement</a>
            <a href="index.php?page=ride_create" class="btn btn-secondary">Proposer un trajet</a>
            <a href="index.php?page=ride_request" class="btn btn-secondary">Demander un trajet</a>
            <a href="index.php?page=ride_requests" class="btn btn-outline">Voir les demandes</a>
            <a href="index.php?page=profile" class="btn btn-outline">Modifier mon profil</a>
        </div>
    </div>
</div> 