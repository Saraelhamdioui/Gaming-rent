<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../Config/database.php';
require_once __DIR__ . '/../Models/Notification.php';

$db = Database::connection();
$db->beginTransaction();

try {
    $endingReservations = $db->query(
        "SELECT id
         FROM reservation
         WHERE statut IN ('confirmee', 'en_cours')
           AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) <= NOW()
         FOR UPDATE"
    )->fetchAll(PDO::FETCH_COLUMN);

    $expire = $db->prepare(
        "UPDATE reservation
         SET statut = 'expiree'
         WHERE statut = 'en_attente'
           AND (
               date_creation <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
               OR TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) <= NOW()
           )"
    );
    $expire->execute();

    $finish = $db->prepare(
        "UPDATE reservation
         SET statut = 'terminee'
         WHERE statut IN ('confirmee', 'en_cours')
           AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) <= NOW()"
    );
    $finish->execute();

    $db->commit();
    foreach ($endingReservations as $reservationId) {
        Notification::safeReservationFinished($db, (int) $reservationId);
    }
    printf(
        "Demandes expirees : %d; reservations terminees : %d\n",
        $expire->rowCount(),
        $finish->rowCount()
    );
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}
