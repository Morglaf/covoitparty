<?php
/**
 * Page de détail d'un événement
 */

// Récupération de l'ID de l'événement
$eventId = isset($_GET['id']) ? cleanInput($_GET['id']) : null;

if (!$eventId) {
    // Redirection vers la liste des événements si aucun ID n'est fourni
    $_SESSION['message'] = "Aucun événement spécifié";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=events');
    exit;
}

// Récupération des détails de l'événement
$event = getEventDetails($eventId);

if (!$event) {
    // Redirection si l'événement n'existe pas
    $_SESSION['message'] = "Événement non trouvé";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=events');
    exit;
}

// Récupération des trajets associés à cet événement
$rides = loadJsonData(RIDES_FILE);
$eventRides = [];

foreach ($rides['rides'] as $ride) {
    if ($ride['event_id'] == $eventId) {
        $eventRides[] = $ride;
    }
}

// Récupération de l'organisateur
$organizer = getUserDetails($event['organizer_id']);

// Définition du titre de la page
$pageTitle = $event['title'];
?>

<div class="event-detail">
    <div class="event-header">
        <div class="event-title">
            <h2><?php echo htmlspecialchars(cleanAccents($event['title'])); ?></h2>
            <div class="event-date-location">
                <div class="event-date">
                    <i class="calendar-icon">📅</i> 
                    <?php echo date('d/m/Y', strtotime($event['start_date'])); ?>
                    <?php if ($event['is_multi_day']): ?>
                        - <?php echo date('d/m/Y', strtotime($event['end_date'])); ?>
                        <span class="multi-day">Multi-jours</span>
                    <?php endif; ?>
                </div>
                <div class="event-time">
                    <i class="time-icon">🕒</i> 
                    <?php echo date('H:i', strtotime($event['start_date'])); ?>
                    <?php if ($event['is_multi_day']): ?>
                        - <?php echo date('H:i', strtotime($event['end_date'])); ?>
                    <?php endif; ?>
                </div>
                <div class="event-location">
                    <i class="location-icon">📍</i> 
                    <?php echo htmlspecialchars(cleanAccents($event['location'])); ?>
                </div>
            </div>
        </div>
        
        <div class="event-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_id'] == $event['organizer_id']): ?>
                    <a href="index.php?page=event_edit&id=<?php echo $event['id']; ?>" class="btn btn-primary">Modifier</a>
                <?php endif; ?>
                <a href="index.php?page=ride_create&event_id=<?php echo $event['id']; ?>" class="btn btn-secondary">Proposer un trajet</a>
                <a href="index.php?page=ride_search&event_id=<?php echo $event['id']; ?>" class="btn btn-outline">Rechercher un trajet</a>
                <a href="index.php?page=ride_request&event_id=<?php echo $event['id']; ?>" class="btn btn-outline">Demander un trajet</a>
            <?php else: ?>
                <a href="index.php?page=login" class="btn btn-primary">Se connecter pour participer</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="event-content">
        <div class="event-description">
            <h3>Description</h3>
            <div class="description-text">
                <?php echo nl2br(htmlspecialchars(cleanAccents($event['description']))); ?>
            </div>
            
            <div class="event-organizer">
                <h3>Organisateur</h3>
                <p><?php echo $organizer ? htmlspecialchars($organizer['name']) : 'Inconnu'; ?></p>
            </div>

            <div class="event-share">
                <h3>Partager cet événement</h3>
                <div class="share-link">
                    <i class="share-icon">🔗</i> 
                    <span>Lien: </span>
                    <input type="text" id="share-link" readonly value="<?php echo getEventShareUrl($event['id']); ?>" />
                    <button class="btn btn-sm" onclick="copyShareLink()">Copier</button>
                </div>
                <div class="social-share">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(getEventShareUrl($event['id'])); ?>" target="_blank" class="social-share-btn facebook-share" title="Partager sur Facebook">
                        <i class="facebook-icon">f</i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode('Rejoignez-moi à ' . cleanAccents($event['title'])); ?>&url=<?php echo urlencode(getEventShareUrl($event['id'])); ?>" target="_blank" class="social-share-btn twitter-share" title="Partager sur Twitter">
                        <i class="twitter-icon">t</i>
                    </a>
                    <a href="https://wa.me/?text=<?php echo urlencode('Rejoignez-moi à ' . cleanAccents($event['title']) . ': ' . getEventShareUrl($event['id'])); ?>" target="_blank" class="social-share-btn whatsapp-share" title="Partager sur WhatsApp">
                        <i class="whatsapp-icon">w</i>
                    </a>
                    <a href="mailto:?subject=<?php echo urlencode('Invitation: ' . cleanAccents($event['title'])); ?>&body=<?php echo urlencode('Bonjour,\n\nJe vous invite à participer à cet événement: ' . cleanAccents($event['title']) . '.\n\nPlus d\'informations: ' . getEventShareUrl($event['id'])); ?>" class="social-share-btn email-share" title="Partager par e-mail">
                        <i class="email-icon">@</i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="event-sidebar">
            <div class="event-map">
                <h3>Lieu</h3>
                <div class="map-placeholder">
                    <?php
                    // Utiliser les coordonnées si disponibles, sinon encoder le lieu pour la recherche
                    if (!empty($event['location_lat']) && !empty($event['location_lon'])) {
                        $mapSrc = "https://www.openstreetmap.org/export/embed.html?bbox=" . 
                            ($event['location_lon'] - 0.005) . "," . 
                            ($event['location_lat'] - 0.005) . "," . 
                            ($event['location_lon'] + 0.005) . "," . 
                            ($event['location_lat'] + 0.005) . 
                            "&amp;layer=mapnik&amp;marker=" . $event['location_lat'] . "," . $event['location_lon'];
                    } else {
                        // Si pas de coordonnées, utiliser le nom du lieu (moins précis)
                        $encodedLocation = urlencode(cleanAccents($event['location']));
                        $mapSrc = "https://www.openstreetmap.org/export/embed.html?bbox=-10,35,10,55&amp;layer=mapnik&amp;query=" . $encodedLocation;
                    }
                    ?>
                    <iframe class="osm-map" src="<?php echo $mapSrc; ?>" frameborder="0" allowfullscreen="true"></iframe>
                    <p class="map-text">Carte de <?php echo htmlspecialchars(cleanAccents($event['location'])); ?></p>
                </div>
                <div class="map-link">
                    <?php if (!empty($event['location_lat']) && !empty($event['location_lon'])): ?>
                        <a href="https://www.openstreetmap.org/?mlat=<?php echo $event['location_lat']; ?>&amp;mlon=<?php echo $event['location_lon']; ?>#map=15/<?php echo $event['location_lat']; ?>/<?php echo $event['location_lon']; ?>" target="_blank" class="link-arrow">Voir sur OpenStreetMap</a>
                    <?php else: ?>
                        <a href="https://www.openstreetmap.org/search?query=<?php echo urlencode(cleanAccents($event['location'])); ?>" target="_blank" class="link-arrow">Voir sur OpenStreetMap</a>
                    <?php endif; ?>
                </div>
                <div class="map-link">
                    <?php if (!empty($event['location_lat']) && !empty($event['location_lon'])): ?>
                        <a href="https://www.openstreetmap.org/?mlat=<?php echo $event['location_lat']; ?>&amp;mlon=<?php echo $event['location_lon']; ?>#map=15/<?php echo $event['location_lat']; ?>/<?php echo $event['location_lon']; ?>" target="_blank" class="link-arrow">Voir sur OpenStreetMap</a>
                    <?php else: ?>
                        <a href="https://www.openstreetmap.org/search?query=<?php echo urlencode(cleanAccents($event['location'])); ?>" target="_blank" class="link-arrow">Voir sur OpenStreetMap</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="event-reminder">
                    <h3>Rappels</h3>
                    <form action="index.php?page=reminder_create" method="post" class="reminder-form">
                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                        
                        <div class="form-group">
                            <label for="reminder_time">Me rappeler</label>
                            <select id="reminder_time" name="reminder_time" class="form-control">
                                <option value="1">1 heure avant</option>
                                <option value="3">3 heures avant</option>
                                <option value="12">12 heures avant</option>
                                <option value="24" selected>24 heures avant</option>
                                <option value="48">2 jours avant</option>
                                <option value="168">1 semaine avant</option>
                            </select>
                        </div>
                        
                        <div class="form-submit">
                            <button type="submit" class="btn btn-primary btn-sm">Créer un rappel</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="event-rides">
        <h3>Trajets disponibles</h3>
        
        <?php if (empty($eventRides)): ?>
            <div class="no-rides">
                <p>Aucun trajet disponible pour cet événement pour le moment.</p>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <p>Soyez le premier à <a href="index.php?page=ride_create&event_id=<?php echo $event['id']; ?>">proposer un trajet</a>.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="rides-list">
                <?php foreach ($eventRides as $ride): ?>
                    <?php
                    // Récupération du conducteur
                    $driver = getUserDetails($ride['driver_id']);
                    ?>
                    <div class="ride-card">
                        <div class="ride-info">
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
</div>

<script>
function copyShareLink() {
    const shareLink = document.getElementById('share-link');
    shareLink.select();
    document.execCommand('copy');
    
    // Afficher un message temporaire de confirmation
    const button = document.querySelector('.event-share button');
    const originalText = button.textContent;
    button.textContent = 'Copié !';
    button.classList.add('copied');
    
    setTimeout(function() {
        button.textContent = originalText;
        button.classList.remove('copied');
    }, 2000);
}
</script> 