<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    // Envoyer par SMTP, puis conserver une copie uniquement sur demande locale.
    public static function sendVerificationCode(string $recipient, string $code): bool
    {
        // Le mode local doit être activé explicitement sur localhost.
        if (self::localMode()) {
            if (!self::writeLog($recipient, $code)) {
                throw new RuntimeException('Journal local inaccessible.');
            }
            return true;
        }

        self::send($recipient, 'Gaming Rent - Code de vérification',
            "Votre code de vérification : {$code}\nValable " . TWO_FA_MINUTES . " minutes.\nNe communiquez pas ce code.");

        // Ne jamais journaliser les codes en production.
        if (!self::canLog()) {
            return false;
        }
        return self::writeLog($recipient, $code);
    }

    // Le jeton de récupération n'est jamais journalisé en mode SMTP.
    public static function sendPasswordReset(string $recipient, string $token): void
    {
        $base = getenv('APP_URL') ?: (APP_DEBUG ? 'http://localhost:8001' : '');
        if (!filter_var($base, FILTER_VALIDATE_URL) || (!APP_DEBUG && !str_starts_with($base, 'https://'))) {
            throw new RuntimeException('APP_URL invalide.');
        }
        $link = rtrim($base, '/') . '/mot-de-passe-oublie#token=' . $token;
        if (self::localMode()) {
            if (!self::writeLog($recipient, 'RESET ' . $link)) {
                throw new RuntimeException('Journal local inaccessible.');
            }
            return;
        }
        self::send($recipient, 'Gaming Rent - Réinitialisation du mot de passe',
            "Ouvrez ce lien pour choisir un nouveau mot de passe (15 minutes) :\n{$link}\nSi vous n'avez rien demandé, ignorez ce message.");
    }

    private static function send(string $recipient, string $subject, string $body): void
    {
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('PHPMailer non installé.');
        }
        require_once $autoload;

        $username = getenv('SMTP_USER') ?: '';
        $password = getenv('SMTP_PASS') ?: '';
        if ($username === '' || $password === '') {
            throw new RuntimeException('Identifiants SMTP manquants.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->Port = 587;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 15;
        $mail->setFrom($username, APP_NAME);
        $mail->addAddress($recipient);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();
    }

    public static function localMode(): bool
    {
        return getenv('MAIL_MODE') === 'log' && self::canLog();
    }

    private static function canLog(): bool
    {
        return APP_DEBUG && PHP_SAPI === 'cli-server'
            && getenv('MAIL_LOG_CODES') === '1'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'], true);
    }

    private static function writeLog(string $recipient, string $code): bool
    {
        $entry = date('c') . ' | ' . $recipient . ' | ' . $code . PHP_EOL;
        return @file_put_contents(MAIL_LOG, $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}
