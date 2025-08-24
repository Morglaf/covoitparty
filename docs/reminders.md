# Documentation du système de rappels automatiques

Le système de rappels automatiques de CovoitParty permet d'envoyer des notifications aux utilisateurs avant les événements auxquels ils participent. Cette fonctionnalité est particulièrement utile pour rappeler aux participants les détails de leur trajet et de l'événement.

## Fonctionnement général

Le système de rappels fonctionne selon les principes suivants :

1. Chaque utilisateur peut configurer un ou plusieurs rappels pour un événement
2. Les rappels sont définis avec un délai avant l'événement (par exemple, 24h, 48h, etc.)
3. Un script exécuté régulièrement vérifie les rappels à envoyer et les traite
4. Les rappels sont envoyés par email aux utilisateurs

## Structure des données

Les rappels sont stockés dans le fichier JSON `data/reminders.json` avec la structure suivante :

```json
{
    "reminders": [
        {
            "id": "rem_unique_id",
            "event_id": "evt_event_id",
            "user_id": "usr_user_id",
            "event_date": "YYYY-MM-DD HH:MM:SS",
            "reminder_time": 24,
            "reminder_date": "YYYY-MM-DD HH:MM:SS",
            "status": "pending",
            "created_at": "YYYY-MM-DD HH:MM:SS",
            "sent_at": null
        }
    ]
}
```

### Description des champs

- `id` : Identifiant unique du rappel
- `event_id` : Identifiant de l'événement concerné
- `user_id` : Identifiant de l'utilisateur à notifier
- `event_date` : Date et heure de l'événement
- `reminder_time` : Délai avant l'événement (en heures)
- `reminder_date` : Date et heure calculée pour l'envoi du rappel
- `status` : État du rappel ("pending", "sent" ou "cancelled")
- `created_at` : Date et heure de création du rappel
- `sent_at` : Date et heure d'envoi du rappel (null si non envoyé)

## Fonctions principales

### Création d'un rappel

La fonction `createEventReminder()` permet de créer un nouveau rappel :

```php
/**
 * Crée un rappel pour un événement
 * 
 * @param int $eventId ID de l'événement
 * @param string $userId ID de l'utilisateur
 * @param int $reminderTime Temps avant l'événement (en heures)
 * @return bool Succès ou échec de l'opération
 */
function createEventReminder($eventId, $userId, $reminderTime = 24) {
    // ...
}
```

### Récupération des rappels à envoyer

La fonction `getPendingReminders()` récupère tous les rappels en attente dont la date d'envoi est passée :

```php
/**
 * Récupère les rappels à envoyer
 * 
 * @return array Liste des rappels à envoyer
 */
function getPendingReminders() {
    // ...
}
```

### Envoi des rappels

La fonction `sendReminders()` traite les rappels en attente et les envoie :

```php
/**
 * Envoie les rappels pour les événements à venir
 */
function sendReminders() {
    // ...
}
```

## Exécution automatique

Pour automatiser l'envoi des rappels, le script `includes/reminders.php` peut être exécuté via un CRON job. Exemple de configuration CRON pour exécuter le script toutes les heures :

```
0 * * * * php /chemin/vers/covoitparty/includes/reminders.php
```

## Personnalisation des rappels

Le contenu des rappels est personnalisé en fonction de l'utilisateur et de l'événement. Les informations suivantes sont incluses :

1. Détails de l'événement (titre, date, lieu)
2. Informations sur le trajet si l'utilisateur est conducteur ou passager
3. Détails du conducteur si l'utilisateur est passager
4. Horaires de départ et d'arrivée

## Interface utilisateur

Les utilisateurs peuvent gérer leurs rappels depuis leur tableau de bord :

1. Ajouter un nouveau rappel pour un événement
2. Modifier le délai d'un rappel existant
3. Supprimer un rappel
4. Voir l'historique des rappels envoyés

## Exemple d'utilisation

```php
// Création d'un rappel 24h avant un événement
createEventReminder('evt_60d5f1a42b8f3', 'usr_60d5f1a42b7a1', 24);

// Création d'un rappel 48h avant un événement
createEventReminder('evt_60d5f1a42b8f3', 'usr_60d5f1a42b7a1', 48);

// Envoi manuel des rappels en attente
$sent = sendReminders();
echo "Nombre de rappels envoyés : " . $sent;
```

## Bonnes pratiques

1. Ne pas créer trop de rappels pour un même événement (limiter à 2-3 par utilisateur)
2. Configurer le CRON job pour s'exécuter à une fréquence raisonnable (toutes les heures)
3. Vérifier régulièrement les logs d'envoi pour s'assurer que les rappels sont bien envoyés
4. Prévoir un mécanisme de reprise en cas d'échec d'envoi 