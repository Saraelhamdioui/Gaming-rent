<?php
declare(strict_types=1);

final class PremiumService
{
    public function __construct(private PDO $db) {}

    public function forPartner(int $partnerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.id AS annonce_id, a.prix_jour, a.ville, a.statut,
                    a.premium_debut, a.premium_fin, a.premium_duree, o.nom
             FROM annonce a
             JOIN objet o ON o.id = a.objet_id
             WHERE o.partenaire_id = ? AND a.statut = 'active'
             ORDER BY a.date_creation DESC"
        );
        $stmt->execute([$partnerId]);
        return $stmt->fetchAll();
    }

    public function activate(int $annonceId, int $partnerId, int $days): array
    {
        if (!in_array($days, [7, 15, 30], true)) {
            throw new InvalidArgumentException('Durée Premium invalide.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT a.premium_debut, a.premium_fin
                 FROM annonce a
                 JOIN objet o ON o.id = a.objet_id
                 WHERE a.id = ? AND o.partenaire_id = ? AND a.statut = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$annonceId, $partnerId]);
            $annonce = $stmt->fetch();
            if (!$annonce) {
                throw new InvalidArgumentException('Annonce introuvable ou non modifiable.');
            }

            $today = new DateTimeImmutable('today');
            $isPremium = $annonce['premium_fin'] !== null
                && new DateTimeImmutable($annonce['premium_fin']) >= $today;
            $start = $isPremium && $annonce['premium_debut'] !== null
                ? new DateTimeImmutable($annonce['premium_debut'])
                : $today;
            $baseEnd = $isPremium
                ? new DateTimeImmutable($annonce['premium_fin'])
                : $today;
            $end = $baseEnd->modify('+' . ($days - ($isPremium ? 0 : 1)) . ' days');

            $update = $this->db->prepare(
                'UPDATE annonce SET premium_debut = ?, premium_fin = ?, premium_duree = ? WHERE id = ?'
            );
            $update->execute([
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
                $days,
                $annonceId,
            ]);
            $this->db->commit();

            return [
                'premium_debut' => $start->format('Y-m-d'),
                'premium_fin' => $end->format('Y-m-d'),
                'premium_duree' => $days,
                'remise_pourcentage' => [7 => 10, 15 => 15, 30 => 20][$days],
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
