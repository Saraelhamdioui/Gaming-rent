<?php
declare(strict_types=1);

// Point d'entrée commun : charge les composants, puis délègue au routeur.
require_once __DIR__ . '/Config/config.php';
require_once __DIR__ . '/Config/database.php';
require_once __DIR__ . '/Core/Response.php';
require_once __DIR__ . '/Core/Request.php';
require_once __DIR__ . '/Core/Auth.php';
require_once __DIR__ . '/Core/Validator.php';
require_once __DIR__ . '/Core/Controller.php';
require_once __DIR__ . '/Core/Router.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Models/Listing.php';
require_once __DIR__ . '/Models/Reservation.php';
require_once __DIR__ . '/Models/Notification.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/ProfilController.php';
require_once __DIR__ . '/Controllers/CategorieController.php';
require_once __DIR__ . '/Controllers/AnnonceController.php';
require_once __DIR__ . '/Controllers/ReservationController.php';
require_once __DIR__ . '/Controllers/EvaluationController.php';
require_once __DIR__ . '/Controllers/AbonnementController.php';
require_once __DIR__ . '/Controllers/NotificationController.php';
require_once __DIR__ . '/Controllers/VueController.php';

$path = Router::path();

// Page d'accueil MVC (les interfaces métier seront ajoutées ultérieurement).
if ($path !== 'api' && !str_starts_with($path, 'api/')) {
    require __DIR__ . '/Views/index.php';
    exit;
}
$path = preg_replace('#^api/?#', '', $path);

header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
if (Request::method() === 'OPTIONS') { http_response_code(204); exit; }

try {
    Router::dispatch($path);
} catch (PDOException $e) {
    if (APP_DEBUG) Response::error('Erreur base de données : '.$e->getMessage(),500);
    Response::error('Erreur serveur.',500);
} catch (Throwable $e) {
    if (APP_DEBUG) Response::error($e->getMessage(),500);
    Response::error('Erreur serveur.',500);
}
