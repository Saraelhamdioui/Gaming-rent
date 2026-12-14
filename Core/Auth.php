<?php
//gère les sessions et l'authentification
declare(strict_types=1);

final class Auth
{
    // Démarre une session sécurisée pour identifier l'utilisateur.
    // Configure le cookie de session pour limiter les risques de vol de session.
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

    // Récupère l'utilisateur connecté depuis la session.
    // Vérifie que le mot de passe et le rôle de l'utilisateur
    // n'ont pas changé depuis sa connexion.
    // Si une vérification échoue, la session est fermée.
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
        if (!$current || $current['role'] !== $user['role'] || !$current['actif']) {
            self::logout();
            return null;
        }
        $_SESSION['user'] = $current;
        return $current;
    }

    // Vérifie que l'utilisateur est authentifié.
    // Si aucune session valide n'existe, retourne une erreur 401.
    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            Response::error('Authentification requise.', 401);
        }
        return $user;
    }

    // Vérifie que l'utilisateur connecté possède l'un des rôles autorisés.
    // Si son rôle n'est pas autorisé, retourne une erreur 403.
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

    // Crée une session temporaire après la vérification du mot de passe.
    // Il doit valider le code de vérification 2FA.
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

    // Récupère la session temporaire de vérification 2FA.
    // Vérifie que la session n'a pas expiré et que le mot de passe
    // n'a pas changé depuis le début de l'authentification.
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

    // Compte les tentatives de saisie incorrectes du code 2FA.
    // Après 5 tentatives échouées, la session temporaire est supprimée.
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

    // Finalise la connexion après la vérification du code 2FA.
    // Régénère l'identifiant de session et enregistre les informations
    // de l'utilisateur sans stocker son mot de passe.
    public static function login(array $user, string $fingerprint): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
        unset($user['mot_de_passe']);
        $_SESSION['user'] = $user;
        $_SESSION['password_fingerprint'] = $fingerprint;
    }

    // Déconnecte l'utilisateur.
    // Supprime les données de session, expire le cookie
    // et détruit la session côté serveur.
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
