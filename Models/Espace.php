<?php
declare(strict_types=1);

final class Espace
{
    public function __construct(private PDO $db)
    {
    }

    public function clientReservations(int $clientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_debut, r.date_fin, r.prix_total, r.frais_livraison, r.statut,
                    r.livraison, a.prix_jour, a.ville, o.nom AS objet,
                    o.photo, p.surnom AS partenaire
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur p ON p.id = o.partenaire_id
             WHERE r.client_id = ?
             ORDER BY r.date_creation DESC
             LIMIT 8'
        );
        $stmt->execute([$clientId]);

        return $stmt->fetchAll();
    }

    public function pendingEvaluations(int $userId, string $role): array
    {
        $participantColumn = match ($role) {
            'client' => 'r.client_id',
            'partenaire' => 'o.partenaire_id',
            default => throw new InvalidArgumentException('Rôle invalide pour les évaluations en attente.'),
        };
        $contactColumn = $role === 'client' ? 'p.surnom' : 'c.surnom';
        $stmt = $this->db->prepare(
            "SELECT r.id AS reservation_id, r.date_debut, r.date_fin, o.nom AS objet,
                    $contactColumn AS interlocuteur
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur c ON c.id = r.client_id
             JOIN utilisateur p ON p.id = o.partenaire_id
             WHERE $participantColumn = ?
               AND (r.statut = 'terminee'
                    OR (r.statut = 'en_cours' AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) <= NOW()))
               AND NOT EXISTS (
                    SELECT 1 FROM evaluation e
                    WHERE e.reservation_id = r.id AND e.auteur_id = ?
               )
             ORDER BY r.date_fin DESC, r.id DESC"
        );
        $stmt->execute([$userId, $userId]);

        return $stmt->fetchAll();
    }

    public function clientNotifications(int $clientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.type, n.date_envoi, o.nom AS objet
             FROM notification n
             JOIN annonce a ON a.id = n.annonce_id
             JOIN objet o ON o.id = a.objet_id
             WHERE n.utilisateur_id = ?
             ORDER BY n.date_envoi DESC
             LIMIT 6'
        );
        $stmt->execute([$clientId]);

        return $stmt->fetchAll();
    }

    public function clientReviews(int $clientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT e.note, e.commentaire, e.date_soumission, e.cible,
                    r.id AS reservation_id, o.nom AS objet
             FROM evaluation e
             JOIN reservation r ON r.id = e.reservation_id
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             WHERE e.auteur_id = ?
             ORDER BY e.date_soumission DESC
             LIMIT 5'
        );
        $stmt->execute([$clientId]);

        return $stmt->fetchAll();
    }

    public function clientAlertsEnabled(int $clientId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM abonnement
             WHERE client_id = ? AND categorie_id IS NULL AND ville IS NULL
             LIMIT 1'
        );
        $stmt->execute([$clientId]);

        return $stmt->fetchColumn() !== false;
    }

    public function setClientAlerts(int $clientId, bool $enabled): void
    {
        $this->db->beginTransaction();
        try {
            $delete = $this->db->prepare(
                'DELETE FROM abonnement
                 WHERE client_id = ? AND categorie_id IS NULL AND ville IS NULL'
            );
            $delete->execute([$clientId]);
            if ($enabled) {
                $insert = $this->db->prepare(
                    'INSERT INTO abonnement (client_id, categorie_id, ville)
                     VALUES (?, NULL, NULL)'
                );
                $insert->execute([$clientId]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function partnerStats(int $partnerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut NOT IN ('annulee', 'refusee', 'expiree')) AS locations,
                (SELECT COALESCE(SUM(r.prix_total), 0)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut NOT IN ('annulee', 'refusee', 'expiree')) AS montant_locations,
                (SELECT ROUND(AVG(e.note), 1)
                 FROM evaluation e
                 JOIN reservation r ON r.id = e.reservation_id
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND e.cible = 'partenaire' AND e.visible = TRUE) AS note_moyenne,
                (SELECT COALESCE(SUM(r.prix_total), 0)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut = 'terminee') AS gains_total,
                (SELECT COUNT(*)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut = 'en_attente') AS locations_en_attente,
                (SELECT COUNT(*)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut = 'confirmee') AS locations_confirmees,
                (SELECT COUNT(*)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut = 'en_cours') AS locations_en_cours,
                (SELECT COUNT(*)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut = 'terminee') AS locations_terminees,
                (SELECT COUNT(*)
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND r.statut = 'refusee') AS reservations_refusees,
                (SELECT COUNT(*)
                 FROM annonce a
                 JOIN objet o ON o.id = a.objet_id
                 WHERE o.partenaire_id = ? AND a.statut = 'active'
                   AND a.premium_fin >= CURDATE()) AS annonces_premium"
        );
        $stmt->execute([
            $partnerId,
            $partnerId,
            $partnerId,
            $partnerId,
            $partnerId,
            $partnerId,
            $partnerId,
            $partnerId,
            $partnerId,
            $partnerId,
        ]);
        $stats = $stmt->fetch();
        $stats['locations'] = (int) $stats['locations'];
        $stats['montant_locations'] = (float) $stats['montant_locations'];
        $stats['gains_total'] = (float) $stats['gains_total'];
        $stats['locations_en_attente'] = (int) $stats['locations_en_attente'];
        $stats['locations_confirmees'] = (int) $stats['locations_confirmees'];
        $stats['locations_en_cours'] = (int) $stats['locations_en_cours'];
        $stats['locations_terminees'] = (int) $stats['locations_terminees'];
        $stats['reservations_refusees'] = (int) $stats['reservations_refusees'];
        $stats['annonces_premium'] = (int) $stats['annonces_premium'];

        return $stats;
    }

    public function partnerListings(int $partnerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.id AS annonce_id, o.nom, o.photo, c.nom AS categorie,
                    a.prix_jour, a.ville, a.statut, a.date_creation
             FROM annonce a
             JOIN objet o ON o.id = a.objet_id
             JOIN categorie c ON c.id = o.categorie_id
             WHERE o.partenaire_id = ?
             ORDER BY a.date_creation DESC
             LIMIT 6'
        );
        $stmt->execute([$partnerId]);

        return $stmt->fetchAll();
    }

    public function partnerRecentReservations(int $partnerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_debut, r.date_fin, r.prix_total, r.statut,
                    r.livraison, r.frais_livraison, r.adresse_livraison, r.etat_remise, r.client_id,
                    EXISTS (SELECT 1 FROM evaluation e
                            WHERE e.reservation_id = r.id AND e.auteur_id = o.partenaire_id) AS partenaire_a_evalue,
                    u.prenom AS client_prenom, u.nom AS client_nom,
                    u.surnom AS client_surnom, u.email AS client_email,
                    u.telephone AS client_telephone,
                    a.prix_jour, a.ville, o.nom AS objet, o.photo
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur u ON u.id = r.client_id
             WHERE o.partenaire_id = ?
             ORDER BY r.date_creation DESC
             LIMIT 8'
        );
        $stmt->execute([$partnerId]);

        return array_map([ContactPrivacy::class, 'forPartner'], $stmt->fetchAll());
    }

    public function partnerReviews(int $partnerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.note, e.commentaire, e.date_soumission, u.surnom AS auteur,
                    o.nom AS objet
             FROM evaluation e
             JOIN reservation r ON r.id = e.reservation_id
             JOIN utilisateur u ON u.id = e.auteur_id
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             WHERE o.partenaire_id = ? AND e.cible = 'partenaire' AND e.visible = TRUE
             ORDER BY e.date_soumission DESC
             LIMIT 5"
        );
        $stmt->execute([$partnerId]);

        return $stmt->fetchAll();
    }
}
