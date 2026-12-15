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
- Créer une base de données vide nommée `gamingrent`.
- Importer le fichier `Database/gamingrent.sql` depuis phpMyAdmin.
- Ce fichier contient la structure complète et les données de démonstration nécessaires aux tests.
- L'importation automatique est également disponible avec `php scripts/import_auto.php`.
- Configurer SMTP Gmail pour recevoir les codes de double authentification.
- Pour une base existante, sauvegarder puis exécuter les migrations nécessaires : `Database/premium-discount-upgrade.sql`, `Database/evaluation-publication-upgrade.sql` et `Database/lifecycle-notifications-upgrade.sql`.
- Vérifier les paramètres dans `Config/database.php`.

Une annonce Premium active applique une réduction au prix journalier de location : 10 % pour 7 jours, 15 % pour 15 jours et 20 % pour 30 jours. La remise s’applique aux réservations créées pendant la période Premium; les frais de livraison restent inchangés. Le prix journalier remisé et le pourcentage sont enregistrés avec la réservation.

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
- Base existante : sauvegarder puis exécuter `Database/evaluation-publication-upgrade.sql` et `Database/lifecycle-notifications-upgrade.sql` si les colonnes ne sont pas déjà présentes.
- Administrateur : `php scripts/creer_admin.php email mot_de_passe surnom`, puis ouvrir `/admin`.
- Les notifications unifiées sont visibles par le client et le partenaire sur `/notifications` et dans leur tableau de bord. Elles couvrent les nouvelles annonces (clients abonnés aux catégories/villes correspondantes et partenaire auteur), les demandes et décisions de réservation, les annulations, les locations terminées et les évaluations.
- Après la fin d’une location, client et partenaire voient un rappel d’évaluation jusqu’à l’envoi de leur propre avis. Les avis restent masqués jusqu’à ce que les deux parties aient répondu, ou jusqu’à leur publication automatique après une semaine.
- Tâches automatiques (publication des avis, rappels, e-mails de notification) : planifier `php scripts/traitements.php` toutes les 15 minutes (Planificateur de tâches Windows ou cron).
- Ce script a besoin de `SMTP_USER`, `SMTP_PASS` et `APP_URL` définis comme variables permanentes de l’utilisateur qui l’exécute (`APP_URL` en `https://`, sauf avec `APP_DEBUG=1`).
