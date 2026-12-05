<?php
declare(strict_types=1);

final class Categorie
{
    public function __construct(private PDO $db)
    {
    }

    // Toutes les catégories, triées par nom.
    public function all(): array
    {
        return $this->db->query('SELECT id, nom FROM categorie ORDER BY nom')->fetchAll();
    }

    // Identifiants valides, pour contrôler le choix de l'utilisateur.
    public function ids(): array
    {
        return array_map('intval', array_column($this->all(), 'id'));
    }
}