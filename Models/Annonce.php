<?php
declare(strict_types=1);

final class Annonce
{
    // Mêmes noms de colonnes que la vue vue_annonces_recherche : une seule structure côté JavaScript.
   
private const SELECT_DETAIL = 'SELECT
    a.id AS annonce_id,
    a.objet_id,
    o.nom AS nom,
    o.description,
    o.photo,
    o.categorie_id,
    c.nom AS categorie,
    o.partenaire_id,
    a.prix_jour,
    a.frais_livraison,
    a.ville,
    a.latitude,
    a.longitude,
    a.date_disponibilite,
    a.heure_disponibilite,
    a.date_fin_disponibilite,
    a.heure_fin_disponibilite,
    a.statut,
    a.premium_debut,
    a.premium_fin,
    a.premium_duree,
    CASE WHEN a.premium_debut <= CURDATE() AND a.premium_fin >= CURDATE()
         THEN CASE a.premium_duree WHEN 7 THEN 10 WHEN 15 THEN 15 WHEN 30 THEN 20 ELSE 0 END
         ELSE 0 END AS remise_pourcentage,
    (a.statut = \'active\' AND a.premium_debut <= CURDATE() AND a.premium_fin >= CURDATE()) AS est_premium,
    a.date_creation
FROM annonce a
JOIN objet o ON o.id = a.objet_id
JOIN categorie c ON c.id = o.categorie_id';

    private const SORTS = [
        'recent'    => 'v.est_premium DESC, v.date_creation DESC',
        'prix_asc'  => 'v.prix_jour ASC',
        'prix_desc' => 'v.prix_jour DESC',
    ];

    public function __construct(private PDO $db)
    {
    }

    // Recherche publique : annonces actives uniquement (la vue filtre déjà le statut).
    public function search(array $filters, string $sort, int $limit, int $offset): array
    {
        [$where, $params] = $this->conditions($filters);
        $order = self::SORTS[$sort] ?? self::SORTS['recent'];

        $stmt = $this->db->prepare(
            "SELECT v.* FROM vue_annonces_recherche v
             WHERE $where ORDER BY $order LIMIT $limit OFFSET $offset"
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function count(array $filters): int
    {
        [$where, $params] = $this->conditions($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM vue_annonces_recherche v WHERE $where");
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function searchMap(array $filters): array
    {
        [$where, $params] = $this->conditions($filters);
        $stmt = $this->db->prepare(
            "SELECT v.annonce_id, v.nom, v.prix_jour, v.ville, v.latitude, v.longitude,
                    v.date_disponibilite, v.heure_disponibilite,
                    v.date_fin_disponibilite, v.heure_fin_disponibilite,
                    v.remise_pourcentage
             FROM vue_annonces_recherche v
             WHERE $where"
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT_DETAIL . ' WHERE a.id = ?');
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    // Toutes les annonces d'un partenaire, archivées comprises.
    public function byPartner(int $partenaireId): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_DETAIL . ' WHERE o.partenaire_id = ? ORDER BY a.date_creation DESC'
        );
        $stmt->execute([$partenaireId]);

        return $stmt->fetchAll();
    }

    public function create(int $objetId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO annonce (objet_id, prix_jour, frais_livraison, ville, latitude, longitude,
                                  date_disponibilite, heure_disponibilite,
                                  date_fin_disponibilite, heure_fin_disponibilite)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $objetId, $data['prix_jour'], $data['frais_livraison'], $data['ville'], $data['latitude'], $data['longitude'],
            $data['date_disponibilite'], $data['heure_disponibilite'],
            $data['date_fin_disponibilite'], $data['heure_fin_disponibilite'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE annonce SET prix_jour = ?, frais_livraison = ?, ville = ?, latitude = ?, longitude = ?,
                                date_disponibilite = ?, heure_disponibilite = ?,
                                date_fin_disponibilite = ?, heure_fin_disponibilite = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['prix_jour'], $data['frais_livraison'], $data['ville'], $data['latitude'], $data['longitude'],
            $data['date_disponibilite'], $data['heure_disponibilite'],
            $data['date_fin_disponibilite'], $data['heure_fin_disponibilite'], $id,
        ]);
    }

    public function isBlocked(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT bloquee FROM annonce WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function setStatut(int $id, string $statut): void
    {
        if (!in_array($statut, ['active', 'archivee'], true)) {
            throw new InvalidArgumentException('Statut d’annonce invalide.');
        }

        $this->db->prepare('UPDATE annonce SET statut = ? WHERE id = ?')->execute([$statut, $id]);
    }

    // Construit la clause WHERE et ses paramètres à partir des filtres déjà validés.
    private function conditions(array $f): array
    {
        // Une annonce dont la période est terminée n'est plus proposée.
        $where = ['(v.date_fin_disponibilite IS NULL OR TIMESTAMP(v.date_fin_disponibilite, COALESCE(v.heure_fin_disponibilite, \'23:59:59\')) >= NOW())'];
        $params = [];
        // Les annonces d'un compte désactivé ne sont plus proposées.
        $where[] = 'v.annonce_id NOT IN (SELECT a2.id FROM annonce a2 JOIN objet o2 ON o2.id = a2.objet_id
                    JOIN utilisateur u2 ON u2.id = o2.partenaire_id WHERE u2.actif = FALSE)';

        if (isset($f['q'])) {
            $where[] = '(v.nom LIKE :q_objet OR v.description LIKE :q_description)';
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $params[':q_objet'] = $like;
            $params[':q_description'] = $like;
        }
        if (isset($f['categorie_id'])) {
            $where[] = 'v.categorie_id = :categorie_id';
            $params[':categorie_id'] = $f['categorie_id'];
        }
        if (isset($f['ville'])) {
            $where[] = 'v.ville = :ville';
            $params[':ville'] = $f['ville'];
        }
        if (isset($f['prix_min'])) {
            $where[] = 'v.prix_jour >= :prix_min';
            $params[':prix_min'] = $f['prix_min'];
        }
        if (isset($f['prix_max'])) {
            $where[] = 'v.prix_jour <= :prix_max';
            $params[':prix_max'] = $f['prix_max'];
        }
        if (isset($f['date_debut'])) {
            $fin = $f['date_fin'] ?? $f['date_debut'];
            // Période demandée incluse dans la disponibilité et libre de toute réservation.
            $where[] = 'v.date_disponibilite <= :debut_dispo
                        AND (v.date_fin_disponibilite IS NULL OR v.date_fin_disponibilite >= :fin_dispo)';
            $where[] = "NOT EXISTS (SELECT 1 FROM reservation r
                        WHERE r.annonce_id = v.annonce_id
                          AND (
                            (r.statut = 'en_attente'
                              AND r.date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                              AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) > NOW())
                            OR (
                              r.statut IN ('confirmee', 'en_cours')
                              AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) > NOW()
                            )
                          )
                          AND TIMESTAMP(r.date_debut, COALESCE(r.heure_debut, '00:00:00')) < :fin_resa
                          AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) > :debut_resa)";
            $params += [
                ':debut_dispo' => $f['date_debut'], ':fin_dispo' => $fin,
                ':fin_resa' => $fin . ' 23:59:59', ':debut_resa' => $f['date_debut'] . ' 00:00:00',
            ];
        }

        return [implode(' AND ', $where), $params];
    }
}