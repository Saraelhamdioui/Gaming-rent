<?php
declare(strict_types=1);

final class ProfilController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'profile' || count($parts) !== 1 || !in_array($method, ['GET', 'PATCH'], true)) {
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
}
