<?php
declare(strict_types=1);

require_once __DIR__ . '/../Services/MailService.php';

final class ReservationController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'reservations') {
            Response::error('Route introuvable.', 404);
        }

        $user = Auth::requireRole(['client', 'partenaire']);
        if ($method !== 'GET') {
            Csrf::verify();
        }

        $reservations = new Reservation($this->db);
        $reservations->expirePending();

        if ($method === 'GET' && count($parts) === 2 && ($parts[1] ?? '') === 'calendar') {
            if ($user['role'] !== 'partenaire') {
                Response::error('Le calendrier est réservé aux partenaires.', 403);
            }
            Response::ok($reservations->calendarForPartner((int) $user['id']));
        }

        if ($method === 'GET' && count($parts) === 1) {
            $items = $user['role'] === 'partenaire'
                ? $reservations->forPartner((int) $user['id'])
                : $reservations->forClient((int) $user['id']);
            Response::ok($items);
        }

        if ($method === 'POST' && count($parts) === 1) {
            if ($user['role'] !== 'client') {
                Response::error('Seuls les clients peuvent réserver un objet.', 403);
            }
            foreach (['annonce_id', 'date_debut', 'date_fin'] as $field) {
                if (!isset($data[$field]) || $data[$field] === '') {
                    Response::error('Veuillez remplir tous les champs obligatoires.', 422);
                }
            }
            foreach (['heure_debut', 'heure_fin'] as $field) {
                if (isset($data[$field]) && !is_string($data[$field])) {
                    Response::error('Les heures de réservation sont invalides.', 422);
                }
            }
            $delivery = filter_var(
                $data['livraison'] ?? false,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );
            if ($delivery === null) {
                Response::error('Option de livraison invalide.', 422);
            }
            $address = trim((string) ($data['adresse_livraison'] ?? ''));
            if ($delivery && $address === '') {
                Response::error('L’adresse est obligatoire pour une livraison.', 422);
            }
            if ($delivery && mb_strlen($address) > 255) {
                Response::error('L’adresse de livraison ne peut pas dépasser 255 caractères.', 422);
            }

            try {
                $newId = (new ReservationService($this->db))->create((int) $user['id'], [
                    'annonce_id' => (int) $data['annonce_id'],
                    'date_debut' => (string) $data['date_debut'],
                    'heure_debut' => ($data['heure_debut'] ?? '') !== '' ? $data['heure_debut'] : null,
                    'date_fin' => (string) $data['date_fin'],
                    'heure_fin' => ($data['heure_fin'] ?? '') !== '' ? $data['heure_fin'] : null,
                    'livraison' => $delivery ? 1 : 0,
                    'adresse_livraison' => $delivery ? $address : null,
                ]);
            } catch (DomainException $error) {
                Response::error($error->getMessage(), 409);
            } catch (InvalidArgumentException $error) {
                Response::error($error->getMessage(), 422);
            } catch (PDOException $error) {
                if ($error->getCode() === '45000') {
                    Response::error('Cet objet est déjà réservé pendant cette période.', 409);
                }
                throw $error;
            }
            Notification::safeReservationEvent($this->db, $newId, 'reservation_demandee');
            Response::ok(['id' => $newId], 'Demande de réservation envoyée.', 201);
        }

        if ($method === 'PATCH' && $id !== null && count($parts) === 3 && ($parts[2] ?? '') === 'statut') {
            $reservation = $reservations->find($id);
            if (!$reservation) {
                Response::error('Réservation introuvable.', 404);
            }
            $status = (string) ($data['statut'] ?? '');
            $isPartner = (int) $reservation['partenaire_id'] === (int) $user['id'];
            $isClient = (int) $reservation['client_id'] === (int) $user['id'];
            if (!$isPartner && !$isClient) {
                Response::error('Réservation introuvable.', 404);
            }
            if ($reservation['statut'] === 'expiree') {
                Response::error('Délai de réservation terminé; cette demande a expiré.', 409);
            }

            if ($status === 'annulee') {
                if (in_array($reservation['statut'], ['en_cours', 'terminee'], true)) {
                    Response::error('La réservation ne peut plus être annulée après le démarrage de la location.', 409);
                }
                if ($reservation['etat_remise'] === 'effectuee'
                    || ((bool) $reservation['livraison'] && $reservation['etat_remise'] === 'en_cours')) {
                    Response::error('La réservation ne peut plus être annulée après le début de la remise.', 409);
                }
                $allowedCurrent = ['en_attente', 'confirmee'];
                $successMessage = 'Réservation annulée.';
            } elseif ($status === 'confirmee' || $status === 'refusee') {
                if (!$isPartner) {
                    Response::error('Seul le partenaire peut traiter une demande.', 403);
                }
                $now = new DateTimeImmutable();
                $requestEnd = new DateTimeImmutable($reservation['date_fin'] . ' '
                    . ($reservation['heure_fin'] ?? '23:59:59'));
                $confirmationDeadline = (new DateTimeImmutable($reservation['date_creation']))
                    ->modify('+24 hours');
                if ($requestEnd <= $now || $confirmationDeadline <= $now) {
                    $reservations->updateStatus($id, 'expiree', ['en_attente']);
                    Response::error('Délai de réservation terminé; cette demande a expiré.', 409);
                }
                $allowedCurrent = ['en_attente'];
                $successMessage = $status === 'confirmee' ? 'Réservation confirmée.' : 'Demande refusée.';
            } elseif ($status === 'en_cours') {
                if (!$isPartner) {
                    Response::error('Seul le partenaire peut démarrer la location.', 403);
                }
                $reservationStart = new DateTimeImmutable(
                    $reservation['date_debut'] . ' ' . ($reservation['heure_debut'] ?? '00:00:00')
                );
                if ($reservationStart > new DateTimeImmutable()) {
                    Response::error('La location ne peut commencer avant sa date de début.', 409);
                }
                if ($reservation['etat_remise'] !== 'effectuee') {
                    Response::error('Confirmez d’abord la remise de l’objet au client.', 409);
                }
                $allowedCurrent = ['confirmee'];
                $successMessage = 'Location démarrée.';
            } elseif ($status === 'terminee') {
                if (!$isPartner) {
                    Response::error('Seul le partenaire peut terminer la location.', 403);
                }
                $reservationEnd = new DateTimeImmutable(
                    $reservation['date_fin'] . ' ' . ($reservation['heure_fin'] ?? '23:59:59')
                );
                if ($reservationEnd > new DateTimeImmutable()) {
                    Response::error('La location ne peut être terminée avant sa date de fin.', 409);
                }
                $allowedCurrent = ['en_cours'];
                $successMessage = 'Location terminée.';
            } else {
                Response::error('Statut invalide.', 422);
            }

            if (!in_array($reservation['statut'], $allowedCurrent, true)) {
                Response::error('Cette action n’est pas disponible pour le statut actuel.', 409);
            }

            if ($reservations->updateStatus($id, $status, $allowedCurrent)) {
                if ($status === 'confirmee' || $status === 'refusee') {
                    Notification::safeReservationEvent($this->db, $id, 'reservation_' . $status);
                } elseif ($status === 'annulee') {
                    Notification::safeReservationEvent(
                        $this->db,
                        $id,
                        $isClient ? 'reservation_annulee_client' : 'reservation_annulee_partenaire'
                    );
                } elseif ($status === 'terminee') {
                    Notification::safeReservationFinished($this->db, $id);
                }

                if ($status === 'confirmee') {
                    $emailSent = false;
                    try {
                        $details = $reservations->confirmationEmailDetails($id);
                        if (!$details) {
                            throw new RuntimeException('Détails de la réservation confirmée introuvables.');
                        }
                        $emailSent = MailService::sendReservationConfirmation(
                            (string) $details['partenaire_email'],
                            $details
                        );
                    } catch (RuntimeException $error) {
                        error_log('Gaming Rent : échec de l’e-mail de confirmation de réservation.');
                    } catch (PDOException $error) {
                        error_log('Gaming Rent : données indisponibles pour l’e-mail de confirmation de réservation.');
                    }
                    Response::ok(
                        ['email_sent' => $emailSent],
                        $emailSent
                            ? $successMessage . ' E-mail envoyé au partenaire.'
                            : $successMessage . ' L’e-mail au partenaire n’a pas pu être envoyé.'
                    );
                }
                Response::ok(null, $successMessage);
            }
            if (in_array($status, ['confirmee', 'refusee'], true)) {
                $reservations->expirePending();
                $latestReservation = $reservations->find($id);
                if (($latestReservation['statut'] ?? null) === 'expiree') {
                    Response::error('Délai de réservation terminé; cette demande a expiré.', 409);
                }
            }
            Response::error('La réservation a changé entre-temps. Actualisez la page.', 409);
        }

        if ($method === 'PATCH' && $id !== null && count($parts) === 3 && ($parts[2] ?? '') === 'remise') {
            if ($user['role'] !== 'partenaire') {
                Response::error('Seuls les partenaires peuvent gérer la remise.', 403);
            }
            $reservation = $reservations->find($id);
            if (!$reservation || (int) $reservation['partenaire_id'] !== (int) $user['id']) {
                Response::error('Réservation introuvable.', 404);
            }
            if (!in_array($reservation['statut'], ['confirmee', 'en_cours'], true)) {
                Response::error('La remise est disponible après confirmation de la réservation.', 409);
            }

            $deliveryStatus = (string) ($data['etat_remise'] ?? '');
            $currentDeliveryStatus = $reservation['etat_remise'] ?? 'a_preparer';
            $isDelivery = (bool) $reservation['livraison'];
            $allowedNextStatuses = $isDelivery
                ? ['a_preparer' => ['en_cours'], 'en_cours' => ['effectuee']]
                : ['a_preparer' => ['prete'], 'prete' => ['effectuee']];
            if (!in_array($deliveryStatus, $allowedNextStatuses[$currentDeliveryStatus] ?? [], true)) {
                Response::error('Cette étape de remise n’est pas autorisée.', 409);
            }
            if ($reservations->updateDeliveryStatus(
                $id,
                $deliveryStatus,
                $currentDeliveryStatus,
                ['confirmee', 'en_cours']
            )) {
                Response::ok(null, 'État de remise mis à jour.');
            }
            Response::error('La réservation a changé entre-temps. Actualisez la page.', 409);
        }

        Response::error('Route ou méthode non prise en charge.', 404);
    }
}
