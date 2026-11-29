<?php
declare(strict_types=1);

final class Reservation
{
    public function __construct(private PDO $db) {}

    public function create(int $clientId, array $d): int
    {
        $s = $this->db->prepare('SELECT prix_jour, date_disponibilite, date_fin_disponibilite, statut FROM annonce WHERE id = ?');
        $s->execute([(int)$d['annonce_id']]); $a = $s->fetch();
        if (!$a || $a['statut'] !== 'active') Response::error('Annonce introuvable ou inactive.', 404);
        if ($d['date_debut'] < $a['date_disponibilite'] ||
            ($a['date_fin_disponibilite'] && $d['date_fin'] > $a['date_fin_disponibilite'])) {
            Response::error('La période demandée dépasse les disponibilités de l’annonce.', 422);
        }
        $days = (new DateTime($d['date_debut']))->diff(new DateTime($d['date_fin']))->days + 1;
        if ($days < 1) Response::error('Dates invalides.', 422);
        $total = round($days * (float)$a['prix_jour'], 2);
        $s = $this->db->prepare(
            "INSERT INTO reservation (annonce_id,client_id,date_debut,date_fin,livraison,adresse_livraison,prix_total)
             VALUES (?,?,?,?,?,?,?)"
        );
        try {
            $s->execute([(int)$d['annonce_id'],$clientId,$d['date_debut'],$d['date_fin'],
                (int)($d['livraison'] ?? false),$d['adresse_livraison'] ?? null,$total]);
        } catch (PDOException $e) {
            if ($e->getCode() === '45000' || str_contains($e->getMessage(), 'Objet déjà réservé')) {
                Response::error('Objet déjà réservé sur cette période.', 409);
            }
            throw $e;
        }
        return (int)$this->db->lastInsertId();
    }

    public function mine(int $clientId): array
    {
        $s = $this->db->prepare(
            'SELECT r.*, a.ville, o.nom AS objet FROM reservation r
             JOIN annonce a ON a.id=r.annonce_id JOIN objet o ON o.id=a.objet_id
             WHERE r.client_id=? ORDER BY r.date_creation DESC'
        );
        $s->execute([$clientId]); return $s->fetchAll();
    }

    public function updateStatus(int $id, string $status): void
    {
        $s = $this->db->prepare('UPDATE reservation SET statut=? WHERE id=?');
        $s->execute([$status,$id]);
        if (!$s->rowCount()) Response::error('Réservation introuvable ou statut inchangé.',404);
    }
}
