<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/RecoveryEmail.php';
require_once __DIR__ . '/../Models/AuthRateLimit.php';
require_once __DIR__ . '/../Services/MailService.php';

final class ProfilController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'profile') {
            return;
        }
        if ($method === 'POST' && count($parts) === 2 && $parts[1] === 'recovery-email') {
            $this->requestRecoveryEmail($data);
        }
        if ($method === 'POST' && count($parts) === 2 && $parts[1] === 'verify-recovery-email') {
            $this->verifyRecoveryEmail($data);
        }
        if (count($parts) !== 1 || !in_array($method, ['GET', 'PATCH'], true)) {
            return;
        }

        // L'identifiant provient exclusivement de la session authentifiée.
        $sessionUser = Auth::requireUser();
        $userId = (int) $sessionUser['id'];
        $model = new User($this->db);
        $user = $model->find($userId);
        if (!$user) {
            Auth::logout();
            Response::error('Authentification requise.', 401);
        }

        // Jeton lié à la session, jamais transmis dans une URL.
        $_SESSION['profile_csrf'] ??= bin2hex(random_bytes(32));
        if ($method === 'GET') {
            $user['email_recuperation_pending'] = (new RecoveryEmail($this->db))->pendingForUser($userId);
            Response::ok(['user' => $user, 'csrf_token' => $_SESSION['profile_csrf']]);
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['profile_csrf'], $token)) {
            Response::error('Requête non autorisée.', 403);
        }

        $required = ['nom' => 80, 'prenom' => 80, 'surnom' => 50];
        $optional = ['telephone' => 20, 'adresse' => 255, 'ville' => 80];
        $allowed = $required + $optional;
        if (!$data || array_diff_key($data, $allowed)) {
            Response::error('Champs absents ou non modifiables.', 422);
        }

        $changes = [];
        $errors = [];
        foreach ($data as $field => $value) {
            if (isset($optional[$field]) && ($value === null || (is_string($value) && trim($value) === ''))) {
                $changes[$field] = null;
            } elseif (!Validator::text($value, 1, $allowed[$field])) {
                $errors[$field] = 'Valeur invalide.';
            } else {
                $changes[$field] = trim($value);
            }
        }
        if (isset($changes['telephone']) && !Validator::phone($changes['telephone'])) {
            $errors['telephone'] = 'Numéro de téléphone invalide.';
        }
        if ($errors) {
            Response::error('Veuillez vérifier les informations saisies.', 422, $errors);
        }
        if (isset($changes['surnom']) && ContactPrivacy::containsContactDetails($changes['surnom'])) {
            Response::error('Le surnom ne doit pas contenir de coordonnées.', 422);
        }
        if (isset($changes['surnom'])) {
            $existing = $model->findByNickname($changes['surnom']);
            if ($existing && (int) $existing['id'] !== $userId) {
                Response::error('Ce surnom est déjà utilisé.', 409);
            }
        }
        try {
            $model->updateProfile($userId, $changes);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Ce surnom est déjà utilisé.', 409);
            }
            throw $e;
        }
        $updated = $model->find($userId);
        if (!$updated) {
            Auth::logout();
            Response::error('Authentification requise.', 401);
        }
        $_SESSION['user'] = $updated;
        Response::ok($updated, 'Profil modifié.');
    }

    private function requestRecoveryEmail(array $data): void
    {
        $sessionUser = Auth::requireUser();
        $userId = (int) $sessionUser['id'];
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($_SESSION['profile_csrf']) || !hash_equals($_SESSION['profile_csrf'], $token)) {
            Response::error('Requête non autorisée.', 403);
        }

        $email = $data['email'] ?? null;
        if (!is_string($email) || !Validator::email(trim($email))) {
            Response::error('Adresse e-mail de récupération invalide.', 422);
        }
        $email = strtolower(trim($email));

        (new AuthRateLimit($this->db))->check('recovery-email-user:' . $userId, 5);
        (new AuthRateLimit($this->db))->check('recovery-email-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 15);

        $model = new RecoveryEmail($this->db);
        try {
            $verificationToken = $model->issue($userId, $email);
        } catch (InvalidArgumentException $e) {
            Response::error($e->getMessage(), 409);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Cette adresse e-mail est déjà associée à un compte ou en cours de vérification.', 409);
            }
            throw $e;
        }

        try {
            MailService::sendRecoveryEmailVerification($email, $verificationToken);
        } catch (Throwable $e) {
            $model->invalidate($verificationToken);
            error_log('Gaming Rent : échec de l’envoi du lien de vérification de récupération.');
            Response::error('Impossible d’envoyer le lien de vérification. Réessayez plus tard.', 503);
        }

        Response::ok(null, 'Un lien de vérification a été envoyé à cette adresse.');
    }

    private function verifyRecoveryEmail(array $data): void
    {
        (new AuthRateLimit($this->db))->check('recovery-email-verify-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 15);
        $token = $data['token'] ?? null;
        if (!is_string($token) || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            Response::error('Lien invalide ou expiré.', 400);
        }

        try {
            $verified = (new RecoveryEmail($this->db))->verify($token);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Cette adresse e-mail est déjà associée à un compte.', 409);
            }
            throw $e;
        }
        if (!$verified) {
            Response::error('Lien invalide ou expiré.', 400);
        }
        Response::ok(null, 'Adresse e-mail de récupération vérifiée.');
    }
}
