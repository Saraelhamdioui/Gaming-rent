# Gaming Rent — socle MVC

Migration structurelle du backend PHP natif d'origine. Les contrats API, tables, catégories initiales et fonctionnalités métier sont conservés ; la base par défaut est `gamingrent`.

## Structure

```text
GamingRent/
├── Controllers/  # Contrôleurs par ressource
├── Models/       # Modèles PDO existants
├── Views/        # Page d’accueil ; futures interfaces
├── Core/         # Router, Controller, Auth, Request, Response, Validator
├── Config/       # Configuration et connexion PDO
├── Database/     # schema.sql
├── Services/     # Réservé aux services métier futurs
├── assets/       # CSS, JavaScript, images
├── uploads/      # Fichiers et journaux locaux
├── import/       # Fichiers à importer
├── scripts/      # Outils CLI d’import et de création admin
├── tests/        # Réservé aux tests
├── index.php     # Front controller
├── router.php    # Routeur du serveur PHP local
├── .gitignore
└── .htaccess
```

## 1. Installation locale (XAMPP)

1. Sauvegarder l'ancien dossier avant de remplacer ses fichiers. Conserver la base `gamingrent` existante si elle est déjà importée.
2. Démarrer MySQL. Si nécessaire, importer `Database/schema.sql` dans phpMyAdmin (ou lancer `scripts/import_auto.bat`).
3. Vérifier les paramètres dans `Config/database.php` (DB_NAME = gamingrent, root, mot de passe vide par défaut en local).
4. Depuis le terminal VS Code, à la racine du projet : `php -S localhost:8000 router.php` (PHP 8.1+).
5. Tester `http://localhost:8000/` et `http://localhost:8000/api/categories`.
6. Alternative Apache : `http://localhost/GamingRent/` et `http://localhost/GamingRent/api/categories` (mod_rewrite et AllowOverride requis).

Le routeur local et les règles Apache protègent les dossiers internes. Ne pas servir le dossier sans routeur ni protections adaptées. Ne pas exposer ce socle en production.

### Limites de la migration

- Les contrôleurs reprennent les traitements d'origine. Certaines requêtes SQL sont encore dans les contrôleurs ; leur extraction dans les modèles est une étape future.
- Les catégories d'origine (Sport, Jardinage, Outillage) sont volontairement conservées pour la personne responsable des annonces.
- Les défauts métier existants (2FA, autorisations, confidentialité, fiche client, etc.) ne sont pas corrigés par la migration. L'authentification n'est pas prête pour la production.
- Les scripts CLI et les chemins ont été adaptés. Le journal 2FA reste réservé aux essais locaux, jamais à publier.

## 2. Routes principales

| Méthode | URL | Fonction |
|---|---|---|
| POST | `/api/auth/register` | Inscription client/partenaire |
| POST | `/api/auth/login` | Connexion (démarre la 2FA si activée) |
| POST | `/api/auth/verify-2fa` | Vérification du code 2FA |
| POST | `/api/auth/logout` | Déconnexion |
| GET | `/api/auth/me` | Utilisateur connecté |
| PATCH | `/api/profile` | Modifier son profil |
| GET | `/api/categories` | Liste des catégories |
| POST | `/api/categories` | Ajouter catégorie (admin) |
| GET | `/api/annonces?ville=Fes&categorie_id=1&prix_max=200` | Recherche |
| POST | `/api/annonces` | Créer objet + annonce (partenaire) |
| PATCH | `/api/annonces/{id}/archive` | Archiver annonce |
| POST | `/api/reservations` | Réserver (client) |
| GET | `/api/reservations` | Mes réservations (client) ou toutes (partenaire/admin) |
| PATCH | `/api/reservations/{id}/status` | Changer statut (propriétaire/admin) |
| POST | `/api/evaluations` | Ajouter évaluation |
| GET/POST | `/api/abonnements` | Consulter/créer abonnement (client) |
| DELETE | `/api/abonnements/{id}` | Supprimer abonnement |
| GET | `/api/notifications` | Mes notifications |
| PATCH | `/api/notifications/{id}/read` | Marquer comme lue |
| GET | `/api/vues/fiche-client/{id}` | Vue fiche client |
| GET | `/api/vues/annonces-recherche` | Vue annonces recherche |

## 3. Exemples JSON

Inscription :
```json
{
  "nom": "Alaoui",
  "prenom": "Sara",
  "surnom": "sara01",
  "email": "sara@example.com",
  "mot_de_passe": "MotDePasse123",
  "ville": "Fes",
  "role": "client"
}
```

Connexion :
```json
{"email":"sara@example.com","mot_de_passe":"MotDePasse123"}
```

Vérifier 2FA :
```json
{"user_id":1,"code":"123456"}
```

Créer une annonce (connecté comme partenaire) :
```json
{
  "categorie_id": 1,
  "nom": "Perceuse",
  "description": "Perceuse en bon état",
  "prix_jour": 80,
  "ville": "Fes",
  "date_disponibilite": "2026-12-01",
  "date_fin_disponibilite": "2026-12-31"
}
```

Réserver (connecté comme client) :
```json
{
  "annonce_id": 1,
  "date_debut": "2026-12-03",
  "date_fin": "2026-12-05",
  "livraison": false
}
```

## 4. Authentification 2FA en local

Le backend tente d'envoyer le code par `mail()`. Si le serveur mail n'est pas configuré (cas courant avec XAMPP), le code de test est ajouté dans `uploads/logs/mail.log`. Cette méthode est uniquement destinée au développement local. Configurez un vrai service d'envoi d'emails avant déploiement.

## 5. Notes importantes

- Le rôle `admin` ne peut pas être choisi à l'inscription publique.
- Les mots de passe sont stockés avec `password_hash()` et vérifiés avec `password_verify()`.
- Les requêtes SQL utilisent PDO et des paramètres préparés.
- Le trigger SQL bloque les chevauchements de réservations.
- Les prix sont calculés automatiquement à partir du nombre de jours (date début et date fin incluses).
- `APP_DEBUG` doit être `false` en production.
- Ce socle conserve les API et une seule page d’accueil ; les interfaces métier restent à développer.
- Pour une vraie mise en production, ajouter une protection CSRF adaptée aux sessions, limitation des tentatives de connexion, journalisation, configuration HTTPS, et tests fonctionnels.
- Les notifications sont enregistrées en base. Le rafraîchissement en temps réel côté navigateur nécessite un mécanisme Frontend (polling, SSE ou WebSocket).
