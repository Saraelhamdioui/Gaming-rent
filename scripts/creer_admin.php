<?php
declare(strict_types=1);
// Crée un compte administrateur (impossible via l'inscription publique).
// Usage : php creer_admin.php email mot_de_passe surnom

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement.'); }
if ($argc < 4) exit("Usage : php creer_admin.php email mot_de_passe surnom\n");

require_once dirname(__DIR__) . '/Config/config.php';
require_once dirname(__DIR__) . '/Config/database.php';
require_once dirname(__DIR__) . '/Models/User.php';

[, $email, $password, $surnom] = $argv;
if (strlen($password) < 8) exit("Le mot de passe doit contenir au moins 8 caractères.\n");

$id = (new User(Database::connection()))->create([
    'nom' => 'Admin', 'prenom' => 'Admin', 'surnom' => $surnom,
    'email' => $email, 'mot_de_passe' => $password, 'role' => 'admin',
]);
echo "Admin créé (id {$id}).\n";
