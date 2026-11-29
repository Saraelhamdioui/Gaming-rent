<?php
declare(strict_types=1);

final class Notification
{
    public function __construct(private PDO $db) {}

    public function createForSubscribers(int $annonceId, string $type, int $partnerId): void
    {
        $q = $this->db->prepare(
            'SELECT DISTINCT ab.client_id FROM abonnement ab
             JOIN objet o ON o.categorie_id = COALESCE(ab.categorie_id, o.categorie_id)
             JOIN annonce a ON a.objet_id=o.id
             WHERE a.id=? AND ab.client_id<>? AND (ab.ville IS NULL OR ab.ville=a.ville)'
        );
        $q->execute([$annonceId,$partnerId]);
        $insert = $this->db->prepare('INSERT INTO notification (utilisateur_id,annonce_id,type) VALUES (?,?,?)');
        foreach ($q->fetchAll() as $row) $insert->execute([(int)$row['client_id'],$annonceId,$type]);
    }

    public function mine(int $userId): array
    {
        $s = $this->db->prepare(
            'SELECT n.*, a.ville, o.nom AS objet FROM notification n
             JOIN annonce a ON a.id=n.annonce_id JOIN objet o ON o.id=a.objet_id
             WHERE n.utilisateur_id=? ORDER BY n.date_envoi DESC'
        );
        $s->execute([$userId]); return $s->fetchAll();
    }
}
