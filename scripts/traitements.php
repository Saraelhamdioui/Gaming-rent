<?php
declare(strict_types=1);
// Tâches automatiques, à planifier toutes les 15 minutes : php scripts/traitements.php
// Publie les avis arrivés à échéance et envoie les e-mails en attente.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI uniquement.');
}

$root = dirname(__DIR__);
require_once $root . '/Config/config.php';
require_once $root . '/Config/database.php';
require_once $root . '/Services/ContactPrivacy.php';
require_once $root . '/Services/MailService.php';
require_once $root . '/Models/Evaluation.php';
require_once $root . '/Models/Notification.php';

$db = Database::connection();
$reviews = new Evaluation($db);
$published = $reviews->publishDue();

$reminders = 0;
foreach ($reviews->pendingReminders() as $row) {
    $ids = [(int) $row['reservation_id'], (int) $row['utilisateur_id']];
    if (!$reviews->claimReminder(...$ids)) {
        continue;
    }
    try {
        MailService::sendAppLink(
            $row['email'],
            'Évaluez votre location',
            "La location de « {$row['objet']} » est terminée. Donnez votre avis :",
            'evaluer?reservation=' . $ids[0]
        );
        $reminders++;
    } catch (RuntimeException $error) {
        // L'envoi sera retenté au prochain passage.
        $reviews->releaseReminder(...$ids);
        fwrite(STDERR, $error->getMessage() . "\n");
    }
}
$notifications = new Notification($db);
Notification::safeSyncEvaluationReminders($db);
$sent = 0;
foreach ($notifications->pendingEmails() as $row) {
    $id = (int) $row['id'];
    if (!$notifications->claimEmail($id)) {
        continue;
    }
    try {
        $label = $row['type'] === 'ajout' ? 'Nouvelle annonce' : 'Annonce modifiée';
        MailService::sendAppLink($row['email'], $label, "$label : « {$row['objet']} ».", 'notifications');
        $sent++;
    } catch (RuntimeException $error) {
        $notifications->releaseEmail($id);
        fwrite(STDERR, $error->getMessage() . "\n");
    }
}
echo "Avis publiés : $published ; rappels : $reminders ; notifications : $sent\n";
