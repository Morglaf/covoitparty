<?php
/**
 * CovoitParty - Plateforme de covoiturage pour événements
 * Page principale
 */

// Configuration de base
include_once 'includes/config.php';
include_once 'includes/functions.php';
include_once 'includes/header.php';

// Récupération de la page demandée
$page = isset($_GET['page']) ? $_GET['page'] : 'accueil';

// Vérification et sécurisation de la page demandée
$page = preg_replace('/[^a-zA-Z0-9_]/', '', $page);

// Chargement du contenu de la page
if (file_exists("includes/pages/{$page}.php")) {
    include_once "includes/pages/{$page}.php";
} else {
    // Page non trouvée
    include_once 'includes/pages/404.php';
}

// Inclusion du footer
include_once 'includes/footer.php';
?> 