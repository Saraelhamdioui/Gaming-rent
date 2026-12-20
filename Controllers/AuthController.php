<?php

declare(strict_types=1);
//AuthController.php vérifie l'adresse e-mail et limite les tentatives.
require_once __DIR__ . '/../Models/TwoFactorCode.php';
require_once __DIR__ . '/../Models/AuthRateLimit.php';
require_once __DIR__ . '/../Models/PasswordReset.php';
require_once __DIR__ . '/../Services/MailService.php';

final class AuthController extends Controller
{
    // Identifie l'action demandée par l'utilisateur.
    // Vérifie la ressource et la méthode HTTP.
    // Protège les requêtes POST contre certaines requêtes intersites.
    // Dirige chaque action vers la méthode correspondante.
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'auth' || count($parts) !== 2) {
            return;
        }
        // Refuser les requêtes POST intersites émises par un navigateur.
        if ($method === 'POST' && isset($_SERVER['HTTP_ORIGIN'])) {
            $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
            $expected = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '');
            if ($_SERVER['HTTP_ORIGIN'] !== $expected) {
                Response::error('Origine de la requête interdite.', 403);
            }
        }
        switch ($method . ' ' . $parts[1]) {
            case 'POST register':
                $this->register($data);
                break;
            case 'POST login':
                $this->login($data);
                break;
            case 'POST verify-2fa':
                $this->verify($data);
                break;
            case 'POST resend-2fa':
                $this->resend();
                break;
            case 'POST forgot-password':
                $this->forgot($data);
                break;
            case 'POST reset-password':
                $this->reset($data);
                break;
            case 'POST change-password':
                $this->change($data);
                break;
            case 'POST logout':
                Auth::logout();
                Response::ok(null, 'Déconnexion réussie.');
            case 'GET me':
                $user = Auth::requireUser();
                Response::ok((new User($this->db))->find((int) $user['id']));
        }
    }

    // Gère l'inscription d'un nouvel utilisateur.
    // Limite les inscriptions répétées depuis une même adresse IP.
    // Valide les informations saisies et vérifie leur format.
    // Vérifie que l'e-mail et le surnom ne sont pas déjà utilisés.
    // Crée le compte dans la base de données.
    // Conserver les validations et le contrat API de l'inscription déjà testée.
    private function register(array $data): void
    {
        // Limiter la création automatisée de comptes par adresse IP.
        (new AuthRateLimit($this->db))->check('register-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 20);
        $errors = [];
        foreach (['nom' => 80, 'prenom' => 80, 'surnom' => 50] as $field => $max) {
            if (!Validator::text($data[$field] ?? null, 1, $max)) {
                $errors[$field] = "Champ invalide (1 à {$max} caractères).";
            } else {
                $data[$field] = trim($data[$field]);
            }
        }
        if (!is_string($data['email'] ?? null) || !Validator::email(trim($data['email']))) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } else {
            $data['email'] = strtolower(trim($data['email']));
        }
        if (!Validator::password($data['mot_de_passe'] ?? null)) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères et ne pas dépasser 72 octets.';
        }
        if (!isset($errors['surnom']) && ContactPrivacy::containsContactDetails($data['surnom'])) {
            $errors['surnom'] = 'Le surnom ne doit pas contenir de coordonnées.';
        }
        $role = $data['role'] ?? 'client';
        if (!in_array($role, ['client', 'partenaire'], true)) {
            $errors['role'] = 'Type de compte non autorisé.';
        }
        foreach (['telephone' => 20, 'adresse' => 255, 'ville' => 80] as $field => $max) {
            $value = $data[$field] ?? null;
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $data[$field] = null;
            } elseif (!Validator::text($value, 1, $max)) {
                $errors[$field] = 'Valeur invalide.';
            } else {
                $data[$field] = trim($value);
            }
        }
        if (!isset($errors['telephone']) && $data['telephone'] !== null && !Validator::phone($data['telephone'])) {
            $errors['telephone'] = 'Numéro de téléphone invalide.';
        }
        if ($errors) {
            Response::error('Veuillez vérifier les informations saisies.', 422, $errors);
        }
        $model = new User($this->db);
        if ($model->findByEmail($data['email'])) {
            Response::error('Cette adresse e-mail est déjà utilisée.', 409);
        }
        if ($model->findByNickname($data['surnom'])) {
            Response::error('Ce surnom est déjà utilisé.', 409);
        }
        $allowed = array_intersect_key($data, array_flip(['nom', 'prenom', 'surnom', 'email', 'mot_de_passe', 'telephone', 'adresse', 'ville']));
        $allowed['role'] = $role;
        try {
            $id = $model->create($allowed);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Cet e-mail ou ce surnom est déjà utilisé.', 409);
            }
            throw $e;
        }
        Response::ok(['id' => $id], 'Compte créé avec succès.', 201);
    }

    // Gère la connexion de l'utilisateur.
    // Vérifie les informations de connexion.
    // Limite les tentatives de connexion par IP et par e-mail.
    // Vérifie le mot de passe avec password_verify().
    // Si le mot de passe est correct, lance la vérification 2FA.
    private function login(array $data): void
    {
        Auth::start();
        if (Auth::user()) {
            Response::error('Vous êtes déjà connecté.', 409);
        }
        // Toute nouvelle tentative abandonne une préauthentification précédente.
        unset($_SESSION['pending_2fa']);
        $email = $data['email'] ?? null;
        $password = $data['mot_de_passe'] ?? null;
        if (!is_string($email) || !Validator::email(trim($email)) || !is_string($password) || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            Response::error('Email ou mot de passe incorrect.', 401);
        }
        $email = strtolower(trim($email));
        $limiter = new AuthRateLimit($this->db);
        $limiter->check('login-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 40);
        $limiter->check('login-email:' . $email, 10);
        $users = new User($this->db);
        $user = $users->findByEmail($email) ?? $users->findByVerifiedRecoveryEmail($email);
        // Hachage factice pour éviter une différence grossière de temps de réponse.
        $hash = $user['mot_de_passe'] ?? '$2y$12$5I0c0AORB2zelayVZP/sG.7/X1aWzw95b8VPCNlypXM6UjjCZuGoO';
        $valid = password_verify($password, $hash);
        if (!$user || !$valid) {
            Response::error('Email ou mot de passe incorrect.', 401);
        }
        if (!($user['actif'] ?? true)) {
            Response::error('Ce compte est désactivé.', 403);
        }
        $this->sendCode($user, hash('sha256', $user['mot_de_passe']));
    }

    // Génère un code de vérification 2FA à 6 chiffres.
    // Enregistre le code dans la base de données.
    // Envoie le code à l'utilisateur par e-mail.
    // Crée une session temporaire après l'envoi du code.
    // L'utilisateur doit saisir ce code pour terminer sa connexion.
    private function sendCode(array $user, string $fingerprint): never
    {
        $id = (int) $user['id'];
        (new AuthRateLimit($this->db))->check('otp-issue:' . $id, 5);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $model = new TwoFactorCode($this->db);
        $codeId = $model->issue($id, $code, $fingerprint);
        // Envoyer réellement le code avant d'autoriser la préauthentification.
        try {
            $logged = MailService::sendVerificationCode($user['email'], $code);
        } catch (Throwable $e) {
            $model->invalidate($codeId);
            $smtpError = $e->getPrevious();
            $logMessage = APP_DEBUG
                ? ($smtpError ? $smtpError->getMessage() : $e->getMessage())
                : 'échec de l’envoi SMTP.';
            error_log('Gaming Rent : ' . $logMessage);
            Response::error('Impossible d’envoyer le code. Veuillez réessayer.', 503);
        }
        Auth::beginPending($id, $codeId, $fingerprint);
        Response::ok([
            'requires_2fa' => true,
            'test_mode' => MailService::localMode(),
            'local_log' => $logged,
            'resend_after' => 120
        ], MailService::localMode() ? 'Code de vérification généré.' : 'Code de vérification envoyé.');
    }

    // Vérifie le code 2FA saisi par l'utilisateur.
    // Limite le nombre de tentatives de vérification.
    // Si le code est correct, récupère les informations de l'utilisateur
    // et finalise la connexion.
    private function verify(array $data): void
    {
        $pending = Auth::pending();
        $code = $data['code'] ?? null;
        (new AuthRateLimit($this->db))->check('otp-verify:' . $pending['user_id'], 15);
        if (!is_string($code) || preg_match('/\A[0-9]{6}\z/', $code) !== 1) {
            Auth::failedCode();
        }
        $model = new TwoFactorCode($this->db);
        if (!$model->consume($pending['user_id'], $pending['code_id'], $code)) {
            Auth::failedCode();
        }
        $user = (new User($this->db))->find($pending['user_id']);
        if (!$user) {
            Auth::logout();
            Response::error('Authentification impossible.', 401);
        }
        Auth::login($user, $pending['fingerprint']);
        Response::ok(['user' => $user], 'Authentification réussie.');
    }

    // Permet de renvoyer un nouveau code 2FA.
    // Vérifie qu'au moins 120 secondes se sont écoulées
    // depuis l'envoi du précédent code.
    private function resend(): void
    {
        $pending = Auth::pending();
        if (time() - $pending['issued_at'] < 120) {
            Response::error('Attendez 120 secondes avant de renvoyer un code.', 429);
        }
        $user = (new User($this->db))->find($pending['user_id']);
        if (!$user) {
            Auth::logout();
            Response::error('Authentification impossible.', 401);
        }
        $this->sendCode($user, $pending['fingerprint']);
    }

    // Une réponse identique évite de confirmer publiquement l'existence du compte.
    private function forgot(array $data): void
    {
        $email = $data['email'] ?? null;
        if (!is_string($email) || !Validator::email(trim($email))) {
            Response::error('Adresse e-mail invalide.', 422);
        }
        $email = strtolower(trim($email));
        $limiter = new AuthRateLimit($this->db);
        $limiter->check('reset-request-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 15);
        $limiter->check('reset-request-email:' . $email, 3);
        $user = (new User($this->db))->findByEmail($email);
        if ($user) {
            $model = new PasswordReset($this->db);
            $token = $model->issue((int) $user['id']);
            try {
                MailService::sendPasswordReset($email, $token);
            } catch (Throwable $e) {
                $model->invalidate($token);
                error_log('Gaming Rent : échec de l’envoi du lien de récupération.');
            }
        }
        Response::ok(null, 'Un lien de récupération vous sera envoyé.');
    }

    private function newPassword(array $data): string
    {
        $password = $data['mot_de_passe'] ?? null;
        if (!Validator::password($password) || $password !== ($data['confirmation'] ?? null)) {
            Response::error('Choisissez un mot de passe valide (8 caractères minimum) et confirmez-le.', 422);
        }
        return $password;
    }

    private function reset(array $data): void
    {
        (new AuthRateLimit($this->db))->check('reset-use-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 20);
        $token = $data['token'] ?? null;
        if (!is_string($token) || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            Response::error('Lien invalide ou expiré.', 400);
        }
        $password = $this->newPassword($data);
        if (!(new PasswordReset($this->db))->reset($token, $password)) {
            Response::error('Lien invalide ou expiré.', 400);
        }
        Auth::logout();
        Response::ok(null, 'Mot de passe réinitialisé. Reconnectez-vous.');
    }

    private function change(array $data): void
    {
        $user = Auth::requireUser();
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($_SESSION['profile_csrf']) || !hash_equals($_SESSION['profile_csrf'], $token)) {
            Response::error('Requête non autorisée.', 403);
        }
        (new AuthRateLimit($this->db))->check('password-change:' . $user['id'], 5);
        $old = $data['ancien_mot_de_passe'] ?? null;
        if (!is_string($old) || $old === '' || strlen($old) > 72 || str_contains($old, "\0")) {
            Response::error('Mot de passe actuel incorrect.', 401);
        }
        $new = $this->newPassword($data);
        if ($old === $new) Response::error('Choisissez un mot de passe différent.', 422);
        if (!(new PasswordReset($this->db))->change((int) $user['id'], $old, $new)) {
            Response::error('Mot de passe actuel incorrect.', 401);
        }
        Auth::logout();
        Response::ok(null, 'Mot de passe modifié. Reconnectez-vous.');
    }
}
