<?php
/**
 * Page d'accueil
 */
$pageTitle = "Accueil";
?>

<div class="hero">
    <div class="hero-content">
        <h1>Bienvenue sur CovoitParty</h1>
        <p>La plateforme de covoiturage pour tous vos événements</p>
        <div class="hero-buttons">
            <a href="index.php?page=events" class="btn btn-primary">Trouver un événement</a>
            <a href="index.php?page=trajets" class="btn btn-secondary">Proposer un trajet</a>
        </div>
    </div>
</div>

<div class="features">
    <div class="feature">
        <div class="feature-icon">🚗</div>
        <h3>Covoiturage pour événements</h3>
        <p>Trouvez facilement des covoiturages pour vos événements, qu'ils durent un jour ou plusieurs.</p>
    </div>
    <div class="feature">
        <div class="feature-icon">📍</div>
        <h3>Trajets multiples</h3>
        <p>Proposez ou recherchez des trajets selon vos besoins, avec des départs de différents lieux.</p>
    </div>
    <div class="feature">
        <div class="feature-icon">🔔</div>
        <h3>Rappels automatiques</h3>
        <p>Recevez des rappels automatiques avant vos événements pour ne rien oublier.</p>
    </div>
</div>

<div class="cta-section">
    <h2>Comment ça marche ?</h2>
    <div class="steps">
        <div class="step">
            <div class="step-number">1</div>
            <h3>Inscrivez-vous</h3>
            <p>Créez votre compte gratuitement en quelques clics.</p>
        </div>
        <div class="step">
            <div class="step-number">2</div>
            <h3>Trouvez un événement</h3>
            <p>Recherchez parmi les événements disponibles ou créez le vôtre.</p>
        </div>
        <div class="step">
            <div class="step-number">3</div>
            <h3>Proposez ou trouvez un trajet</h3>
            <p>Proposez des places dans votre véhicule ou trouvez un conducteur qui passe près de chez vous.</p>
        </div>
    </div>
    <a href="index.php?page=register" class="btn btn-large">S'inscrire maintenant</a>
</div>

<div class="recent-events">
    <h2>Événements à venir</h2>
    <div class="events-grid">
        <?php
        // Récupération des événements récents
        $events = loadJsonData(EVENTS_FILE);
        $today = date('Y-m-d');
        $recentEvents = [];
        
        foreach ($events['events'] as $event) {
            if ($event['start_date'] >= $today) {
                $recentEvents[] = $event;
                if (count($recentEvents) >= 3) {
                    break;
                }
            }
        }
        
        if (empty($recentEvents)) {
            echo '<p>Aucun événement à venir pour le moment.</p>';
        } else {
            foreach ($recentEvents as $event) {
                ?>
                <div class="event-card">
                    <div class="event-date"><?php echo date('d/m/Y', strtotime($event['start_date'])); ?></div>
                    <h3><?php echo $event['title']; ?></h3>
                    <p><?php echo substr($event['description'], 0, 100) . '...'; ?></p>
                    <div class="event-location"><?php echo $event['location']; ?></div>
                    <a href="index.php?page=event_detail&id=<?php echo $event['id']; ?>" class="btn btn-sm">Voir détails</a>
                </div>
                <?php
            }
        }
        ?>
    </div>
    <div class="view-all">
        <a href="index.php?page=events" class="link-arrow">Voir tous les événements</a>
    </div>
</div> 