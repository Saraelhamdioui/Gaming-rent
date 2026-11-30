<?php
declare(strict_types=1);

final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'path' => '/',
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax'
        ]);
        session_start();
    }

    public static function user(): ?array
    {
        self::start();
        $user = $_SESSION['user'] ?? null;
        if (!$user) return null;
        $fingerprint = self::passwordFingerprint((int) $user['id']);
        if (!$fingerprint || !hash_equals($fingerprint, $_SESSION['password_fingerprint'] ?? '')) {
            self::logout();
            return null;
        }
        // Un changement de rôle en base impose une nouvelle authentification.
        $current = (new User(Database::connection()))->find((int) $user['id']);
        if (!$current || $current['role'] !== $user['role']) {
            self::logout();
            return null;
        }
        $_SESSION['user'] = $current;
        return $current;
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            Response::error('Authentification requise.', 401);
        }
        return $user;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireUser();
        if (!in_array($user['role'], $roles, true)) {
            Response::error('Accès interdit.', 403);
        }
        return $user;
    }

    // Invalider les sessions après tout changement du mot de passe.
    public static function passwordFingerprint(int $id): ?string
    {
        $stmt = Database::connection()->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = ?');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) ? hash('sha256', $hash) : null;
    }

    // Le mot de passe seul ne crée jamais une session authentifiée.
    public static function beginPending(int $userId, int $codeId, string $fingerprint): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['pending_2fa'] = [
            'user_id' => $userId,
            'code_id' => $codeId,
            'fingerprint' => $fingerprint,
            'issued_at' => time(),
            'attempts' => 0
        ];
    }

    public static function pending(): array
    {
        self::start();
        $pending = $_SESSION['pending_2fa'] ?? null;
        if (!$pending || time() - $pending['issued_at'] >= TWO_FA_MINUTES * 60) {
            unset($_SESSION['pending_2fa']);
            Response::error('Veuillez recommencer la connexion.', 401);
        }
        if (!hash_equals($pending['fingerprint'] ?? '', self::passwordFingerprint((int) $pending['user_id']) ?? '')) {
            unset($_SESSION['pending_2fa']);
            Response::error('Veuillez recommencer la connexion.', 401);
        }
        return $pending;
    }

    public static function failedCode(): void
    {
        self::start();
        $_SESSION['pending_2fa']['attempts']++;
        if ($_SESSION['pending_2fa']['attempts'] >= 5) {
            unset($_SESSION['pending_2fa']);
            Response::error('Trop de tentatives. Recommencez la connexion.', 429);
        }
        Response::error('Code invalide ou expiré.', 401);
    }

    public static function login(array $user, string $fingerprint): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
        unset($user['mot_de_passe']);
        $_SESSION['user'] = $user;
        $_SESSION['password_fingerprint'] = $fingerprint;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        $params = session_get_cookie_params();
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite']
            ]);
        }
        session_destroy();
    }
}
