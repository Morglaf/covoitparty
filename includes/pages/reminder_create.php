<?php
/**
 * Page de création d'un rappel pour un événement
 */

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour créer un rappel";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Vérification de la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['message'] = "Méthode non autorisée";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php');
    exit;
}

// Récupération des données du formulaire
$eventId = cleanInput($_POST['event_id'] ?? '');
$reminderTime = intval($_POST['reminder_time'] ?? 24);

// Validation des données
$errors = [];

if (empty($eventId)) {
    $errors[] = "L'ID de l'événement est obligatoire";
}

if ($reminderTime <= 0) {
    $errors[] = "Le délai de rappel doit être supérieur à 0";
}

// Vérification que l'événement existe
$event = getEventDetails($eventId);
if (!$event) {
    $errors[] = "Événement non trouvé";
}

// Vérification que le rappel n'existe pas déjà
if (empty($errors)) {
    $reminders = loadJsonData(REMINDERS_FILE);
    foreach ($reminders['reminders'] as $reminder) {
        if ($reminder['event_id'] == $eventId && 
            $reminder['user_id'] == $_SESSION['user_id'] && 
            $reminder['reminder_time'] == $reminderTime &&
            $reminder['status'] == 'pending') {
            $errors[] = "Un rappel similaire existe déjà pour cet événement";
            break;
        }
    }
}

// Si pas d'erreurs, création du rappel
if (empty($errors)) {
    $success = createEventReminder($eventId, $_SESSION['user_id'], $reminderTime);
    
    if ($success) {
        $_SESSION['message'] = "Rappel créé avec succès";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Erreur lors de la création du rappel";
        $_SESSION['message_type'] = "danger";
    }
} else {
    $_SESSION['message'] = implode('<br>', $errors);
    $_SESSION['message_type'] = "danger";
}

// Redirection vers la page de détail de l'événement
header('Location: index.php?page=event_detail&id=' . $eventId);
exit;
?> 