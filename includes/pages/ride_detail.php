<?php
/**
 * Page de détail d'un trajet
 */

// Récupération de l'ID du trajet
$rideId = isset($_GET['id']) ? cleanInput($_GET['id']) : null;

if (!$rideId) {
    // Redirection vers la liste des trajets si aucun ID n'est fourni
    $_SESSION['message'] = "Aucun trajet spécifié";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=rides');
    exit;
}

// Récupération des détails du trajet
$rides = loadJsonData(RIDES_FILE);
$ride = null;

foreach ($rides['rides'] as $r) {
    if ($r['id'] == $rideId) {
        $ride = $r;
        break;
    }
}

if (!$ride) {
    // Redirection si le trajet n'existe pas
    $_SESSION['message'] = "Trajet non trouvé";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=rides');
    exit;
}

// Récupération des détails de l'événement associé
$event = getEventDetails($ride['event_id']);

// Récupération des détails du conducteur
$driver = getUserDetails($ride['driver_id']);

// Récupération des détails des passagers
$passengers = [];
foreach ($ride['passenger_ids'] as $passengerId) {
    $passenger = getUserDetails($passengerId);
    if ($passenger) {
        $passengers[] = $passenger;
    }
}

// Définition du titre de la page
$pageTitle = "Détail du trajet";
?>

<div class="ride-detail">
    <div class="ride-header">
        <div class="ride-title">
            <h2>Trajet pour l'événement</h2>
            <h3>
                <a href="index.php?page=event_detail&id=<?php echo $ride['event_id']; ?>">
                    <?php echo isset($event) ? htmlspecialchars($event['title']) : 'Événement inconnu'; ?>
                </a>
            </h3>
            <div class="event-date">
                <?php echo isset($event) ? date('d/m/Y', strtotime($event['start_date'])) : ''; ?>
            </div>
        </div>
        
        <div class="ride-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_id'] != $ride['driver_id'] && !in_array($_SESSION['user_id'], $ride['passenger_ids']) && $ride['available_seats'] > 0): ?>
                    <a href="index.php?page=ride_join&id=<?php echo $ride['id']; ?>" class="btn btn-primary">Réserver</a>
                <?php elseif ($_SESSION['user_id'] == $ride['driver_id']): ?>
                    <a href="index.php?page=ride_edit&id=<?php echo $ride['id']; ?>" class="btn btn-secondary">Modifier</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="index.php?page=login" class="btn btn-primary">Se connecter pour réserver</a>
            <?php endif; ?>
            <a href="index.php?page=ride_search<?php echo isset($event) ? '&event_id=' . $event['id'] : ''; ?>" class="btn btn-outline">Retour aux trajets</a>
        </div>
    </div>
    
    <div class="ride-content">
        <div class="ride-info-detailed">
            <div class="driver-info">
                <h3>Conducteur</h3>
                <div class="driver-card">
                    <div class="driver-icon">👤</div>
                    <div class="driver-name"><?php echo isset($driver) ? htmlspecialchars($driver['name']) : 'Inconnu'; ?></div>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $ride['driver_id']): ?>
                        <div class="driver-contact">
                            <?php if (isset($driver['email'])): ?>
                                <div><i class="email-icon">✉️</i> <?php echo htmlspecialchars($driver['email']); ?></div>
                            <?php endif; ?>
                            <?php if (isset($driver['phone'])): ?>
                                <div><i class="phone-icon">📞</i> <?php echo htmlspecialchars($driver['phone']); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="route-info">
                <h3>Itinéraire</h3>
                <div class="route-details">
                    <div class="departure-detail">
                        <div class="icon">🚗</div>
                        <div class="info">
                            <h4>Départ</h4>
                            <div class="location"><?php echo htmlspecialchars($ride['departure_location']); ?></div>
                            <div class="time"><?php echo date('d/m/Y H:i', strtotime($ride['departure_time'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="route-line"></div>
                    
                    <div class="arrival-detail">
                        <div class="icon">🏁</div>
                        <div class="info">
                            <h4>Arrivée</h4>
                            <div class="location"><?php echo htmlspecialchars($ride['arrival_location']); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($ride['is_return_trip']): ?>
                <div class="return-info">
                    <h3>Trajet retour</h3>
                    <div class="return-details">
                        <div class="icon">↩️</div>
                        <div class="info">
                            <div class="time">Départ le <?php echo date('d/m/Y à H:i', strtotime($ride['return_departure_time'])); ?></div>
                            <div class="location">Depuis <?php echo htmlspecialchars($ride['arrival_location']); ?> vers <?php echo htmlspecialchars($ride['departure_location']); ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="seats-info">
                <h3>Places</h3>
                <div class="seats-details">
                    <div class="total-seats">
                        <div class="icon">💺</div>
                        <div class="info">
                            <div class="count"><?php echo $ride['total_seats']; ?> places au total</div>
                            <div class="available"><?php echo $ride['available_seats']; ?> places disponibles</div>
                        </div>
                    </div>
                    
                    <?php if (!empty($passengers)): ?>
                        <div class="passengers-list">
                            <h4>Passagers</h4>
                            <ul>
                                <?php foreach ($passengers as $passenger): ?>
                                    <li><?php echo htmlspecialchars($passenger['name']); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($ride['notes'])): ?>
                <div class="notes-info">
                    <h3>Notes additionnelles</h3>
                    <div class="notes-text">
                        <?php echo nl2br(htmlspecialchars($ride['notes'])); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="ride-sidebar">
            <div class="event-info-box">
                <h3>À propos de l'événement</h3>
                <?php if (isset($event)): ?>
                    <div class="event-summary">
                        <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                        <div class="event-location">
                            <i class="location-icon">📍</i> <?php echo htmlspecialchars($event['location']); ?>
                        </div>
                        <div class="event-time">
                            <i class="time-icon">🕒</i> <?php echo date('d/m/Y H:i', strtotime($event['start_date'])); ?>
                        </div>
                        <a href="index.php?page=event_detail&id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline">Voir l'événement</a>
                    </div>
                <?php else: ?>
                    <p>Informations sur l'événement non disponibles.</p>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $ride['driver_id'] && in_array($_SESSION['user_id'], $ride['passenger_ids'])): ?>
                <div class="reservation-status">
                    <h3>Votre réservation</h3>
                    <div class="status-confirmed">
                        <i class="check-icon">✅</i> Vous avez réservé une place pour ce trajet
                    </div>
                    <a href="index.php?page=ride_cancel&id=<?php echo $ride['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir annuler votre réservation ?')">Annuler ma réservation</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div> 