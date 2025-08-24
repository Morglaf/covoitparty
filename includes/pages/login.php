<?php
/**
 * Page de connexion
 */
$pageTitle = "Connexion";

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $errors = [];
    
    // Validation des données
    if (empty($email)) {
        $errors[] = "L'email est obligatoire";
    }
    
    if (empty($password)) {
        $errors[] = "Le mot de passe est obligatoire";
    }
    
    // Si pas d'erreurs, tentative de connexion
    if (empty($errors)) {
        $users = loadJsonData(USERS_FILE);
        $userFound = false;
        
        foreach ($users['users'] as $user) {
            if ($user['email'] === $email && password_verify($password, $user['password'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                
                // Message de succès
                $_SESSION['message'] = "Connexion réussie ! Bienvenue " . $user['name'];
                $_SESSION['message_type'] = "success";
                
                // Redirection vers le tableau de bord
                header('Location: index.php?page=dashboard');
                exit;
            }
        }
        
        // Si l'utilisateur n'est pas trouvé
        if (!$userFound) {
            $errors[] = "Email ou mot de passe incorrect";
        }
    }
}
?>

<div class="auth-container">
    <div class="auth-form">
        <h2>Connexion</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="post" action="index.php?page=login">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo isset($email) ? $email : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-submit">
                <button type="submit" class="btn btn-primary">Se connecter</button>
            </div>
        </form>
        
        <div class="auth-links">
            <p>Pas encore de compte ? <a href="index.php?page=register">S'inscrire</a></p>
        </div>
    </div>
</div> 