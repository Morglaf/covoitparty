/**
 * CovoitParty - Script principal
 */

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    // Fermeture automatique des alertes après 5 secondes
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 500);
        }, 5000);
    });

    // Validation des formulaires
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            let isValid = true;
            
            // Validation des champs requis
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            // Validation des emails
            const emailFields = form.querySelectorAll('input[type="email"]');
            emailFields.forEach(function(field) {
                if (field.value && !validateEmail(field.value)) {
                    isValid = false;
                    field.classList.add('is-invalid');
                }
            });
            
            // Validation des mots de passe
            const passwordField = form.querySelector('input[name="password"]');
            const confirmField = form.querySelector('input[name="password_confirm"]');
            
            if (passwordField && confirmField) {
                if (passwordField.value !== confirmField.value) {
                    isValid = false;
                    confirmField.classList.add('is-invalid');
                    
                    // Afficher un message d'erreur
                    let errorMsg = document.createElement('div');
                    errorMsg.className = 'error-message';
                    errorMsg.textContent = 'Les mots de passe ne correspondent pas';
                    
                    // Supprimer les messages d'erreur existants
                    const existingErrors = confirmField.parentNode.querySelectorAll('.error-message');
                    existingErrors.forEach(function(error) {
                        error.remove();
                    });
                    
                    confirmField.parentNode.appendChild(errorMsg);
                }
            }
            
            if (!isValid) {
                event.preventDefault();
            }
        });
    });

    // Fonction de validation d'email
    function validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    // Initialisation des rappels automatiques
    initReminders();

    // Vérifier s'il y a une préférence de thème stockée
    const currentTheme = localStorage.getItem('theme') || 'light';
    const themeSwitch = document.getElementById('theme-switch');
    
    if (themeSwitch) {
        // Appliquer le thème sauvegardé
        document.documentElement.setAttribute('data-theme', currentTheme);
        
        // Mettre à jour l'état du switch
        if (currentTheme === 'dark') {
            themeSwitch.checked = true;
        }
        
        // Ajouter l'événement d'écoute
        themeSwitch.addEventListener('change', toggleTheme);
    }
});

/**
 * Initialise les rappels automatiques
 */
function initReminders() {
    // Cette fonction serait utilisée pour initialiser les rappels
    // Dans une application réelle, elle pourrait vérifier périodiquement
    // les rappels à afficher ou configurer des notifications push
    console.log('Système de rappels initialisé');
}

/**
 * Fonctions principales pour CovoitParty
 */

// Fonction pour changer le thème
function toggleTheme(event) {
    // Si le switch est coché, mettre le thème sombre, sinon le thème clair
    if (event.target.checked) {
        document.documentElement.setAttribute('data-theme', 'dark');
        localStorage.setItem('theme', 'dark');
    } else {
        document.documentElement.setAttribute('data-theme', 'light');
        localStorage.setItem('theme', 'light');
    }
} 