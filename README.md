# Gaming Rent

Gaming Rent est une application web de location de matériel gaming
entre particuliers : jeux vidéo, jeux de société et équipements gaming.

Ce projet est réalisé dans le cadre du module de Développement
Web Avancé à l'École Nationale des Sciences Appliquées de Tétouan.

## Équipe

- Houda Rabih
- Meryem El Faize
- Sara El Hamdioui
- Yasmine Zarki

**Filière :** Génie Informatique 2 (GI2)  
**Encadrant :** Pr. Mohammed Al Achhab  
**Année universitaire :** 2026/2027

## Répartition du travail

- Gestion des comptes, authentification et profils utilisateurs.
- Gestion des annonces, objets et recherche.
- Gestion des réservations et locations.
- Évaluations, notifications et administration.

## Technologies utilisées

- PHP 8.4
- MySQL / MariaDB
- HTML5 et CSS3
- JavaScript et AJAX
- PDO
- PHPMailer
- Composer
- Git et GitHub

## Architecture du projet

Le projet repose sur une architecture MVC (Model - View - Controller).

```text
GamingRent/
├── Config/          # Configuration de l'application
├── Controllers/     # Traitement des requêtes
├── Core/            # Routage, sessions et validation
├── Database/        # Scripts SQL
├── Models/          # Accès aux données
├── Services/        # Services réutilisables
├── Views/           # Interfaces utilisateur
├── assets/          # CSS, JavaScript et images
├── scripts/         # Scripts utilitaires
├── uploads/         # Stockage local
├── index.php        # Point d'entrée
├── router.php       # Routeur du serveur local
├── composer.json
└── README.md
```

## Installation

### 1. Cloner le projet

```bash
git clone https://github.com/Saraelhamdioui/Gaming-rent.git
cd Gaming-rent
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer la base de données

- Démarrer MySQL.
- Accéder à phpMyAdmin.
- Importer le fichier `Database/schema.sql` pour une nouvelle installation.
- Pour une base déjà créée, exécuter `Database/reservation-module-upgrade.sql`.
- Exécuter également `Database/recovery-email-upgrade.sql` pour activer l’adresse e-mail de récupération.
- Exécuter `Database/messaging-upgrade.sql` pour activer les conversations et messages.
- Exécuter `Database/fiche-client-upgrade.sql` pour les statistiques de la fiche client.
- Exécuter `Database/delivery-fee-upgrade.sql` pour activer le tarif fixe de livraison par annonce.
- Exécuter (ou réexécuter après mise à jour) `Database/availability-time-upgrade.sql` pour ajouter les heures de disponibilité/réservation et le statut d’expiration `expiree`.
- Vérifier les paramètres dans `Config/database.php`.

Nom de la base de données : `gamingrent`.

### 4. Configurer le service SMTP

Activer la validation en deux étapes sur le compte Gmail
expéditeur et générer un mot de passe d'application.

Dans PowerShell :

```powershell
$env:SMTP_USER = Read-Host "Adresse Gmail"
$secret = Read-Host "Mot de passe application" -AsSecureString
$env:SMTP_PASS = ([System.Net.NetworkCredential]::new("", $secret)).Password.Replace(" ", "")
$env:MAIL_MODE = "smtp"
$env:APP_URL = "http://localhost:8001"
$env:APP_DEBUG = "1"
$env:MAIL_LOG_CODES = "0"
```

Les identifiants SMTP ne doivent pas être enregistrés dans le dépôt Git.

### 5. Démarrer l'application

Dans le même terminal :

```bash
php -S localhost:8001 router.php
```

Accéder à l'application :

http://localhost:8001

### Expiration et fin automatiques des réservations (Windows)

Le script `scripts/process-reservations.php` expire les demandes non confirmées après 24 heures
ou à la fin de la période demandée, et termine les réservations confirmées/en cours à leur heure
de fin (23:59:59 si l’heure est vide).
Dans le Planificateur de tâches Windows, créez une tâche déclenchée chaque minute avec :

- Déclencheur quotidien, puis dans ses paramètres avancés : répéter toutes les 1 minute, indéfiniment.
- Action « Démarrer un programme » :
  - Programme : `C:\xampp\php\php.exe`
  - Arguments : `"C:\xampp\htdocs\Gaming-rent-main\scripts\process-reservations.php"`

Adaptez les chemins si le dépôt est installé ailleurs. Pour tester manuellement :

```powershell
& 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\Gaming-rent-main\scripts\process-reservations.php'
```

## Organisation du développement

Chaque membre développe son module dans une branche Git dédiée.
Les modifications sont intégrées dans la branche `main` après validation.

Le développement respecte les principes MVC, DRY, KISS, YAGNI
et la séparation des responsabilités.

## Sécurité

- Hachage des mots de passe.
- Authentification en deux étapes.
- Requêtes SQL préparées.
- Gestion des sessions et des autorisations.
- Validation des données côté serveur.
- Protection des informations sensibles.

Le mode debug et la journalisation des codes doivent être
désactivés en production. Le déploiement nécessite HTTPS.

## Avis, notifications et administration
- Base existante : sauvegarder, puis exécuter une seule fois `Database/fiche-client-upgrade.sql` (si pas déjà fait) et `Database/sara-module-upgrade.sql`.
- Administrateur : `php scripts/creer_admin.php email mot_de_passe surnom`, puis ouvrir `/admin`.
- Après la fin d’une location, client et partenaire voient un rappel d’évaluation jusqu’à l’envoi de leur propre avis. Les avis restent masqués jusqu’à ce que les deux parties aient répondu, ou jusqu’à leur publication automatique après une semaine.
- Tâches automatiques (publication des avis, rappels, e-mails de notification) : planifier `php scripts/traitements.php` toutes les 15 minutes (Planificateur de tâches Windows ou cron).
- Ce script a besoin de `SMTP_USER`, `SMTP_PASS` et `APP_URL` définis comme variables permanentes de l’utilisateur qui l’exécute (`APP_URL` en `https://`, sauf avec `APP_DEBUG=1`).
