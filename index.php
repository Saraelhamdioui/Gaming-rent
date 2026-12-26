<?php
declare(strict_types=1);

require_once __DIR__ . '/Config/config.php';
require_once __DIR__ . '/Config/database.php';
require_once __DIR__ . '/Core/Response.php';
require_once __DIR__ . '/Core/Request.php';
require_once __DIR__ . '/Core/Csrf.php';
require_once __DIR__ . '/Core/Auth.php';
require_once __DIR__ . '/Core/Validator.php';
require_once __DIR__ . '/Core/Controller.php';
require_once __DIR__ . '/Core/Router.php';
require_once __DIR__ . '/Services/ContactPrivacy.php';
require_once __DIR__ . '/Services/PremiumPricing.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Models/FicheClient.php';
require_once __DIR__ . '/Models/Evaluation.php';
require_once __DIR__ . '/Models/Notification.php';
require_once __DIR__ . '/Models/Reclamation.php';
require_once __DIR__ . '/Models/Admin.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/ProfilController.php';
require_once __DIR__ . '/Models/Espace.php';
require_once __DIR__ . '/Controllers/EspaceController.php';
require_once __DIR__ . '/Models/Annonce.php';
require_once __DIR__ . '/Models/Categorie.php';
require_once __DIR__ . '/Models/Ville.php';
require_once __DIR__ . '/Models/Objet.php';
require_once __DIR__ . '/Models/Photo.php';
require_once __DIR__ . '/Services/AnnonceValidator.php';
require_once __DIR__ . '/Services/PhotoUploader.php';
require_once __DIR__ . '/Services/AnnonceService.php';
require_once __DIR__ . '/Controllers/AnnonceController.php';
require_once __DIR__ . '/Controllers/CatalogueController.php';
require_once __DIR__ . '/Models/Reservation.php';
require_once __DIR__ . '/Services/ReservationService.php';
require_once __DIR__ . '/Controllers/ReservationController.php';
require_once __DIR__ . '/Controllers/MessagesController.php';
require_once __DIR__ . '/Models/Favori.php';
require_once __DIR__ . '/Controllers/FavoriController.php';
require_once __DIR__ . '/Services/PremiumService.php';
require_once __DIR__ . '/Controllers/PremiumController.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$db = Database::connection();
$reservationMaintenance = new Reservation($db);
$reservationMaintenance->expirePending();
foreach ($reservationMaintenance->finishExpired() as $reservationId) {
    Notification::safeReservationFinished($db, $reservationId);
}

$path = Router::path();
if ($path !== 'api' && !str_starts_with($path, 'api/')) {
    $pages = [
        '' => 'index.php',
        'annonces' => 'annonces/catalogue.php',
        'mes-annonces' => 'annonces/mes-annonces.php',
        'annonce/formulaire' => 'annonces/formulaire.php',
        'inscription' => 'auth/inscription.php',
        'connexion' => 'auth/connexion.php',
        'profil' => 'profil/index.php',
        'espace' => 'espace/index.php',
        'mes-avis' => 'espace/avis.php',
        'mot-de-passe-oublie' => 'auth/mot-de-passe-oublie.php',
        'reserver' => 'reservations/creer.php',
        'mes-reservations' => 'reservations/mes-reservations.php',
        'messages' => 'messages/index.php',
        'premium' => 'premium/activer.php',
        'fiche-client' => 'clients/fiche.php',
        'evaluer' => 'avis/formulaire.php',
        'avis-annonce' => 'avis/annonce.php',
        'notifications' => 'notifications/index.php',
        'reclamations' => 'reclamations/index.php',
        'admin' => 'admin/index.php'
    ];
    $view = $pages[$path] ?? null;
    if ($view === null) {
        http_response_code(404);
        exit('Page introuvable.');
    }
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    $baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    if ($baseUrl === '/') {
        $baseUrl = '';
    }
    if ($path === 'profil' && !Auth::user()) {
        header('Location: ' . $baseUrl . '/connexion', true, 302);
        exit;
    }
    if (in_array($path, ['espace', 'fiche-client'], true) && !Auth::user()) {
        header('Location: ' . $baseUrl . '/connexion', true, 302);
        exit;
    }
    if (in_array($path, ['mes-annonces', 'mes-avis', 'annonce/formulaire'], true)) {
        $user = Auth::user();
        if (!$user) {
            header('Location: ' . $baseUrl . '/connexion', true, 302);
            exit;
        }
        if (!in_array($user['role'], ['partenaire', 'admin'], true)) {
            http_response_code(403);
            exit('Cette page est réservée aux partenaires.');
        }
    }
    if (in_array($path, ['evaluer', 'notifications', 'reclamations', 'admin'], true) && !Auth::user()) {
        // Après connexion, l'utilisateur revient sur la page demandée (lien reçu par e-mail).
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $next = $path . ($query !== '' ? '?' . $query : '');
        header('Location: ' . $baseUrl . '/connexion?next=' . rawurlencode($next), true, 302);
        exit;
    }
    if ($path === 'espace' && (Auth::user()['role'] ?? '') === 'admin') {
        header('Location: ' . $baseUrl . '/admin', true, 302);
        exit;
    }
    if ($path === 'reserver') {
        $user = Auth::user();
        if (!$user) {
            header('Location: ' . $baseUrl . '/connexion', true, 302);
            exit;
        }
        if ($user['role'] !== 'client') {
            http_response_code(403);
            exit('Seuls les clients peuvent réserver un objet.');
        }
    }
    if (in_array($path, ['mes-reservations', 'messages'], true) && !Auth::user()) {
        header('Location: ' . $baseUrl . '/connexion', true, 302);
        exit;
    }
    if ($path === 'premium') {
        $user = Auth::user();
        if (!$user || $user['role'] !== 'partenaire') {
            http_response_code(403);
            exit('Cette page est réservée aux partenaires.');
        }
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
