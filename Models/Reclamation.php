<?php
declare(strict_types=1);

final class Reclamation
{
    public const STATUSES = ['ouverte' => 'Ouverte', 'en_cours' => 'En cours', 'resolue' => 'Résolue', 'rejetee' => 'Rejetée'];

    public function __construct(private PDO $db)
    {
    }

    public function reservationsFor(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, o.nom AS objet, r.date_debut FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id JOIN objet o ON o.id = a.objet_id
             WHERE r.client_id = ? OR o.partenaire_id = ? ORDER BY r.id DESC'
        );
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }

    public function create(int $userId, ?int $reservationId, string $subject, string $message): void
    {
        if (!Validator::text($subject, 3, 120) || !Validator::text($message, 10, 2000)) {
            throw new InvalidArgumentException('Sujet (3 à 120) ou message (10 à 2000 caractères) invalide.');
        }
        if ($reservationId !== null
            && !in_array($reservationId, array_map('intval', array_column($this->reservationsFor($userId), 'id')), true)) {
            throw new InvalidArgumentException('Réservation invalide.');
        }
        $this->db->prepare('INSERT INTO reclamation (auteur_id, reservation_id, sujet, message) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $reservationId, trim($subject), trim($message)]);
    }

    public function forAuthor(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM reclamation WHERE auteur_id = ? ORDER BY id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT c.*, u.surnom AS auteur FROM reclamation c JOIN utilisateur u ON u.id = c.auteur_id
             ORDER BY c.id DESC LIMIT 200'
        )->fetchAll();
    }

    public function process(int $id, string $status, string $answer): void
    {
        if (!isset(self::STATUSES[$status]) || mb_strlen($answer) > 2000) {
            throw new InvalidArgumentException('Traitement invalide.');
        }
        $this->db->prepare('UPDATE reclamation SET statut = ?, reponse = ?, date_maj = NOW() WHERE id = ?')
            ->execute([$status, trim($answer) === '' ? null : trim($answer), $id]);
    }
}
