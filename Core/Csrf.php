<?php
declare(strict_types=1);

// Jeton CSRF lié à la session, transmis dans l'en-tête X-CSRF-Token.
final class Csrf
{
    public static function token(): string
    {
        Auth::start();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verify(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '');
        if (!hash_equals(self::token(), $sent)) {
            Response::error('Requête non autorisée.', 403);
        }
    }
}