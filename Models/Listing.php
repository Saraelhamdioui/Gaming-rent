<?php
declare(strict_types=1);

final class Listing
{
    public function __construct(private PDO $db) {}

    public function search(array $f): array
    {
        $sql = "SELECT a.*, o.nom AS objet, o.description, o.photo, o.partenaire_id,
                       c.nom AS categorie, u.surnom AS surnom_partenaire
                FROM annonce a
                JOIN objet o ON o.id = a.objet_id
                JOIN categorie c ON c.id = o.categorie_id
                JOIN utilisateur u ON u.id = o.partenaire_id
                WHERE a.statut = 'active'";
        $params = [];
        if (!empty($f['ville'])) { $sql .= ' AND a.ville LIKE ?'; $params[] = '%'.$f['ville'].'%'; }
        if (!empty($f['categorie_id'])) { $sql .= ' AND c.id = ?'; $params[] = (int)$f['categorie_id']; }
        if (!empty($f['prix_max'])) { $sql .= ' AND a.prix_jour <= ?'; $params[] = (float)$f['prix_max']; }
        $sql .= ' ORDER BY (a.premium_fin IS NOT NULL AND a.premium_fin >= CURDATE()) DESC, a.date_creation DESC';
        $s = $this->db->prepare($sql); $s->execute($params);
        return $s->fetchAll();
    }

    public function createObject(int $partnerId, array $d): int
    {
        $s = $this->db->prepare('INSERT INTO objet (partenaire_id,categorie_id,nom,description,photo) VALUES (?,?,?,?,?)');
        $s->execute([$partnerId, (int)$d['categorie_id'], $d['nom'], $d['description'] ?? null, $d['photo'] ?? null]);
        return (int)$this->db->lastInsertId();
    }

    public function createListing(int $objectId, array $d): int
    {
        $s = $this->db->prepare(
            'INSERT INTO annonce (objet_id,prix_jour,ville,latitude,longitude,date_disponibilite,date_fin_disponibilite)
             VALUES (?,?,?,?,?,?,?)'
        );
        $s->execute([$objectId, $d['prix_jour'], $d['ville'], $d['latitude'] ?? null, $d['longitude'] ?? null,
            $d['date_disponibilite'], $d['date_fin_disponibilite'] ?? null]);
        return (int)$this->db->lastInsertId();
    }

    public function ownerOfObject(int $objectId): ?int
    {
        $s = $this->db->prepare('SELECT partenaire_id FROM objet WHERE id = ?');
        $s->execute([$objectId]); $v = $s->fetchColumn();
        return $v === false ? null : (int)$v;
    }

    public function archive(int $id, int $partnerId): bool
    {
        $s = $this->db->prepare("UPDATE annonce a JOIN objet o ON o.id=a.objet_id SET a.statut='archivee' WHERE a.id=? AND o.partenaire_id=?");
        $s->execute([$id,$partnerId]); return $s->rowCount() > 0;
    }
}
