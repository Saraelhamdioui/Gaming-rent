<?php
declare(strict_types=1);
// Crée un compte administrateur (impossible via l'inscription publique).
// Usage : php creer_admin.php email mot_de_passe surnom

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement.'); }
if ($argc < 4) exit("Usage : php creer_admin.php email mot_de_passe surnom\n");

require_once dirname(__DIR__) . '/Config/config.php';
require_once dirname(__DIR__) . '/Config/database.php';
require_once dirname(__DIR__) . '/Models/User.php';
require_once dirname(__DIR__) . '/Core/Validator.php';

[, $email, $password, $surnom] = $argv;
if (!Validator::password($password) || !Validator::email($email) || !Validator::text($surnom, 1, 50)) {
    fwrite(STDERR, "Email, surnom ou mot de passe invalide.\n");
    exit(1);
}

$id = (new User(Database::connection()))->create([
    'nom' => 'Admin', 'prenom' => 'Admin', 'surnom' => $surnom,
    'email' => $email, 'mot_de_passe' => $password, 'role' => 'admin',
]);
echo "Admin créé (id {$id}).\n";
