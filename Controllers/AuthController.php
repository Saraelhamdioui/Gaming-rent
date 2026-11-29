<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public function handle(
        string $resource,
        string $method,
        array $parts,
        ?int $id,
        array $data
    ): void {
        $db = $this->db;
        $action = $parts[1] ?? '';

        // ==============================
        // INSCRIPTION
        // ==============================
        if ($resource === 'auth' && $action === 'register' && $method === 'POST') {
            $this->register($data);
        }

        // ==============================
        // CONNEXION
        // ==============================
        if ($resource === 'auth' && $action === 'login' && $method === 'POST') {
            Request::requireFields($data, ['email', 'mot_de_passe']);

            $userModel = new User($db);
            $user = $userModel->findByEmail((string) $data['email']);

            if (!$user || !password_verify(
                (string) $data['mot_de_passe'],
                $user['mot_de_passe']
            )) {
                Response::error('Email ou mot de passe incorrect.', 401);
            }

            if ((int) $user['double_auth_active'] === 1) {
                $code = (string) random_int(100000, 999999);
                $hash = password_hash($code, PASSWORD_DEFAULT);

                $expires = (new DateTime(
                    '+' . TWO_FA_MINUTES . ' minutes'
                ))->format('Y-m-d H:i:s');

                $stmt = $db->prepare(
                    'INSERT INTO code_2fa
                    (utilisateur_id, code_hash, date_expiration)
                    VALUES (?, ?, ?)'
                );

                $stmt->execute([
                    (int) $user['id'],
                    $hash,
                    $expires
                ]);

                $mailBody = "Votre code de vérification : {$code}\n"
                    . "Valable " . TWO_FA_MINUTES . " minutes.";

                $sent = @mail(
                    $user['email'],
                    'Code de vérification',
                    $mailBody,
                    'From: ' . MAIL_FROM
                );

                if (!$sent) {
                    file_put_contents(
                        MAIL_LOG,
                        date('c') . ' | '
                        . $user['email'] . ' | '
                        . $code . PHP_EOL,
                        FILE_APPEND
                    );
                }

                Response::ok([
                    'requires_2fa' => true,
                    'user_id' => (int) $user['id'],
                    'test_mode' => !$sent
                ], 'Code de vérification généré.');
            }

            Auth::login($user);

            Response::ok([
                'user' => $userModel->find((int) $user['id'])
            ], 'Connexion réussie.');
        }

        // ==============================
        // VERIFICATION 2FA
        // ==============================
        if ($resource === 'auth' && $action === 'verify-2fa' && $method === 'POST') {
            Request::requireFields($data, ['user_id', 'code']);

            $stmt = $db->prepare(
                'SELECT * FROM code_2fa
                 WHERE utilisateur_id = ?
                 AND utilise = 0
                 AND date_expiration >= NOW()
                 ORDER BY id DESC
                 LIMIT 1'
            );

            $stmt->execute([(int) $data['user_id']]);
            $record = $stmt->fetch();

            if (!$record || !password_verify(
                (string) $data['code'],
                $record['code_hash']
            )) {
                Response::error('Code invalide ou expiré.', 401);
            }

            $db->prepare(
                'UPDATE code_2fa SET utilise = 1 WHERE id = ?'
            )->execute([(int) $record['id']]);

            $user = (new User($db))->find((int) $data['user_id']);

            if (!$user) {
                Response::error('Utilisateur introuvable.', 404);
            }

            Auth::login($user);

            Response::ok([
                'user' => $user
            ], 'Authentification réussie.');
        }

        // ==============================
        // DECONNEXION
        // ==============================
        if ($resource === 'auth' && $action === 'logout' && $method === 'POST') {
            Auth::logout();

            Response::ok(null, 'Déconnexion réussie.');
        }

        // ==============================
        // UTILISATEUR CONNECTE
        // ==============================
        if ($resource === 'auth' && $action === 'me' && $method === 'GET') {
            $user = Auth::requireUser();

            Response::ok(
                (new User($db))->find((int) $user['id'])
            );
        }
    }

    // Valider et enregistrer un nouveau compte.
    private function register(array $data): void
    {
        $errors = [];

        // Respecter les longueurs définies dans la base.
        $fields = [
            'nom' => 80,
            'prenom' => 80,
            'surnom' => 50
        ];

        foreach ($fields as $field => $max) {
            if (!Validator::text($data[$field] ?? null, 1, $max)) {
                $errors[$field] = "Champ invalide (1 à {$max} caractères).";
            } else {
                $data[$field] = trim($data[$field]);
            }
        }

        // Validation de l'adresse e-mail.
        if (
            !is_string($data['email'] ?? null)
            || !Validator::email(trim($data['email']))
        ) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } else {
            $data['email'] = strtolower(trim($data['email']));
        }

        // Validation du mot de passe.
        if (!Validator::password($data['mot_de_passe'] ?? null)) {
            $errors['mot_de_passe'] =
                'Le mot de passe doit contenir au moins 8 caractères '
                . 'et ne pas dépasser 72 octets.';
        }

        // Seuls les comptes Client et Partenaire sont autorisés.
        $role = $data['role'] ?? 'client';

        if (!in_array($role, ['client', 'partenaire'], true)) {
            $errors['role'] = 'Type de compte non autorisé.';
        }

        // Validation des champs facultatifs.
        $optionalFields = [
            'telephone' => 20,
            'adresse' => 255,
            'ville' => 80
        ];

        foreach ($optionalFields as $field => $max) {
            $value = $data[$field] ?? null;

            if ($value === null || (is_string($value) && trim($value) === '')) {
                $data[$field] = null;
                continue;
            }

            if (!Validator::text($value, 1, $max)) {
                $errors[$field] = 'Valeur invalide.';
            } else {
                $data[$field] = trim($value);
            }
        }

        if (
            !isset($errors['telephone'])
            && $data['telephone'] !== null
            && !Validator::phone($data['telephone'])
        ) {
            $errors['telephone'] = 'Numéro de téléphone invalide.';
        }

        // Retourner toutes les erreurs du formulaire.
        if (!empty($errors)) {
            Response::error('Veuillez vérifier les informations saisies.', 422, $errors);
        }

        $userModel = new User($this->db);

        // Vérifier l'unicité de l'e-mail.
        if ($userModel->findByEmail($data['email'])) {
            Response::error('Cette adresse e-mail est déjà utilisée.', 409);
        }

        // Vérifier l'unicité du surnom.
        if ($userModel->findByNickname($data['surnom'])) {
            Response::error('Ce surnom est déjà utilisé.', 409);
        }

        // Sélectionner uniquement les données autorisées.
        $userData = [
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'surnom' => $data['surnom'],
            'email' => $data['email'],
            'mot_de_passe' => $data['mot_de_passe'],
            'telephone' => $data['telephone'],
            'adresse' => $data['adresse'],
            'ville' => $data['ville'],
            'role' => $role
        ];

        try {
            $newId = $userModel->create($userData);
        } catch (PDOException $e) {
            // MySQL 1062 : violation d'une contrainte UNIQUE.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('Cet e-mail ou ce surnom est déjà utilisé.', 409);
            }

            // Transmettre les autres erreurs au gestionnaire global.
            throw $e;
        }

        Response::ok([
            'id' => $newId
        ], 'Compte créé avec succès.', 201);
    }
}