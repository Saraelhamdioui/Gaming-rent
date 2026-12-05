<?php
declare(strict_types=1);

final class Photo
{
    public function __construct(private PDO $db) {}

    public function forObjet(int $objetId): array
    {
        $stmt = $this->db->prepare('SELECT id, chemin FROM objet_photo WHERE objet_id = ? ORDER BY id');
        $stmt->execute([$objetId]);

        return $stmt->fetchAll();
    }

    public function count(int $objetId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM objet_photo WHERE objet_id = ?');
        $stmt->execute([$objetId]);

        return (int) $stmt->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, objet_id, chemin FROM objet_photo WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function add(int $objetId, string $chemin): void
    {
        $stmt = $this->db->prepare('INSERT INTO objet_photo (objet_id, chemin) VALUES (?, ?)');
        $stmt->execute([$objetId, $chemin]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM objet_photo WHERE id = ?')->execute([$id]);
    }
}