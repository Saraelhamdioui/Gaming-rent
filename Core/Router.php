<?php
declare(strict_types=1);

final class Router
{
    // Association des ressources aux contrôleurs disponibles.
    private const CONTROLLERS = [
        'auth' => AuthController::class,
        'profile' => ProfilController::class,
        'espace' => EspaceController::class,
        'annonces' => AnnonceController::class,
        'catalogue' => CatalogueController::class,
        'reservations' => ReservationController::class,
        'messages' => MessagesController::class,
        'favoris' => FavoriController::class,
        'premium' => PremiumController::class
    ];

    // Récupérer le chemin demandé.
    public static function path(): string
    {
        $path = trim(
            (string) parse_url(
                $_SERVER['REQUEST_URI'] ?? '/',
                PHP_URL_PATH
            ),
            '/'
        );

        $base = trim(
            str_replace(
                '\\',
                '/',
                dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')
            ),
            '/'
        );

        // Prendre en charge l'installation dans un sous-dossier Apache.
        if (
            PHP_SAPI !== 'cli-server'
            && $base !== ''
            && $base !== '.'
            && ($path === $base || str_starts_with($path, $base . '/'))
        ) {
            $path = trim(substr($path, strlen($base)), '/');
        }

        return $path;
    }

    // Transmettre la requête au contrôleur correspondant.
    public static function dispatch(string $path): void
    {
        $parts = $path === '' ? [] : explode('/', $path);
        $resource = $parts[0] ?? '';

        $class = self::CONTROLLERS[$resource] ?? null;

        if ($class === null) {
            Response::error('Route introuvable.', 404);
        }

        $id = isset($parts[1]) && ctype_digit($parts[1])
            ? (int) $parts[1]
            : null;

        $controller = new $class(Database::connection());

        $controller->handle(
            $resource,
            Request::method(),
            $parts,
            $id,
            Request::body()
        );

        Response::error('Route introuvable.', 404);
    }
}