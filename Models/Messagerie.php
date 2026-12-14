<?php
declare(strict_types=1);

final class Messagerie
{
    public function __construct(private PDO $db)
    {
    }

    public function conversationsForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.annonce_id, c.client_id, o.nom AS objet,
                    CASE WHEN c.client_id = ? THEN p.surnom ELSE cl.surnom END AS correspondant,
                    (SELECT m.contenu FROM messagerie_message m
                     WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS dernier_message,
                    (SELECT m.date_envoi FROM messagerie_message m
                     WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS dernier_envoi,
                    (SELECT COUNT(*) FROM messagerie_message m
                     WHERE m.conversation_id = c.id AND m.sender_id <> ? AND m.lu_le IS NULL) AS non_lus
             FROM messagerie_conversation c
             JOIN annonce a ON a.id = c.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur cl ON cl.id = c.client_id
             JOIN utilisateur p ON p.id = c.partenaire_id
             WHERE c.client_id = ? OR c.partenaire_id = ?
             ORDER BY c.modifie_le DESC, c.id DESC'
        );
        $stmt->execute([$userId, $userId, $userId, $userId]);
        // Les anciens messages restent protégés tant qu'aucune réservation n'est confirmée.
        return array_map(function (array $row): array {
            $preview = (string) $row['dernier_message'];
            if (ContactPrivacy::containsContactDetails($preview)
                && !$this->contactsReleased((int) $row['annonce_id'], (int) $row['client_id'])) {
                $row['dernier_message'] = ContactPrivacy::redact($preview);
            }
            return $row;
        }, $stmt->fetchAll());
    }

    public function startInfo(int $announcementId, int $clientId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT a.id AS annonce_id, o.nom AS objet,
                    p.surnom AS partenaire, c.id AS conversation_id
             FROM annonce a
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur p ON p.id = o.partenaire_id
             LEFT JOIN messagerie_conversation c
               ON c.annonce_id = a.id AND c.client_id = ?
             WHERE a.id = ? AND a.statut = 'active' AND o.partenaire_id <> ?"
        );
        $stmt->execute([$clientId, $announcementId, $clientId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function threadForUser(int $conversationId, int $userId): ?array
    {
        $conversation = $this->conversationForUser($conversationId, $userId);
        if ($conversation === null) {
            return null;
        }

        $this->db->prepare(
            'UPDATE messagerie_message SET lu_le = NOW()
             WHERE conversation_id = ? AND sender_id <> ? AND lu_le IS NULL'
        )->execute([$conversationId, $userId]);
        $stmt = $this->db->prepare(
            'SELECT id, sender_id, contenu, date_envoi
             FROM messagerie_message WHERE conversation_id = ? ORDER BY id'
        );
        $stmt->execute([$conversationId]);
        $conversation['messages'] = $stmt->fetchAll();
        if (!$this->contactsReleased((int) $conversation['annonce_id'], (int) $conversation['client_id'])) {
            foreach ($conversation['messages'] as &$message) {
                $message['contenu'] = ContactPrivacy::redact($message['contenu']);
            }
            unset($message);
        }
        $conversation['reservations'] = $this->reservationsFor(
            (int) $conversation['annonce_id'],
            (int) $conversation['client_id']
        );
        return $conversation;
    }

    public function reservationStartInfo(int $reservationId, int $userId): ?array
    {
        $reservation = $this->reservationForUser($reservationId, $userId);
        if ($reservation === null) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT id FROM messagerie_conversation WHERE annonce_id = ? AND client_id = ?'
        );
        $stmt->execute([$reservation['annonce_id'], $reservation['client_id']]);

        return [
            'reservation_id' => $reservationId,
            'client_id' => (int) $reservation['client_id'],
            'objet' => $reservation['objet'],
            'correspondant' => $reservation['correspondant'],
            'conversation_id' => $stmt->fetchColumn() ?: null,
            'reservations' => [[
                'date_debut' => $reservation['date_debut'],
                'date_fin' => $reservation['date_fin'],
                'statut' => $reservation['statut'],
            ]],
        ];
    }

    // Client ou partenaire : la réservation autorise le contact même si l'annonce n'est plus active.
    public function createReservationMessage(int $senderId, int $reservationId, string $content): ?int
    {
        $this->db->beginTransaction();
        try {
            $reservation = $this->reservationForUser($reservationId, $senderId, true);
            if ($reservation === null) {
                $this->db->rollBack();
                return null;
            }
            $announcementId = (int) $reservation['annonce_id'];
            $clientId = (int) $reservation['client_id'];
            $this->assertShareable($content, $announcementId, $clientId);

            $conversationId = $this->findOrCreateConversation(
                $announcementId,
                $clientId,
                (int) $reservation['partenaire_id']
            );
            $this->appendMessage($conversationId, $senderId, $content);
            $this->db->commit();
            return $conversationId;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function createConversationMessage(int $clientId, int $announcementId, string $content): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT o.partenaire_id
                 FROM annonce a
                 JOIN objet o ON o.id = a.objet_id
                 WHERE a.id = ? AND a.statut = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$announcementId]);
            $partnerId = $stmt->fetchColumn();
            if ($partnerId === false || (int) $partnerId === $clientId) {
                throw new InvalidArgumentException('Cette annonce n’est pas disponible pour une prise de contact.');
            }
            $this->assertShareable($content, $announcementId, $clientId);

            $conversationId = $this->findOrCreateConversation($announcementId, $clientId, (int) $partnerId);
            $this->appendMessage($conversationId, $clientId, $content);
            $this->db->commit();
            return $conversationId;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function reply(int $conversationId, int $senderId, string $content): ?int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT annonce_id, client_id, partenaire_id FROM messagerie_conversation
                 WHERE id = ? FOR UPDATE'
            );
            $stmt->execute([$conversationId]);
            $conversation = $stmt->fetch();
            if (!$conversation
                || !in_array($senderId, [(int) $conversation['client_id'], (int) $conversation['partenaire_id']], true)) {
                $this->db->rollBack();
                return null;
            }
            $this->assertShareable($content, (int) $conversation['annonce_id'], (int) $conversation['client_id']);

            $recipientId = $senderId === (int) $conversation['client_id']
                ? (int) $conversation['partenaire_id']
                : (int) $conversation['client_id'];
            $this->appendMessage($conversationId, $senderId, $content);
            $this->db->commit();
            return $recipientId;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function notificationDetails(int $conversationId, int $senderId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.nom AS objet,
                    CASE WHEN c.client_id = ? THEN p.email ELSE cl.email END AS destinataire_email
             FROM messagerie_conversation c
             JOIN annonce a ON a.id = c.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur cl ON cl.id = c.client_id
             JOIN utilisateur p ON p.id = c.partenaire_id
             WHERE c.id = ? AND (c.client_id = ? OR c.partenaire_id = ?)'
        );
        $stmt->execute([$senderId, $conversationId, $senderId, $senderId]);
        $details = $stmt->fetch();
        return $details ?: null;
    }

    private function reservationForUser(int $reservationId, int $userId, bool $lock = false): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.annonce_id, r.client_id, r.date_debut, r.date_fin, r.statut,
                    o.partenaire_id, o.nom AS objet,
                    CASE WHEN r.client_id = ? THEN p.surnom ELSE cl.surnom END AS correspondant
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur cl ON cl.id = r.client_id
             JOIN utilisateur p ON p.id = o.partenaire_id
             WHERE r.id = ? AND (r.client_id = ? OR o.partenaire_id = ?)'
            . ($lock ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$userId, $reservationId, $userId, $userId]);
        return $stmt->fetch() ?: null;
    }

    private function reservationsFor(int $announcementId, int $clientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT date_debut, date_fin, statut FROM reservation
             WHERE annonce_id = ? AND client_id = ?
             ORDER BY id DESC LIMIT 3'
        );
        $stmt->execute([$announcementId, $clientId]);
        return $stmt->fetchAll();
    }

    private function findOrCreateConversation(int $announcementId, int $clientId, int $partnerId): int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM messagerie_conversation WHERE annonce_id = ? AND client_id = ?'
        );
        $stmt->execute([$announcementId, $clientId]);
        $conversationId = $stmt->fetchColumn();
        if ($conversationId !== false) {
            return (int) $conversationId;
        }

        $this->db->prepare(
            'INSERT INTO messagerie_conversation (annonce_id, client_id, partenaire_id)
             VALUES (?, ?, ?)'
        )->execute([$announcementId, $clientId, $partnerId]);
        return (int) $this->db->lastInsertId();
    }

    private function appendMessage(int $conversationId, int $senderId, string $content): void
    {
        $this->db->prepare(
            'INSERT INTO messagerie_message (conversation_id, sender_id, contenu)
             VALUES (?, ?, ?)'
        )->execute([$conversationId, $senderId, $content]);
        $this->db->prepare(
            'UPDATE messagerie_conversation SET modifie_le = NOW() WHERE id = ?'
        )->execute([$conversationId]);
    }

    private function assertShareable(string $content, int $announcementId, int $clientId): void
    {
        if (ContactPrivacy::containsContactDetails($content)
            && !$this->contactsReleased($announcementId, $clientId)) {
            throw new InvalidArgumentException(
                'Les e-mails et numéros de téléphone ne peuvent être partagés qu’après la confirmation d’une réservation pour cette annonce.'
            );
        }
    }

    private function contactsReleased(int $announcementId, int $clientId): bool
    {
        $statuses = ContactPrivacy::RELEASED_STATUSES;
        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $stmt = $this->db->prepare(
            "SELECT 1 FROM reservation
             WHERE annonce_id = ? AND client_id = ? AND statut IN ($placeholders)
             LIMIT 1"
        );
        $stmt->execute([$announcementId, $clientId, ...$statuses]);
        return $stmt->fetchColumn() !== false;
    }

    private function conversationForUser(int $conversationId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.annonce_id, c.client_id, c.partenaire_id, o.nom AS objet,
                    CASE WHEN c.client_id = ? THEN p.surnom ELSE cl.surnom END AS correspondant
             FROM messagerie_conversation c
             JOIN annonce a ON a.id = c.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur cl ON cl.id = c.client_id
             JOIN utilisateur p ON p.id = c.partenaire_id
             WHERE c.id = ? AND (c.client_id = ? OR c.partenaire_id = ?)'
        );
        $stmt->execute([$userId, $conversationId, $userId, $userId]);
        return $stmt->fetch() ?: null;
    }
}
