<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_TITLE; ?> - <?php echo isset($pageTitle) ? $pageTitle : SITE_DESCRIPTION; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
    <script src="js/places-autocomplete.js" defer></script>
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">
                <a href="index.php">
                    <h1><?php echo SITE_TITLE; ?></h1>
                </a>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="index.php?page=events">Événements</a></li>
                    <li><a href="index.php?page=trajets">Trajets</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="index.php?page=dashboard">Mon Compte</a></li>
                        <li><a href="index.php?page=logout">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="index.php?page=login">Connexion</a></li>
                        <li><a href="index.php?page=register">Inscription</a></li>
                    <?php endif; ?>
                    <li class="theme-switch-wrapper">
                        <label class="theme-switch" for="theme-switch">
                            <input type="checkbox" id="theme-switch" />
                            <span class="slider round">
                                <span class="sun">☀️</span>
                                <span class="moon">🌙</span>
                            </span>
                        </label>
                    </li>
                </ul>
            </nav>
        </div>
    </header>
    <main>
        <div class="container">
            <?php if (isset($pageTitle)): ?>
                <h2 class="page-title"><?php echo $pageTitle; ?></h2>
            <?php endif; ?>
            
            <?php 
            // Affichage des messages
            if (isset($_SESSION['message'])) {
                echo '<div class="alert alert-' . $_SESSION['message_type'] . '">' . $_SESSION['message'] . '</div>';
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
            }
            ?>
         