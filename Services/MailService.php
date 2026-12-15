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

    public static function sendRecoveryEmailVerification(string $recipient, string $token): void
    {
        $base = getenv('APP_URL') ?: (APP_DEBUG ? 'http://localhost:8001' : '');
        if (!filter_var($base, FILTER_VALIDATE_URL) || (!APP_DEBUG && !str_starts_with($base, 'https://'))) {
            throw new RuntimeException('APP_URL invalide.');
        }
        $link = rtrim($base, '/') . '/mot-de-passe-oublie#verify-recovery-email=' . $token;
        if (self::localMode()) {
            if (!self::writeLog($recipient, 'VERIFY RECOVERY EMAIL ' . $link)) {
                throw new RuntimeException('Journal local inaccessible.');
            }
            return;
        }
        self::send($recipient, 'Gaming Rent - Vérification de l’adresse de récupération',
            "Ouvrez ce lien pour confirmer votre adresse de récupération (24 heures) :\n{$link}\nSi vous n'avez rien demandé, ignorez ce message.");
    }

    public static function sendMessageNotification(
        string $recipient,
        string $senderName,
        string $itemName,
        int $conversationId
    ): bool {
        $base = getenv('APP_URL') ?: (APP_DEBUG ? 'http://localhost:8001' : '');
        if (!filter_var($base, FILTER_VALIDATE_URL) || (!APP_DEBUG && !str_starts_with($base, 'https://'))) {
            throw new RuntimeException('APP_URL invalide.');
        }
        $link = rtrim($base, '/') . '/messages?conversation_id=' . $conversationId;
        if (self::localMode()) {
            if (!self::writeLog($recipient, 'MESSAGE NOTIFICATION ' . $link)) {
                throw new RuntimeException('Journal local inaccessible.');
            }
            return false;
        }
        self::send($recipient, 'Gaming Rent - Nouveau message',
            "{$senderName} vous a envoyé un message au sujet de « {$itemName} ».\nConsultez la conversation :\n{$link}");
        return true;
    }

    public static function sendReservationConfirmation(string $recipient, array $details): bool
    {
        if (self::localMode()) {
            if (!self::writeLog($recipient, 'RESERVATION CONFIRMED #' . (int) $details['reservation_id'])) {
                throw new RuntimeException('Journal local inaccessible.');
            }
            return false;
        }

        $clientName = trim($details['client_prenom'] . ' ' . $details['client_nom']);
        $clientAddress = $details['client_adresse'] ?: 'Non renseignée';
        $deliveryAddress = $details['adresse_livraison'] ?: 'Non applicable';
        $deliveryMode = $details['livraison'] ? 'Livraison' : 'Retrait sur place';
        $deliveryFee = $details['livraison']
            ? number_format((float) $details['frais_livraison'], 2, ',', ' ') . ' MAD (une seule fois)'
            : '0 MAD';
        $body = implode("\n", [
            "La réservation #{$details['reservation_id']} de « {$details['objet']} » vient d’être confirmée.",
            '',
            'Informations du client :',
            "Nom : {$clientName}",
            "E-mail : {$details['client_email']}",
            'Téléphone : ' . ($details['client_telephone'] ?: 'Non renseigné'),
            "Adresse du compte : {$clientAddress}",
            '',
            'Détails de la location :',
            'Du ' . $details['date_debut']
                . ($details['heure_debut'] ? ' à ' . $details['heure_debut'] : '')
                . ' au ' . $details['date_fin']
                . ($details['heure_fin'] ? ' à ' . $details['heure_fin'] : ''),
            "Mode de remise : {$deliveryMode}",
            "Frais de livraison : {$deliveryFee}",
            "Adresse de livraison : {$deliveryAddress}",
            '',
            'Ces informations sont confidentielles et destinées au traitement de cette réservation.',
        ]);
        self::send($recipient, 'Gaming Rent - Réservation confirmée', $body);
        return true;
    }

    // Courriel contenant un lien vers une page de l'application.
    public static function sendAppLink(string $recipient, string $subject, string $text, string $path): bool
    {
        $base = getenv('APP_URL') ?: (APP_DEBUG ? 'http://localhost:8001' : '');
        if (!filter_var($base, FILTER_VALIDATE_URL) || (!APP_DEBUG && !str_starts_with($base, 'https://'))) {
            throw new RuntimeException('APP_URL invalide.');
        }
        $link = rtrim($base, '/') . '/' . $path;
        if (self::localMode()) {
            if (!self::writeLog($recipient, $subject . ' ' . $link)) {
                throw new RuntimeException('Journal local inaccessible.');
            }
            return false;
        }
        self::send($recipient, 'Gaming Rent - ' . $subject, $text . "\n" . $link);
        return true;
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

        try {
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
        } catch (\PHPMailer\PHPMailer\Exception $error) {
            throw new RuntimeException('Courriel impossible à envoyer.', 0, $error);
        }
    }

    public static function localMode(): bool
    {
        return getenv('MAIL_MODE') === 'log' && self::canLog();
    }

    private static function canLog(): bool
    {
        if (!APP_DEBUG || getenv('MAIL_LOG_CODES') !== '1') {
            return false;
        }
        // En ligne de commande (tâches planifiées), l'exécution est locale par nature.
        return PHP_SAPI === 'cli' || (PHP_SAPI === 'cli-server'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'], true));
    }

    private static function writeLog(string $recipient, string $code): bool
    {
        $entry = date('c') . ' | ' . $recipient . ' | ' . $code . PHP_EOL;
        return @file_put_contents(MAIL_LOG, $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}
