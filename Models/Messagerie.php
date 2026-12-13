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
            'SELECT c.id, c.annonce_id, o.nom AS objet,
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
        return $stmt->fetchAll();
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
        return $conversation;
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

            $stmt = $this->db->prepare(
                'SELECT id FROM messagerie_conversation WHERE annonce_id = ? AND client_id = ?'
            );
            $stmt->execute([$announcementId, $clientId]);
            $conversationId = $stmt->fetchColumn();
            if ($conversationId === false) {
                $stmt = $this->db->prepare(
                    'INSERT INTO messagerie_conversation (annonce_id, client_id, partenaire_id)
                     VALUES (?, ?, ?)'
                );
                $stmt->execute([$announcementId, $clientId, $partnerId]);
                $conversationId = $this->db->lastInsertId();
            }

            $this->db->prepare(
                'INSERT INTO messagerie_message (conversation_id, sender_id, contenu)
                 VALUES (?, ?, ?)'
            )->execute([$conversationId, $clientId, $content]);
            $this->db->prepare(
                'UPDATE messagerie_conversation SET modifie_le = NOW() WHERE id = ?'
            )->execute([$conversationId]);
            $this->db->commit();
            return (int) $conversationId;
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
            $this->db->prepare(
                'INSERT INTO messagerie_message (conversation_id, sender_id, contenu)
                 VALUES (?, ?, ?)'
            )->execute([$conversationId, $senderId, $content]);
            $this->db->prepare(
                'UPDATE messagerie_conversation SET modifie_le = NOW() WHERE id = ?'
            )->execute([$conversationId]);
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

    private function assertShareable(string $content, int $announcementId, int $clientId): void
    {
        if (!ContactPrivacy::containsContactDetails($content)) {
            return;
        }
        $statuses = ContactPrivacy::RELEASED_STATUSES;
        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $stmt = $this->db->prepare(
            "SELECT 1 FROM reservation
             WHERE annonce_id = ? AND client_id = ? AND statut IN ($placeholders)
             LIMIT 1"
        );
        $stmt->execute([$announcementId, $clientId, ...$statuses]);
        if ($stmt->fetchColumn() === false) {
            throw new InvalidArgumentException(
                'Les e-mails et numéros de téléphone ne peuvent être partagés qu’après la confirmation d’une réservation pour cette annonce.'
            );
        }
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
