<?php
declare(strict_types=1);

define('APP_NAME', 'Gaming Rent');
define('APP_DEBUG', true); // Mettre false en production.
define('SESSION_NAME', 'gamingrent_session');
define('TWO_FA_MINUTES', 10);

// Pour activer l'envoi réel des codes 2FA, configurez le serveur mail PHP.
// En local XAMPP, vous pouvez tester les codes dans uploads/logs/mail.log.
define('MAIL_FROM', 'no-reply@gamingrent.local');

// Fichier journal des codes 2FA (mode local uniquement).
define('MAIL_LOG', dirname(__DIR__) . '/uploads/logs/mail.log');
