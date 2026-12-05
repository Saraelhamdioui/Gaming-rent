<?php
declare(strict_types=1);

// Représente l'objet physique associé à une annonce.
final class Objet
{
    public function __construct(private PDO $db)
    {
    }

    public function create(int $partenaireId, array $data, ?string $photo): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO objet (partenaire_id, categorie_id, nom, description, photo)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $partenaireId,
            $data['categorie_id'],
            $data['objet'],
            $data['description'],
            $photo,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = $this->db->prepare(
            'UPDATE objet SET categorie_id = ?, nom = ?, description = ? WHERE id = ?'
        );
        $statement->execute([
            $data['categorie_id'],
            $data['objet'],
            $data['description'],
            $id,
        ]);
    }

    public function updatePhoto(int $id, ?string $photo): void
    {
        $statement = $this->db->prepare('UPDATE objet SET photo = ? WHERE id = ?');
        $statement->execute([$photo, $id]);
    }
}
