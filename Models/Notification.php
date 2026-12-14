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

    public function history(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.id, n.type, n.lue, n.date_envoi, n.annonce_id, o.nom AS objet
             FROM notification n JOIN annonce a ON a.id = n.annonce_id JOIN objet o ON o.id = a.objet_id
             WHERE n.utilisateur_id = ? ORDER BY n.id DESC LIMIT 100'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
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
            'SELECT n.id, n.type, u.email, o.nom AS objet
             FROM notification n
             JOIN utilisateur u ON u.id = n.utilisateur_id AND u.actif = TRUE
             JOIN annonce a ON a.id = n.annonce_id AND a.statut = \'active\'
             JOIN objet o ON o.id = a.objet_id
             WHERE n.email_envoye_le IS NULL AND n.lue = FALSE
             ORDER BY n.id LIMIT 100'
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
