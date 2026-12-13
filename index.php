<?php
declare(strict_types=1);

require_once __DIR__ . '/Config/config.php';
require_once __DIR__ . '/Config/database.php';
require_once __DIR__ . '/Core/Response.php';
require_once __DIR__ . '/Core/Request.php';
require_once __DIR__ . '/Core/Auth.php';
require_once __DIR__ . '/Core/Validator.php';
require_once __DIR__ . '/Core/Controller.php';
require_once __DIR__ . '/Core/Router.php';
require_once __DIR__ . '/Services/ContactPrivacy.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/ProfilController.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
$path = Router::path();
if ($path !== 'api' && !str_starts_with($path, 'api/')) {
    $pages = [
        '' => 'index.php',
        'inscription' => 'auth/inscription.php',
        'connexion' => 'auth/connexion.php',
        'profil' => 'profil/index.php',
        'mot-de-passe-oublie' => 'auth/mot-de-passe-oublie.php'
    ];
    $view = $pages[$path] ?? null;
    if ($view === null) {
        http_response_code(404);
        exit('Page introuvable.');
    }
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    if ($path === 'profil' && !Auth::user()) {
        header('Location: /connexion', true, 302);
        exit;
    }
    require __DIR__ . '/Views/' . $view;
    exit;
}

$path = preg_replace('#^api/?#', '', $path);
header('Cache-Control: no-store');
// Les interfaces et l'API utilisent la même origine.
if (in_array(Request::method(), ['POST', 'PATCH', 'DELETE'], true)
    && in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '', ['cross-site', 'same-site'], true)) {
    Response::error('Requête non autorisée.', 403);
}
if (Request::method() === 'OPTIONS') {
    http_response_code(204);
    exit;
}
try {
    Router::dispatch($path);
} catch (Throwable $e) {
    error_log($e->getMessage());
    Response::error('Erreur serveur.', 500);
}
