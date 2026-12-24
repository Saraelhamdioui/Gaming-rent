<?php
declare(strict_types=1);

final class Notification
{
    public function __construct(private PDO $db)
    {
    }

    public function subscriptions(int $clientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.id, s.ville, c.nom AS categorie FROM abonnement s
             LEFT JOIN categorie c ON c.id = s.categorie_id WHERE s.client_id = ? ORDER BY s.id'
        );
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    // Catégorie et ville vides = toutes les annonces.
    public function subscribe(int $clientId, ?int $categoryId, ?string $city): void
    {
        $exists = $this->db->prepare(
            'SELECT 1 FROM abonnement WHERE client_id = ? AND categorie_id <=> ? AND ville <=> ?'
        );
        $exists->execute([$clientId, $categoryId, $city]);
        if ($exists->fetchColumn() === false) {
            $this->db->prepare('INSERT INTO abonnement (client_id, categorie_id, ville) VALUES (?, ?, ?)')
                ->execute([$clientId, $categoryId, $city]);
        }
    }

    public function unsubscribe(int $clientId, int $id): void
    {
        $this->db->prepare('DELETE FROM abonnement WHERE id = ? AND client_id = ?')->execute([$id, $clientId]);
    }

    // $type : 'ajout' ou 'modification'. Une modification non lue n'est pas répétée.
    public function announce(int $announcementId, string $type): void
    {
        if (!in_array($type, ['ajout', 'modification'], true)) {
            throw new InvalidArgumentException('Type de notification d’annonce invalide.');
        }
        $repeat = $type === 'modification' ? ' AND n.lue = FALSE' : '';
        $this->db->prepare(
            "INSERT INTO notification (utilisateur_id, annonce_id, type)
             SELECT DISTINCT u.id, a.id, ?
             FROM annonce a
             JOIN objet o ON o.id = a.objet_id
             JOIN abonnement s ON (s.categorie_id IS NULL OR s.categorie_id = o.categorie_id)
                              AND (s.ville IS NULL OR s.ville = a.ville)
             JOIN utilisateur u ON u.id = s.client_id AND u.actif = TRUE AND u.role = 'client'
             WHERE a.id = ? AND a.statut = 'active'
               AND NOT EXISTS (SELECT 1 FROM notification n
                               WHERE n.utilisateur_id = u.id AND n.annonce_id = a.id AND n.type = ?$repeat)"
        )->execute([$type, $announcementId, $type]);

        if ($type === 'ajout') {
            $partner = $this->db->prepare(
                'SELECT o.partenaire_id FROM annonce a JOIN objet o ON o.id = a.objet_id WHERE a.id = ?'
            );
            $partner->execute([$announcementId]);
            $partnerId = $partner->fetchColumn();
            if ($partnerId !== false) {
                $this->insertEvent(
                    (int) $partnerId,
                    $announcementId,
                    null,
                    'annonce_publiee',
                    'annonce:' . $announcementId . ':publiee'
                );
            }
        }
    }

    // Une notification ne doit jamais empêcher la publication d'une annonce.
    public static function safeAnnounce(PDO $db, int $announcementId, string $type): void
    {
        try {
            (new self($db))->announce($announcementId, $type);
        } catch (PDOException $error) {
            error_log('Gaming Rent : notification impossible. ' . $error->getMessage());
        }
    }

    public static function safeReservationEvent(PDO $db, int $reservationId, string $type): void
    {
        try {
            (new self($db))->reservationEvent($reservationId, $type);
        } catch (PDOException $error) {
            error_log('Gaming Rent : notification de réservation impossible. ' . $error->getMessage());
        }
    }

    public static function safeReservationFinished(PDO $db, int $reservationId): void
    {
        try {
            (new self($db))->reservationFinished($reservationId);
        } catch (PDOException $error) {
            error_log('Gaming Rent : notification de fin de location impossible. ' . $error->getMessage());
        }
    }

    public static function safeEvaluationSubmitted(PDO $db, int $reservationId, int $authorId): void
    {
        try {
            (new self($db))->evaluationSubmitted($reservationId, $authorId);
        } catch (PDOException $error) {
            error_log('Gaming Rent : notification d’évaluation impossible. ' . $error->getMessage());
        }
    }

    public static function safeSyncEvaluationReminders(PDO $db): void
    {
        try {
            (new self($db))->syncEvaluationReminders();
        } catch (PDOException $error) {
            error_log('Gaming Rent : synchronisation des rappels d’évaluation impossible. ' . $error->getMessage());
        }
    }

    private function syncEvaluationReminders(): void
    {
        $this->db->exec(
            "UPDATE notification n
             SET n.lue = TRUE
             WHERE n.type = 'evaluation_a_faire'
               AND n.lue = FALSE
               AND EXISTS (
                    SELECT 1 FROM evaluation e
                    WHERE e.reservation_id = n.reservation_id
                      AND e.auteur_id = n.utilisateur_id
               )"
        );
        $this->db->exec(
            "INSERT IGNORE INTO notification (utilisateur_id, annonce_id, reservation_id, type, event_key)
             SELECT r.client_id, r.annonce_id, r.id, 'evaluation_a_faire',
                    CONCAT('reservation:', r.id, ':evaluation:', r.client_id)
             FROM reservation r
             WHERE (r.statut = 'terminee'
                    OR (r.statut = 'en_cours'
                        AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) <= NOW()))
               AND NOT EXISTS (
                    SELECT 1 FROM evaluation e
                    WHERE e.reservation_id = r.id AND e.auteur_id = r.client_id
               )
             UNION ALL
             SELECT o.partenaire_id, r.annonce_id, r.id, 'evaluation_a_faire',
                    CONCAT('reservation:', r.id, ':evaluation:', o.partenaire_id)
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             WHERE (r.statut = 'terminee'
                    OR (r.statut = 'en_cours'
                        AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) <= NOW()))
               AND NOT EXISTS (
                    SELECT 1 FROM evaluation e
                    WHERE e.reservation_id = r.id AND e.auteur_id = o.partenaire_id
               )"
        );
    }

    private function reservationEvent(int $reservationId, string $type): void
    {
        $reservation = $this->reservationParticipants($reservationId);
        if ($reservation === null) {
            return;
        }

        $clientId = (int) $reservation['client_id'];
        $partnerId = (int) $reservation['partenaire_id'];
        $recipientIds = match ($type) {
            'reservation_demandee' => [$partnerId],
            'reservation_confirmee', 'reservation_refusee', 'reservation_annulee_partenaire' => [$clientId],
            'reservation_annulee_client' => [$partnerId],
            'reservation_terminee' => [$clientId, $partnerId],
            default => throw new InvalidArgumentException('Type de notification de réservation invalide.'),
        };

        foreach (array_unique($recipientIds) as $recipientId) {
            $this->insertEvent(
                $recipientId,
                (int) $reservation['annonce_id'],
                $reservationId,
                $type,
                'reservation:' . $reservationId . ':' . $type
            );
        }
    }

    private function reservationFinished(int $reservationId): void
    {
        $reservation = $this->reservationParticipants($reservationId);
        if ($reservation === null) {
            return;
        }

        $this->reservationEvent($reservationId, 'reservation_terminee');
        foreach ([
            (int) $reservation['client_id'],
            (int) $reservation['partenaire_id'],
        ] as $participantId) {
            $hasReviewed = $participantId === (int) $reservation['client_id']
                ? (bool) $reservation['client_a_evalue']
                : (bool) $reservation['partenaire_a_evalue'];
            if (!$hasReviewed) {
                $this->insertEvent(
                    $participantId,
                    (int) $reservation['annonce_id'],
                    $reservationId,
                    'evaluation_a_faire',
                    'reservation:' . $reservationId . ':evaluation:' . $participantId
                );
            }
        }
    }

    private function evaluationSubmitted(int $reservationId, int $authorId): void
    {
        $reservation = $this->reservationParticipants($reservationId);
        if ($reservation === null) {
            return;
        }

        $clientId = (int) $reservation['client_id'];
        $partnerId = (int) $reservation['partenaire_id'];
        if ($authorId !== $clientId && $authorId !== $partnerId) {
            return;
        }

        $this->db->prepare(
            "UPDATE notification SET lue = TRUE
             WHERE utilisateur_id = ? AND reservation_id = ? AND type = 'evaluation_a_faire'"
        )->execute([$authorId, $reservationId]);

        $clientReviewed = $authorId === $clientId || (bool) $reservation['client_a_evalue'];
        $partnerReviewed = $authorId === $partnerId || (bool) $reservation['partenaire_a_evalue'];
        if ($clientReviewed && $partnerReviewed) {
            foreach ([$clientId, $partnerId] as $participantId) {
                $this->insertEvent(
                    $participantId,
                    (int) $reservation['annonce_id'],
                    $reservationId,
                    'evaluation_recue',
                    'reservation:' . $reservationId . ':evaluation_recue_complete:' . $participantId
                );
            }
            $this->db->prepare(
                "UPDATE notification SET lue = TRUE
                 WHERE reservation_id = ? AND type = 'evaluation_a_faire'"
            )->execute([$reservationId]);
        }
    }

    private function reservationParticipants(int $reservationId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.annonce_id, r.client_id, o.partenaire_id,
                    EXISTS (SELECT 1 FROM evaluation e WHERE e.reservation_id = r.id AND e.auteur_id = r.client_id)
                        AS client_a_evalue,
                    EXISTS (SELECT 1 FROM evaluation e WHERE e.reservation_id = r.id AND e.auteur_id = o.partenaire_id)
                        AS partenaire_a_evalue
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             WHERE r.id = ?'
        );
        $stmt->execute([$reservationId]);
        return $stmt->fetch() ?: null;
    }

    private function insertEvent(
        int $recipientId,
        ?int $announcementId,
        ?int $reservationId,
        string $type,
        string $eventKey
    ): void {
        $this->db->prepare(
            'INSERT IGNORE INTO notification (utilisateur_id, annonce_id, reservation_id, type, event_key)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$recipientId, $announcementId, $reservationId, $type, $eventKey]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM notification n
             WHERE n.utilisateur_id = ? AND n.lue = FALSE
               AND (n.type <> 'evaluation_recue' OR (
                   EXISTS (
                       SELECT 1 FROM evaluation ec
                       JOIN reservation rc ON rc.id = ec.reservation_id
                       WHERE ec.reservation_id = n.reservation_id AND ec.auteur_id = rc.client_id
                   )
                   AND EXISTS (
                       SELECT 1 FROM evaluation ep
                       JOIN reservation rp ON rp.id = ep.reservation_id
                       JOIN annonce ap ON ap.id = rp.annonce_id
                       JOIN objet op ON op.id = ap.objet_id
                       WHERE ep.reservation_id = n.reservation_id AND ep.auteur_id = op.partenaire_id
                   )
               ))"
        );
        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }

    public function history(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->prepare(
            "SELECT n.id, n.type, n.lue, n.date_envoi, n.annonce_id, n.reservation_id,
                    CASE WHEN n.type = 'evaluation_a_faire' AND EXISTS (
                        SELECT 1 FROM evaluation e
                        WHERE e.reservation_id = n.reservation_id
                          AND e.auteur_id = n.utilisateur_id
                    ) THEN TRUE ELSE FALSE END AS evaluation_envoyee,
                    COALESCE(oa.nom, orent.nom) AS objet
             FROM notification n
             LEFT JOIN annonce aa ON aa.id = n.annonce_id
             LEFT JOIN objet oa ON oa.id = aa.objet_id
             LEFT JOIN reservation r ON r.id = n.reservation_id
             LEFT JOIN annonce ar ON ar.id = r.annonce_id
             LEFT JOIN objet orent ON orent.id = ar.objet_id
             WHERE n.utilisateur_id = ?
               AND (n.type <> 'evaluation_recue' OR (
                   EXISTS (
                       SELECT 1 FROM evaluation ec
                       WHERE ec.reservation_id = r.id AND ec.auteur_id = r.client_id
                   )
                   AND EXISTS (
                       SELECT 1 FROM evaluation ep
                       JOIN annonce ap ON ap.id = r.annonce_id
                       JOIN objet op ON op.id = ap.objet_id
                       WHERE ep.reservation_id = r.id AND ep.auteur_id = op.partenaire_id
                   )
               ))
             ORDER BY n.id DESC LIMIT $limit"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function presentation(array $notification, string $baseUrl, string $role): array
    {
        $subject = !empty($notification['objet'])
            ? '« ' . $notification['objet'] . ' »'
            : 'cette annonce';
        $reservationId = (int) ($notification['reservation_id'] ?? 0);
        $evaluationDone = $notification['type'] === 'evaluation_a_faire'
            && (bool) ($notification['evaluation_envoyee'] ?? false);
        $text = $evaluationDone
            ? 'Votre évaluation de ' . $subject . ' est déjà envoyée.'
            : match ($notification['type']) {
            'ajout' => 'Nouvelle annonce : ' . $subject,
            'modification' => 'Annonce modifiée : ' . $subject,
            'annonce_publiee' => 'Votre annonce ' . $subject . ' a été publiée.',
            'reservation_demandee' => 'Nouvelle demande de réservation pour ' . $subject . '.',
            'reservation_confirmee' => 'Votre réservation de ' . $subject . ' a été confirmée.',
            'reservation_refusee' => 'Votre demande de réservation de ' . $subject . ' a été refusée.',
            'reservation_annulee_client' => 'Le client a annulé la réservation de ' . $subject . '.',
            'reservation_annulee_partenaire' => 'Le partenaire a annulé votre réservation de ' . $subject . '.',
            'reservation_terminee' => 'La location de ' . $subject . ' est terminée.',
            'evaluation_a_faire' => 'La location de ' . $subject . ' est terminée. Pensez à laisser votre évaluation.',
            'evaluation_recue' => 'L’autre participant a envoyé son évaluation pour ' . $subject . '.',
            default => 'Nouvelle notification pour ' . $subject . '.',
        };

        if ($notification['type'] === 'annonce_publiee') {
            $href = $baseUrl . '/mes-annonces';
        } elseif (in_array($notification['type'], ['ajout', 'modification'], true)) {
            $href = $baseUrl . '/annonces?q=' . rawurlencode((string) ($notification['objet'] ?? ''));
        } elseif ($evaluationDone) {
            $href = $role === 'partenaire' ? $baseUrl . '/mes-avis' : $baseUrl . '/espace#avis';
        } elseif ($notification['type'] === 'evaluation_a_faire' && $reservationId > 0) {
            $href = $baseUrl . '/evaluer?reservation=' . $reservationId;
        } elseif ($notification['type'] === 'evaluation_recue') {
            $href = $role === 'partenaire' ? $baseUrl . '/mes-avis' : $baseUrl . '/espace#avis';
        } else {
            $href = $baseUrl . '/mes-reservations';
        }

        return ['text' => $text, 'href' => $href, 'evaluation_done' => $evaluationDone];
    }

    public function markRead(int $userId, ?int $id = null): void
    {
        $sql = 'UPDATE notification SET lue = TRUE WHERE utilisateur_id = ?';
        $params = [$userId];
        if ($id !== null) {
            $sql .= ' AND id = ?';
            $params[] = $id;
        }
        $this->db->prepare($sql)->execute($params);
    }

    public function pendingEmails(): array
    {
        return $this->db->query(
            "SELECT n.id, n.type, u.email,
                    COALESCE(oa.nom, orent.nom) AS objet
             FROM notification n
             JOIN utilisateur u ON u.id = n.utilisateur_id AND u.actif = TRUE
             LEFT JOIN annonce aa ON aa.id = n.annonce_id
             LEFT JOIN objet oa ON oa.id = aa.objet_id
             LEFT JOIN reservation r ON r.id = n.reservation_id
             LEFT JOIN annonce ar ON ar.id = r.annonce_id
             LEFT JOIN objet orent ON orent.id = ar.objet_id
             WHERE n.type IN ('ajout', 'modification', 'evaluation_a_faire', 'evaluation_recue')
               AND n.email_envoye_le IS NULL AND n.lue = FALSE
             ORDER BY n.id LIMIT 100"
        )->fetchAll();
    }

    public function claimEmail(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE notification SET email_envoye_le = NOW() WHERE id = ? AND email_envoye_le IS NULL');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function releaseEmail(int $id): void
    {
        $this->db->prepare('UPDATE notification SET email_envoye_le = NULL WHERE id = ?')->execute([$id]);
    }
}
