<?php
declare(strict_types=1);

final class AuthRateLimit
{
    //// Initialise le modèle avec la connexion PDO à la base de données.
    public function __construct(private PDO $db) {}

    // Limite le nombre de tentatives pour une action donnée.
    // Fenêtre fixe de 15 minutes, persistante même si le cookie est supprimé.
    public function check(string $key, int $limit): void
    {
        $key = hash('sha256', $key);
        $stmt = $this->db->prepare('INSERT INTO auth_limite (cle, tentatives, expire_le) VALUES (?, 1, TIMESTAMPADD(MINUTE, 15, NOW())) ON DUPLICATE KEY UPDATE tentatives = IF(expire_le <= NOW(), 1, tentatives + 1), expire_le = IF(expire_le <= NOW(), TIMESTAMPADD(MINUTE, 15, NOW()), expire_le)');
        $stmt->execute([$key]);
        $stmt = $this->db->prepare('SELECT tentatives FROM auth_limite WHERE cle = ?');
        $stmt->execute([$key]);
        if ((int) $stmt->fetchColumn() > $limit) {
            Response::error('Trop de tentatives. Réessayez dans 15 minutes.', 429);
        }
    }
}
