<?php
declare(strict_types=1);

define('APP_NAME', 'Gaming Rent');
define('APP_DEBUG', getenv('APP_DEBUG') === '1');
define('SESSION_NAME', 'gamingrent_session');
define('TWO_FA_MINUTES', 10);

// Journal local optionnel des codes 2FA.
define('MAIL_LOG', dirname(__DIR__) . '/uploads/logs/mail.log');
