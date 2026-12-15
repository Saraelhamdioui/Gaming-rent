<?php
declare(strict_types=1);

final class Favori
{
    public function __construct(private PDO $db)
    {
    }

    public function idsForClient(int $clientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT annonce_id FROM favori WHERE utilisateur_id = ? ORDER BY date_ajout DESC'
        );
        $stmt->execute([$clientId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function forClient(int $clientId): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.id AS annonce_id, o.nom, o.photo, c.nom AS categorie,
                    a.prix_jour, COALESCE(NULLIF(u.ville, ''), a.ville) AS ville,
                    a.premium_debut, a.premium_fin,
                    CASE WHEN a.premium_debut <= CURDATE() AND a.premium_fin >= CURDATE()
                         THEN CASE a.premium_duree WHEN 7 THEN 10 WHEN 15 THEN 15 WHEN 30 THEN 20 ELSE 0 END
                         ELSE 0 END AS remise_pourcentage,
                    a.date_disponibilite, a.heure_disponibilite,
                    a.date_fin_disponibilite, a.heure_fin_disponibilite
             FROM favori f
             JOIN annonce a ON a.id = f.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN categorie c ON c.id = o.categorie_id
             JOIN utilisateur u ON u.id = o.partenaire_id
             WHERE f.utilisateur_id = ?
               AND a.statut = 'active'
               AND (
                   a.date_fin_disponibilite IS NULL
                   OR TIMESTAMP(a.date_fin_disponibilite, COALESCE(a.heure_fin_disponibilite, '23:59:59')) >= NOW()
               )
             ORDER BY f.date_ajout DESC"
        );
        $stmt->execute([$clientId]);

        return $stmt->fetchAll();
    }

    public function add(int $clientId, int $annonceId): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO favori (utilisateur_id, annonce_id)
             SELECT ?, a.id
             FROM annonce a
             WHERE a.id = ?
               AND a.statut = 'active'
               AND (
                   a.date_fin_disponibilite IS NULL
                   OR TIMESTAMP(a.date_fin_disponibilite, COALESCE(a.heure_fin_disponibilite, '23:59:59')) >= NOW()
               )
             ON DUPLICATE KEY UPDATE date_ajout = date_ajout"
        );
        $stmt->execute([$clientId, $annonceId]);

        if ($stmt->rowCount() > 0) {
            return true;
        }

        $existing = $this->db->prepare(
            'SELECT 1 FROM favori WHERE utilisateur_id = ? AND annonce_id = ?'
        );
        $existing->execute([$clientId, $annonceId]);

        return $existing->fetchColumn() !== false;
    }

    public function remove(int $clientId, int $annonceId): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM favori WHERE utilisateur_id = ? AND annonce_id = ?'
        );
        $stmt->execute([$clientId, $annonceId]);
    }
}
