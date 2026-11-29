<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class AuthController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'auth' && ($parts[1] ?? '') === 'register' && $method === 'POST') {
            Request::requireFields($data, ['nom','prenom','surnom','email','mot_de_passe']);
            if (!Validator::email((string)$data['email'])) Response::error('Adresse email invalide.',422);
            if (strlen((string)$data['mot_de_passe']) < 8) Response::error('Le mot de passe doit contenir au moins 8 caractères.',422);
            $role = $data['role'] ?? 'client';
            if (!in_array($role,['client','partenaire'],true)) Response::error('Rôle non autorisé à l’inscription.',422);
            $userModel = new User($db);
            if ($userModel->findByEmail($data['email'])) Response::error('Email déjà utilisé.',409);
            try { $newId = $userModel->create($data + ['role'=>$role]); }
            catch (PDOException $e) { Response::error('Surnom ou email déjà utilisé.',409); }
            Response::ok(['id'=>$newId], 'Compte créé.',201);
        }

        if ($resource === 'auth' && ($parts[1] ?? '') === 'login' && $method === 'POST') {
            Request::requireFields($data,['email','mot_de_passe']);
            $userModel = new User($db); $user = $userModel->findByEmail((string)$data['email']);
            if (!$user || !password_verify((string)$data['mot_de_passe'],$user['mot_de_passe'])) Response::error('Email ou mot de passe incorrect.',401);
            if ((int)$user['double_auth_active'] === 1) {
                $code = (string)random_int(100000,999999);
                $hash = password_hash($code,PASSWORD_DEFAULT);
                $expires = (new DateTime('+'.TWO_FA_MINUTES.' minutes'))->format('Y-m-d H:i:s');
                $s = $db->prepare('INSERT INTO code_2fa (utilisateur_id,code_hash,date_expiration) VALUES (?,?,?)');
                $s->execute([(int)$user['id'],$hash,$expires]);
                $mailBody = "Votre code de vérification : {$code}\nValable ".TWO_FA_MINUTES." minutes.";
                $sent = @mail($user['email'],'Code de vérification',$mailBody,'From: '.MAIL_FROM);
                if (!$sent) {
                    $log = MAIL_LOG;
                    file_put_contents($log, date('c')." | ".$user['email']." | ".$code.PHP_EOL, FILE_APPEND);
                }
                Response::ok(['requires_2fa'=>true,'user_id'=>(int)$user['id'],
                    'test_mode'=>!$sent], 'Code de vérification généré. En local, consultez uploads/logs/mail.log si aucun email n’arrive.');
            }
            Auth::login($user);
            Response::ok(['user'=>$userModel->find((int)$user['id'])],'Connexion réussie.');
        }

        if ($resource === 'auth' && ($parts[1] ?? '') === 'verify-2fa' && $method === 'POST') {
            Request::requireFields($data,['user_id','code']);
            $s = $db->prepare('SELECT * FROM code_2fa WHERE utilisateur_id=? AND utilise=0 AND date_expiration>=NOW() ORDER BY id DESC LIMIT 1');
            $s->execute([(int)$data['user_id']]); $record = $s->fetch();
            if (!$record || !password_verify((string)$data['code'],$record['code_hash'])) Response::error('Code invalide ou expiré.',401);
            $db->prepare('UPDATE code_2fa SET utilise=1 WHERE id=?')->execute([(int)$record['id']]);
            $user = (new User($db))->find((int)$data['user_id']);
            if (!$user) Response::error('Utilisateur introuvable.',404);
            Auth::login($user);
            Response::ok(['user'=>$user],'Authentification réussie.');
        }

        if ($resource === 'auth' && ($parts[1] ?? '') === 'logout' && $method === 'POST') { Auth::logout(); Response::ok(null,'Déconnexion réussie.'); }
        if ($resource === 'auth' && ($parts[1] ?? '') === 'me' && $method === 'GET') {
            $u=Auth::requireUser(); Response::ok((new User($db))->find((int)$u['id']));
        }
    }
}
