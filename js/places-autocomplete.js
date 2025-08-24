/**
 * Fonctionnalité d'autocomplete de lieux avec OpenStreetMap et Leaflet
 */

// Fonction d'initialisation de l'autocomplete sur un champ de saisie
function initPlacesAutocomplete() {
    // Récupération de tous les champs d'entrée marqués pour l'autocomplete
    const inputs = document.querySelectorAll('.place-autocomplete');
    
    inputs.forEach(input => {
        // Création d'un conteneur pour les résultats d'autocomplete
        const autocompleteContainer = document.createElement('div');
        autocompleteContainer.className = 'autocomplete-results';
        input.parentNode.insertBefore(autocompleteContainer, input.nextSibling);
        
        // Récupération des champs associés pour les coordonnées
        const latField = document.getElementById(input.dataset.latField || '');
        const lngField = document.getElementById(input.dataset.lngField || '');
        
        // Ajout d'un événement d'écoute pour la saisie
        input.addEventListener('input', debounce(function(e) {
            const searchTerm = e.target.value.trim();
            
            if (searchTerm.length < 3) {
                autocompleteContainer.innerHTML = '';
                return;
            }
            
            // Utilisation de l'API Nominatim d'OpenStreetMap pour la recherche
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchTerm)}&limit=5`)
                .then(response => response.json())
                .then(data => {
                    autocompleteContainer.innerHTML = '';
                    
                    if (data.length === 0) {
                        autocompleteContainer.innerHTML = '<div class="no-results">Aucun résultat trouvé</div>';
                        return;
                    }
                    
                    data.forEach(place => {
                        const item = document.createElement('div');
                        item.className = 'autocomplete-item';
                        item.textContent = place.display_name;
                        
                        item.addEventListener('click', function() {
                            input.value = place.display_name;
                            
                            // Mise à jour des champs de latitude et longitude si disponibles
                            if (latField && lngField) {
                                latField.value = place.lat;
                                lngField.value = place.lon;
                            }
                            
                            autocompleteContainer.innerHTML = '';
                        });
                        
                        autocompleteContainer.appendChild(item);
                    });
                })
                .catch(error => {
                    console.error('Erreur lors de la recherche:', error);
                });
        }, 300));
        
        // Cliquer en dehors pour fermer les résultats
        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !autocompleteContainer.contains(e.target)) {
                autocompleteContainer.innerHTML = '';
            }
        });
    });
}

// Fonction utilitaire de debounce pour limiter les appels API
function debounce(func, wait) {
    let timeout;
    return function(...args) {
        const context = this;
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(context, args), wait);
    };
}

// Initialisation une fois que la page est chargée
document.addEventListener('DOMContentLoaded', function() {
    initPlacesAutocomplete();
}); 