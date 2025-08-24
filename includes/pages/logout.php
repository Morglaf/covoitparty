<?php
/**
 * Page de déconnexion
 */

// Destruction de la session
session_destroy();

// Message de déconnexion
session_start();
$_SESSION['message'] = "Vous avez été déconnecté avec succès";
$_SESSION['message_type'] = "success";

// Redirection vers la page d'accueil
header('Location: index.php');
exit;
?> 