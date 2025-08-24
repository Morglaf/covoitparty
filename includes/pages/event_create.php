<?php
/**
 * Page de création d'un événement
 */
$pageTitle = "Créer un événement";

// Vérification que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = "Vous devez être connecté pour créer un événement";
    $_SESSION['message_type'] = "danger";
    header('Location: index.php?page=login');
    exit;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $title = cleanInput($_POST['title'] ?? '');
    $description = cleanInput($_POST['description'] ?? '');
    $location = cleanInput($_POST['location'] ?? '');
    
    // Conversion des coordonnées avec prise en charge du format décimal français (virgule)
    $location_lat_value = cleanInput($_POST['location_lat'] ?? '0');
    $location_lon_value = cleanInput($_POST['location_lon'] ?? '0');
    
    // Remplacement de la virgule par un point si nécessaire
    $location_lat_value = str_replace(',', '.', $location_lat_value);
    $location_lon_value = str_replace(',', '.', $location_lon_value);
    
    $location_lat = floatval($location_lat_value);
    $location_lon = floatval($location_lon_value);
    
    $start_date = cleanInput($_POST['start_date'] ?? '');
    $start_time = cleanInput($_POST['start_time'] ?? '');
    $is_multi_day = isset($_POST['is_multi_day']) ? true : false;
    $end_date = cleanInput($_POST['end_date'] ?? '');
    $end_time = cleanInput($_POST['end_time'] ?? '');
    
    // Validation des données
    $errors = [];
    
    if (empty($title)) {
        $errors[] = "Le titre est obligatoire";
    }
    
    if (empty($description)) {
        $errors[] = "La description est obligatoire";
    }
    
    if (empty($location)) {
        $errors[] = "Le lieu est obligatoire";
    }
    
    if (empty($start_date)) {
        $errors[] = "La date de début est obligatoire";
    }
    
    if (empty($start_time)) {
        $errors[] = "L'heure de début est obligatoire";
    }
    
    if ($is_multi_day) {
        if (empty($end_date)) {
            $errors[] = "La date de fin est obligatoire pour un événement multi-jours";
        }
        
        if (empty($end_time)) {
            $errors[] = "L'heure de fin est obligatoire pour un événement multi-jours";
        }
        
        // Vérification que la date de fin est après la date de début
        $start_datetime = strtotime("$start_date $start_time");
        $end_datetime = strtotime("$end_date $end_time");
        
        if ($end_datetime <= $start_datetime) {
            $errors[] = "La date de fin doit être postérieure à la date de début";
        }
    } else {
        // Pour un événement d'un jour, on utilise la même date pour le début et la fin
        $end_date = $start_date;
        $end_time = !empty($end_time) ? $end_time : "23:59";
    }
    
    // Si pas d'erreurs, création de l'événement
    if (empty($errors)) {
        $events = loadJsonData(EVENTS_FILE);
        
        $newEvent = [
            'id' => 'evt_' . generateUniqueId(),
            'title' => $title,
            'description' => $description,
            'location' => $location,
            'location_lat' => $location_lat,
            'location_lon' => $location_lon,
            'start_date' => date('Y-m-d H:i:s', strtotime("$start_date $start_time")),
            'end_date' => date('Y-m-d H:i:s', strtotime("$end_date $end_time")),
            'is_multi_day' => $is_multi_day,
            'organizer_id' => $_SESSION['user_id'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $events['events'][] = $newEvent;
        
        if (saveJsonData(EVENTS_FILE, $events)) {
            // Message de succès
            $_SESSION['message'] = "Événement créé avec succès";
            $_SESSION['message_type'] = "success";
            
            // Redirection vers la page de détail de l'événement
            header('Location: index.php?page=event_detail&id=' . $newEvent['id']);
            exit;
        } else {
            $errors[] = "Erreur lors de l'enregistrement de l'événement";
        }
    }
}
?>

<div class="form-container">
    <h2>Créer un nouvel événement</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <form method="post" action="index.php?page=event_create" class="event-form">
        <div class="form-group">
            <label for="title">Titre de l'événement *</label>
            <input type="text" id="title" name="title" value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" required>
        </div>
        
        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="5" required><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="location">Lieu *</label>
            <input type="text" id="location" name="location" class="place-autocomplete" data-lat-field="location_lat" data-lng-field="location_lon" value="<?php echo isset($location) ? htmlspecialchars($location) : ''; ?>" required>
        </div>
        
        <div class="form-row">
            <div class="form-group half">
                <label for="location_lat">Latitude</label>
                <input type="text" id="location_lat" name="location_lat" value="<?php echo isset($location_lat) ? str_replace('.', ',', $location_lat) : ''; ?>" placeholder="Ex: 48,8566">
                <small>Optionnel - Format décimal français accepté (avec virgule)</small>
            </div>
            
            <div class="form-group half">
                <label for="location_lon">Longitude</label>
                <input type="text" id="location_lon" name="location_lon" value="<?php echo isset($location_lon) ? str_replace('.', ',', $location_lon) : ''; ?>" placeholder="Ex: 2,3522">
                <small>Optionnel - Format décimal français accepté (avec virgule)</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group half">
                <label for="start_date">Date de début *</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo isset($start_date) ? htmlspecialchars($start_date) : ''; ?>" required>
            </div>
            
            <div class="form-group half">
                <label for="start_time">Heure de début *</label>
                <input type="time" id="start_time" name="start_time" value="<?php echo isset($start_time) ? htmlspecialchars($start_time) : ''; ?>" required>
            </div>
        </div>
        
        <div class="form-group checkbox">
            <input type="checkbox" id="is_multi_day" name="is_multi_day" <?php echo isset($is_multi_day) && $is_multi_day ? 'checked' : ''; ?>>
            <label for="is_multi_day">Événement sur plusieurs jours</label>
        </div>
        
        <div id="end_date_container" class="form-row" style="display: <?php echo isset($is_multi_day) && $is_multi_day ? 'flex' : 'none'; ?>;">
            <div class="form-group half">
                <label for="end_date">Date de fin *</label>
                <input type="date" id="end_date" name="end_date" value="<?php echo isset($end_date) ? htmlspecialchars($end_date) : ''; ?>">
            </div>
            
            <div class="form-group half">
                <label for="end_time">Heure de fin *</label>
                <input type="time" id="end_time" name="end_time" value="<?php echo isset($end_time) ? htmlspecialchars($end_time) : ''; ?>">
            </div>
        </div>
        
        <div class="form-submit">
            <button type="submit" class="btn btn-primary">Créer l'événement</button>
            <a href="index.php?page=events" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
// Script pour afficher/masquer les champs de date de fin selon si l'événement est multi-jours
document.addEventListener('DOMContentLoaded', function() {
    const isMultiDayCheckbox = document.getElementById('is_multi_day');
    const endDateContainer = document.getElementById('end_date_container');
    
    isMultiDayCheckbox.addEventListener('change', function() {
        endDateContainer.style.display = this.checked ? 'flex' : 'none';
    });
});
</script> 