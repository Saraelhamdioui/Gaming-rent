<?php
declare(strict_types=1);

final class Reservation
{
    public function __construct(private PDO $db) {}

    public function expirePending(): int
    {
        $stmt = $this->db->prepare(
            "UPDATE reservation
             SET statut = 'expiree'
             WHERE statut = 'en_attente'
               AND (
                   date_creation <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                   OR TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) <= NOW()
               )"
        );
        $stmt->execute();

        return $stmt->rowCount();
    }

    public function finishExpired(): array
    {
        $stmt = $this->db->prepare(
            "SELECT id
             FROM reservation
             WHERE statut IN ('confirmee', 'en_cours')
               AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) <= NOW()"
        );
        $stmt->execute();

        $finishedIds = [];
        $update = $this->db->prepare(
            "UPDATE reservation
             SET statut = 'terminee'
             WHERE id = ?
               AND statut IN ('confirmee', 'en_cours')
               AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) <= NOW()"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $update->execute([(int) $id]);
            if ($update->rowCount() === 1) {
                $finishedIds[] = (int) $id;
            }
        }

        return $finishedIds;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO reservation
                (annonce_id, client_id, date_debut, heure_debut, date_fin, heure_fin, livraison,
                 frais_livraison, adresse_livraison, prix_total, prix_jour_applique, remise_pourcentage)
                VALUES (:annonce, :client, :debut, :heure_debut, :fin, :heure_fin,
                        :livraison, :delivery_fee, :adresse, :prix, :daily_price, :discount)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':annonce' => $data['annonce_id'],
            ':client' => $data['client_id'],
            ':debut' => $data['date_debut'],
            ':heure_debut' => $data['heure_debut'],
            ':fin' => $data['date_fin'],
            ':heure_fin' => $data['heure_fin'],
            ':livraison' => $data['livraison'],
            ':delivery_fee' => $data['frais_livraison'],
            ':adresse' => $data['adresse_livraison'],
            ':prix' => $data['prix_total'],
            ':daily_price' => $data['prix_jour_applique'],
            ':discount' => $data['remise_pourcentage'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function forClient(int $clientId): array
    {
        $stmt = $this->db->prepare($this->selectList() .
            ' WHERE r.client_id = ? ORDER BY r.date_creation DESC');
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    public function forPartner(int $partnerId): array
    {
        $stmt = $this->db->prepare($this->selectList(true) .
            ' WHERE p.id = ? ORDER BY r.date_creation DESC');
        $stmt->execute([$partnerId]);
        return array_map([ContactPrivacy::class, 'forPartner'], $stmt->fetchAll());
    }

    public function calendarForPartner(int $partnerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.id AS annonce_id, a.statut AS annonce_statut,
                    a.date_disponibilite, a.heure_disponibilite,
                    a.date_fin_disponibilite, a.heure_fin_disponibilite,
                    o.nom AS objet,
                    r.date_debut, r.heure_debut, r.date_fin, r.heure_fin,
                    r.statut AS reservation_statut
             FROM annonce a
             JOIN objet o ON o.id = a.objet_id
             LEFT JOIN reservation r
               ON r.annonce_id = a.id
              AND r.statut IN ('en_attente', 'confirmee', 'en_cours')
             WHERE o.partenaire_id = ?
             ORDER BY o.nom, a.id, r.date_debut"
        );
        $stmt->execute([$partnerId]);

        $annonces = [];
        foreach ($stmt->fetchAll() as $row) {
            $id = (int) $row['annonce_id'];
            if (!isset($annonces[$id])) {
                $annonces[$id] = [
                    'annonce_id' => $id,
                    'objet' => $row['objet'],
                    'annonce_statut' => $row['annonce_statut'],
                    'date_disponibilite' => $row['date_disponibilite'],
                    'heure_disponibilite' => $row['heure_disponibilite'],
                    'date_fin_disponibilite' => $row['date_fin_disponibilite'],
                    'heure_fin_disponibilite' => $row['heure_fin_disponibilite'],
                    'reservations' => [],
                ];
            }
            if ($row['date_debut'] !== null) {
                $annonces[$id]['reservations'][] = [
                    'date_debut' => $row['date_debut'],
                    'heure_debut' => $row['heure_debut'],
                    'date_fin' => $row['date_fin'],
                    'heure_fin' => $row['heure_fin'],
                    'statut' => $row['reservation_statut'],
                ];
            }
        }

        return array_values($annonces);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare($this->selectList() . ' WHERE r.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function confirmationEmailDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.id AS reservation_id, r.date_debut, r.heure_debut,
                    r.date_fin, r.heure_fin,
                    r.livraison, r.frais_livraison, r.adresse_livraison,
                    c.prenom AS client_prenom, c.nom AS client_nom,
                    c.email AS client_email, c.telephone AS client_telephone,
                    c.adresse AS client_adresse, p.email AS partenaire_email,
                    o.nom AS objet
             FROM reservation r
             JOIN utilisateur c ON c.id = r.client_id
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur p ON p.id = o.partenaire_id
             WHERE r.id = ? AND r.statut = 'confirmee'"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function updateStatus(int $id, string $status, array $currentStatuses): bool
    {
        $placeholders = implode(', ', array_fill(0, count($currentStatuses), '?'));
        $pendingDeadlineGuard = in_array($status, ['confirmee', 'refusee'], true)
            && in_array('en_attente', $currentStatuses, true)
            ? " AND date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > NOW()"
            : '';
        $stmt = $this->db->prepare(
            "UPDATE reservation SET statut = ?
             WHERE id = ? AND statut IN ($placeholders)$pendingDeadlineGuard"
        );
        $stmt->execute(array_merge([$status, $id], $currentStatuses));
        return $stmt->rowCount() === 1;
    }

    public function updateDeliveryStatus(
        int $id,
        string $status,
        string $currentDeliveryStatus,
        array $currentStatuses
    ): bool
    {
        $placeholders = implode(', ', array_fill(0, count($currentStatuses), '?'));
        $stmt = $this->db->prepare(
            "UPDATE reservation SET etat_remise = ?
             WHERE id = ? AND etat_remise = ? AND statut IN ($placeholders)"
        );
        $stmt->execute(array_merge([$status, $id, $currentDeliveryStatus], $currentStatuses));
        return $stmt->rowCount() === 1;
    }

    private function selectList(bool $includeClient = false): string
    {
        $clientColumns = $includeClient
            ? ', c.prenom AS client_prenom, c.nom AS client_nom,
               c.surnom AS client_surnom, c.email AS client_email,
               c.telephone AS client_telephone'
            : '';
        $clientJoin = $includeClient
            ? ' JOIN utilisateur c ON c.id = r.client_id'
            : '';

        return 'SELECT r.*, a.id AS annonce_id, r.prix_jour_applique AS prix_jour, a.ville,
                       a.date_disponibilite, a.heure_disponibilite,
                       a.date_fin_disponibilite, a.heure_fin_disponibilite,
                       a.statut AS annonce_statut,
                       a.premium_debut, a.premium_fin,
                       a.premium_duree,
                       (a.statut = \'active\'
                           AND (a.premium_debut IS NULL OR a.premium_debut <= CURDATE())
                           AND a.premium_fin >= CURDATE()) AS est_premium,
                       EXISTS (SELECT 1 FROM evaluation ec
                               WHERE ec.reservation_id = r.id AND ec.auteur_id = r.client_id) AS client_a_evalue,
                       EXISTS (SELECT 1 FROM evaluation ep
                               WHERE ep.reservation_id = r.id AND ep.auteur_id = o.partenaire_id) AS partenaire_a_evalue,
                       o.nom AS objet,
                       o.photo, p.id AS partenaire_id, p.surnom AS partenaire'
                       . $clientColumns . '
                FROM reservation r
                JOIN annonce a ON a.id = r.annonce_id
                JOIN objet o ON o.id = a.objet_id
                JOIN utilisateur p ON p.id = o.partenaire_id'
                . $clientJoin;
    }
}
