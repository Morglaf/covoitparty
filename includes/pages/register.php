<?php
/**
 * Page d'inscription
 */
$pageTitle = "Inscription";

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput($_POST['name'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    
    $errors = [];
    
    // Validation des données
    if (empty($name)) {
        $errors[] = "Le nom est obligatoire";
    }
    
    if (empty($email)) {
        $errors[] = "L'email est obligatoire";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide";
    }
    
    if (empty($password)) {
        $errors[] = "Le mot de passe est obligatoire";
    } elseif (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères";
    }
    
    if ($password !== $passwordConfirm) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    // Vérification si l'email existe déjà
    $users = loadJsonData(USERS_FILE);
    foreach ($users['users'] as $user) {
        if ($user['email'] === $email) {
            $errors[] = "Cet email est déjà utilisé";
            break;
        }
    }
    
    // Si pas d'erreurs, enregistrement de l'utilisateur
    if (empty($errors)) {
        $newUser = [
            'id' => generateUniqueId(),
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $users['users'][] = $newUser;
        
        if (saveJsonData(USERS_FILE, $users)) {
            // Connecter l'utilisateur automatiquement
            $_SESSION['user_id'] = $newUser['id'];
            $_SESSION['user_name'] = $newUser['name'];
            
            // Message de succès
            $_SESSION['message'] = "Inscription réussie ! Bienvenue " . $newUser['name'];
            $_SESSION['message_type'] = "success";
            
            // Redirection vers le tableau de bord
            header('Location: index.php?page=dashboard');
            exit;
        } else {
            $errors[] = "Erreur lors de l'enregistrement de l'utilisateur";
        }
    }
}
?>

<div class="auth-container">
    <div class="auth-form">
        <h2>Créer un compte</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="post" action="index.php?page=register">
            <div class="form-group">
                <label for="name">Nom complet</label>
                <input type="text" id="name" name="name" value="<?php echo isset($name) ? $name : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo isset($email) ? $email : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
                <small>Minimum 6 caractères</small>
            </div>
            
            <div class="form-group">
                <label for="password_confirm">Confirmer le mot de passe</label>
                <input type="password" id="password_confirm" name="password_confirm" required>
            </div>
            
            <div class="form-submit">
                <button type="submit" class="btn btn-primary">S'inscrire</button>
            </div>
        </form>
        
        <div class="auth-links">
            <p>Déjà inscrit ? <a href="index.php?page=login">Se connecter</a></p>
        </div>
    </div>
</div> 