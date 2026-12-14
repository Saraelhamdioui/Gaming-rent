<?php
declare(strict_types=1);

final class ReservationService
{
    public function __construct(private PDO $db) {}

    public function create(int $clientId, array $data): int
    {
        $this->validateDates($data['date_debut'], $data['date_fin']);
        $this->db->beginTransaction();

        try {
            $annonce = $this->lockAnnonce((int) $data['annonce_id']);
            $this->checkAnnonceDates($annonce, $data['date_debut'], $data['date_fin']);
            $this->checkAvailability((int) $data['annonce_id'], $data['date_debut'], $data['date_fin']);

            $days = (new DateTimeImmutable($data['date_debut']))
                ->diff(new DateTimeImmutable($data['date_fin']))->days + 1;
            $data['client_id'] = $clientId;
            $dailyPriceCents = (int) round((float) $annonce['prix_jour'] * 100);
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
                    a.date_disponibilite, a.date_fin_disponibilite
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

    private function validateDates(string $start, string $end): void
    {
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $end);
        $today = new DateTimeImmutable('today');

        if (!$startDate || !$endDate || $startDate->format('Y-m-d') !== $start
            || $endDate->format('Y-m-d') !== $end || $startDate < $today || $endDate < $startDate) {
            throw new InvalidArgumentException('Veuillez choisir une période valide.');
        }
    }

    private function checkAnnonceDates(array $annonce, string $start, string $end): void
    {
        if ($start < $annonce['date_disponibilite']
            || ($annonce['date_fin_disponibilite'] && $end > $annonce['date_fin_disponibilite'])) {
            throw new InvalidArgumentException('La période dépasse les dates de disponibilité de l’annonce.');
        }
    }

    private function checkAvailability(int $annonceId, string $start, string $end): void
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM reservation
             WHERE annonce_id = :annonce
               AND statut IN ('en_attente', 'confirmee', 'en_cours')
               AND date_debut <= :fin AND date_fin >= :debut
             LIMIT 1"
        );
        $stmt->execute([':annonce' => $annonceId, ':fin' => $end, ':debut' => $start]);

        if ($stmt->fetch()) {
            throw new DomainException('Cet objet est déjà réservé pendant cette période.');
        }
    }
}
