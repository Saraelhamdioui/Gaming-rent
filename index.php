<?php
declare(strict_types=1);

// Configuration de l'application.
require_once __DIR__ . '/Config/config.php';
require_once __DIR__ . '/Config/database.php';

// Composants communs du MVC.
require_once __DIR__ . '/Core/Response.php';
require_once __DIR__ . '/Core/Request.php';
require_once __DIR__ . '/Core/Auth.php';
require_once __DIR__ . '/Core/Validator.php';
require_once __DIR__ . '/Core/Controller.php';
require_once __DIR__ . '/Core/Router.php';

// Modèles disponibles.
require_once __DIR__ . '/Models/User.php';

// Contrôleurs disponibles.
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/ProfilController.php';

$path = Router::path();

// Afficher la page d'accueil hors API.
if ($path !== 'api' && !str_starts_with($path, 'api/')) {
    require __DIR__ . '/Views/index.php';
    exit;
}

// Extraire le chemin de la ressource API.
$path = preg_replace('#^api/?#', '', $path);

// Configuration des requêtes HTTP.
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');

if (Request::method() === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Transmettre la requête au routeur.
try {
    Router::dispatch($path);
} catch (PDOException $e) {
    if (APP_DEBUG) {
        Response::error(
            'Erreur base de données : ' . $e->getMessage(),
            500
        );
    }

    Response::error('Erreur serveur.', 500);
} catch (Throwable $e) {
    if (APP_DEBUG) {
        Response::error($e->getMessage(), 500);
    }

    Response::error('Erreur serveur.', 500);
}