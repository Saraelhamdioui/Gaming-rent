<?php
declare(strict_types=1);

final class ReservationService
{
    public function __construct(private PDO $db) {}

    public function create(int $clientId, array $data): int
    {
        [$startAt, $endAt] = $this->validateDates(
            $data['date_debut'],
            $data['date_fin'],
            $data['heure_debut'] ?? null,
            $data['heure_fin'] ?? null
        );
        $data['heure_debut'] = $this->normalizeTime($data['heure_debut'] ?? null);
        $data['heure_fin'] = $this->normalizeTime($data['heure_fin'] ?? null);
        $this->db->beginTransaction();

        try {
            $annonce = $this->lockAnnonce((int) $data['annonce_id']);
            $expirePending = $this->db->prepare(
                "UPDATE reservation
                 SET statut = 'expiree'
                 WHERE annonce_id = ?
                   AND statut = 'en_attente'
                   AND (
                       date_creation <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                       OR TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) <= NOW()
                   )"
            );
            $expirePending->execute([(int) $data['annonce_id']]);
            $this->checkAnnonceDates($annonce, $data);
            $this->checkAvailability((int) $data['annonce_id'], $startAt, $endAt);

            $days = (new DateTimeImmutable($data['date_debut']))
                ->diff(new DateTimeImmutable($data['date_fin']))->days + 1;
            $data['client_id'] = $clientId;
            $discountPercentage = PremiumPricing::discountPercentage(
                $annonce['premium_duree'] !== null ? (int) $annonce['premium_duree'] : null,
                $annonce['premium_debut'],
                $annonce['premium_fin']
            );
            $dailyPriceCents = PremiumPricing::discountedPriceCents(
                (float) $annonce['prix_jour'],
                $discountPercentage
            );
            $data['prix_jour_applique'] = $dailyPriceCents / 100;
            $data['remise_pourcentage'] = $discountPercentage;
            $deliveryFeeCents = !empty($data['livraison'])
                ? (int) round((float) $annonce['frais_livraison'] * 100)
                : 0;
            $data['frais_livraison'] = $deliveryFeeCents / 100;
            $data['prix_total'] = ($days * $dailyPriceCents + $deliveryFeeCents) / 100;

            $reservationId = (new Reservation($this->db))->create($data);
            $this->db->commit();
            return $reservationId;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function lockAnnonce(int $annonceId): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.id, a.prix_jour, a.frais_livraison,
                    a.premium_duree, a.premium_debut, a.premium_fin,
                    a.date_disponibilite, a.heure_disponibilite,
                    a.date_fin_disponibilite, a.heure_fin_disponibilite
             FROM annonce a
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur p ON p.id = o.partenaire_id AND p.actif = TRUE
             WHERE a.id = ? AND a.statut = 'active' FOR UPDATE"
        );
        $stmt->execute([$annonceId]);
        $annonce = $stmt->fetch();

        if (!$annonce) {
            throw new InvalidArgumentException('Cette annonce n’est pas disponible.');
        }
        return $annonce;
    }

    private function validateDates(string $start, string $end, ?string $startTime, ?string $endTime): array
    {
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $end);
        $today = new DateTimeImmutable('today');

        if (!$startDate || !$endDate || $startDate->format('Y-m-d') !== $start
            || $endDate->format('Y-m-d') !== $end || $startDate < $today || $endDate < $startDate
            || ($startTime !== null && !Validator::time($startTime))
            || ($endTime !== null && !Validator::time($endTime))) {
            throw new InvalidArgumentException('Veuillez choisir une période valide.');
        }

        if ($startDate->diff($endDate)->days + 1 > 3) {
            throw new InvalidArgumentException('La durée maximale de location est de 3 jours.');
        }

        $startAt = new DateTimeImmutable($start . ' ' . ($startTime ?? '00:00:00'));
        $endAt = new DateTimeImmutable($end . ' ' . ($endTime ?? '23:59:59'));
        if ($endAt <= $startAt
            || ($start === date('Y-m-d') && $startTime !== null && $startAt < new DateTimeImmutable())) {
            throw new InvalidArgumentException('Veuillez choisir des dates et des heures valides.');
        }

        return [$startAt, $endAt];
    }

    private function checkAnnonceDates(array $annonce, array $data): void
    {
        $availableFrom = new DateTimeImmutable(
            $annonce['date_disponibilite'] . ' ' . ($annonce['heure_disponibilite'] ?? '00:00:00')
        );
        $availableUntil = $annonce['date_fin_disponibilite'] !== null
            ? new DateTimeImmutable(
                $annonce['date_fin_disponibilite'] . ' ' . ($annonce['heure_fin_disponibilite'] ?? '23:59:59')
            )
            : null;
        $requestedFrom = new DateTimeImmutable(
            $data['date_debut'] . ' ' . ($data['heure_debut'] ?? '00:00:00')
        );
        $requestedUntil = new DateTimeImmutable(
            $data['date_fin'] . ' ' . ($data['heure_fin'] ?? '23:59:59')
        );

        if ($requestedFrom < $availableFrom || ($availableUntil !== null && $requestedUntil > $availableUntil)) {
            throw new InvalidArgumentException('La période dépasse les dates de disponibilité de l’annonce.');
        }
    }

    private function checkAvailability(int $annonceId, DateTimeImmutable $startAt, DateTimeImmutable $endAt): void
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM reservation
             WHERE annonce_id = :annonce
               AND (
                 (statut = 'en_attente'
                   AND date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                   AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > NOW())
                 OR (
                   statut IN ('confirmee', 'en_cours')
                   AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > NOW()
                 )
               )
               AND TIMESTAMP(date_debut, COALESCE(heure_debut, '00:00:00')) < :fin
               AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > :debut
             LIMIT 1"
        );
        $stmt->execute([
            ':annonce' => $annonceId,
            ':fin' => $endAt->format('Y-m-d H:i:s'),
            ':debut' => $startAt->format('Y-m-d H:i:s'),
        ]);

        if ($stmt->fetch()) {
            throw new DomainException('Cet objet est déjà réservé pendant cette période.');
        }
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}
