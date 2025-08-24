<?php
/**
 * Page de gestion des rappels utilisateur
 */
$pageTitle = "Mes Rappels";

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour accéder à cette page";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Récupération des rappels de l'utilisateur
$reminders = loadJsonData(REMINDERS_FILE);
$userReminders = [];

foreach ($reminders['reminders'] as $index => $reminder) {
    if ($reminder['user_id'] == $_SESSION['user_id']) {
        // Récupération des détails de l'événement
        $event = getEventDetails($reminder['event_id']);
        if ($event) {
            $reminder['event'] = $event;
            $userReminders[] = $reminder;
        }
    }
}

// Traitement de la suppression d'un rappel
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $reminderId = cleanInput($_GET['id']);
    $reminderFound = false;
    
    foreach ($reminders['reminders'] as $index => $reminder) {
        if ($reminder['id'] == $reminderId && $reminder['user_id'] == $_SESSION['user_id']) {
            $reminderFound = true;
            
            // Suppression du rappel
            unset($reminders['reminders'][$index]);
            
            // Réindexation du tableau
            $reminders['reminders'] = array_values($reminders['reminders']);
            
            if (saveJsonData(REMINDERS_FILE, $reminders)) {
                $_SESSION['message'] = "Rappel supprimé avec succès";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Erreur lors de la suppression du rappel";
                $_SESSION['message_type'] = "danger";
            }
            
            break;
        }
    }
    
    if (!$reminderFound) {
        $_SESSION['message'] = "Rappel non trouvé";
        $_SESSION['message_type'] = "danger";
    }
    
    // Redirection pour éviter les soumissions multiples
    header('Location: index.php?page=reminders');
    exit;
}

// Regroupement des rappels par événement
$remindersByEvent = [];
foreach ($userReminders as $reminder) {
    $eventId = $reminder['event_id'];
    if (!isset($remindersByEvent[$eventId])) {
        $remindersByEvent[$eventId] = [
            'event' => $reminder['event'],
            'reminders' => []
        ];
    }
    $remindersByEvent[$eventId]['reminders'][] = $reminder;
}
?>

<div class="reminders-container">
    <div class="reminders-header">
        <h2>Gestion de mes rappels</h2>
    </div>
    
    <?php if (empty($userReminders)): ?>
        <div class="no-reminders">
            <p>Vous n'avez aucun rappel configuré.</p>
            <p>Vous pouvez créer des rappels depuis la page de détail d'un événement.</p>
            <a href="index.php?page=events" class="btn btn-primary">Voir les événements</a>
        </div>
    <?php else: ?>
        <div class="reminders-list">
            <?php foreach ($remindersByEvent as $eventId => $eventData): ?>
                <div class="event-reminders">
                    <h3>
                        <a href="index.php?page=event_detail&id=<?php echo $eventId; ?>">
                            <?php echo htmlspecialchars($eventData['event']['title']); ?>
                        </a>
                    </h3>
                    <div class="event-date">
                        <i class="calendar-icon">📅</i> 
                        <?php echo date('d/m/Y H:i', strtotime($eventData['event']['start_date'])); ?>
                    </div>
                    
                    <div class="reminder-items">
                        <?php foreach ($eventData['reminders'] as $reminder): ?>
                            <div class="reminder-item">
                                <div class="reminder-info">
                                    <div class="reminder-time">
                                        <strong>Rappel 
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
                                            ?> avant</strong>
                                    </div>
                                    <div class="reminder-date">
                                        <i class="bell-icon">🔔</i> Prévu le: <?php echo date('d/m/Y H:i', strtotime($reminder['reminder_date'])); ?>
                                    </div>
                                    <div class="reminder-status">
                                        Statut: 
                                        <?php if ($reminder['status'] == 'pending'): ?>
                                            <span class="status-pending">En attente</span>
                                        <?php elseif ($reminder['status'] == 'sent'): ?>
                                            <span class="status-sent">Envoyé le <?php echo date('d/m/Y H:i', strtotime($reminder['sent_at'])); ?></span>
                                        <?php elseif ($reminder['status'] == 'cancelled'): ?>
                                            <span class="status-cancelled">Annulé</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="reminder-actions">
                                    <?php if ($reminder['status'] == 'pending'): ?>
                                        <a href="index.php?page=reminders&action=delete&id=<?php echo $reminder['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce rappel ?')">Supprimer</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div class="reminders-info">
        <h3>À propos des rappels</h3>
        <p>Les rappels sont envoyés automatiquement par email avant l'événement, selon le délai que vous avez choisi.</p>
        <p>Vous pouvez configurer plusieurs rappels pour un même événement, à différents moments.</p>
        <p>Les rappels incluent des informations sur l'événement et vos trajets associés.</p>
    </div>
</div> 