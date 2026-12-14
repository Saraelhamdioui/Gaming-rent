<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/Messagerie.php';
require_once __DIR__ . '/../Models/AuthRateLimit.php';
require_once __DIR__ . '/../Services/MailService.php';

final class MessagesController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'messages') {
            Response::error('Route introuvable.', 404);
        }

        $user = Auth::requireRole(['client', 'partenaire']);
        if ($method !== 'GET') {
            Csrf::verify();
            (new AuthRateLimit($this->db))->check('message-send-user:' . $user['id'], 30);
        }
        $messages = new Messagerie($this->db);
        $userId = (int) $user['id'];

        if ($method === 'GET' && count($parts) === 1) {
            Response::ok($messages->conversationsForUser($userId));
        }

        if ($method === 'GET' && count($parts) === 3 && $parts[1] === 'start'
            && ctype_digit((string) $parts[2])) {
            if ($user['role'] !== 'client') {
                Response::error('Seuls les clients peuvent démarrer une conversation.', 403);
            }
            $start = $messages->startInfo((int) $parts[2], $userId);
            if (!$start) {
                Response::error('Annonce introuvable ou indisponible.', 404);
            }
            Response::ok($start);
        }

        if ($method === 'GET' && count($parts) === 3 && $parts[1] === 'reservation'
            && ctype_digit((string) $parts[2])) {
            $start = $messages->reservationStartInfo((int) $parts[2], $userId);
            if (!$start) {
                Response::error('Réservation introuvable.', 404);
            }
            Response::ok($start);
        }

        if ($method === 'GET' && count($parts) === 2 && ctype_digit((string) $parts[1])) {
            $thread = $messages->threadForUser((int) $parts[1], $userId);
            if (!$thread) {
                Response::error('Conversation introuvable.', 404);
            }
            Response::ok($thread);
        }

        if ($method === 'POST' && count($parts) === 1) {
            $fromReservation = isset($data['reservation_id']);
            if (!$fromReservation && $user['role'] !== 'client') {
                Response::error('Seuls les clients peuvent démarrer une conversation.', 403);
            }
            $sourceId = filter_var(
                $data[$fromReservation ? 'reservation_id' : 'annonce_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            $content = $this->messageContent($data);
            if ($sourceId === false || $sourceId < 1) {
                Response::error($fromReservation ? 'Réservation invalide.' : 'Annonce invalide.', 422);
            }

            try {
                $conversationId = $fromReservation
                    ? $messages->createReservationMessage($userId, $sourceId, $content)
                    : $messages->createConversationMessage($userId, $sourceId, $content);
            } catch (InvalidArgumentException $error) {
                Response::error($error->getMessage(), 422);
            } catch (PDOException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                    Response::error('La conversation existe déjà. Actualisez la page.', 409);
                }
                throw $error;
            }
            if ($conversationId === null) {
                Response::error('Réservation introuvable.', 404);
            }
            $emailSent = $this->notifyRecipient($messages, $conversationId, $userId, (string) $user['surnom']);
            Response::ok(
                ['conversation_id' => $conversationId, 'email_notification_sent' => $emailSent],
                $emailSent
                    ? 'Message envoyé et notification e-mail transmise.'
                    : 'Message enregistré, mais la notification e-mail n’a pas pu être envoyée.'
            );
        }

        if ($method === 'POST' && count($parts) === 2 && ctype_digit((string) $parts[1])) {
            $content = $this->messageContent($data);
            $conversationId = (int) $parts[1];
            try {
                $recipientId = $messages->reply($conversationId, $userId, $content);
            } catch (InvalidArgumentException $error) {
                Response::error($error->getMessage(), 422);
            }
            if ($recipientId === null) {
                Response::error('Conversation introuvable.', 404);
            }
            $emailSent = $this->notifyRecipient($messages, $conversationId, $userId, (string) $user['surnom']);
            Response::ok(
                ['conversation_id' => $conversationId, 'email_notification_sent' => $emailSent],
                $emailSent
                    ? 'Réponse envoyée et notification e-mail transmise.'
                    : 'Réponse enregistrée, mais la notification e-mail n’a pas pu être envoyée.'
            );
        }

        Response::error('Route ou méthode non prise en charge.', 404);
    }

    private function messageContent(array $data): string
    {
        $content = $data['message'] ?? null;
        if (!Validator::text($content, 1, 2000)) {
            Response::error('Le message doit contenir entre 1 et 2000 caractères.', 422);
        }
        return trim($content);
    }

    private function notifyRecipient(Messagerie $messages, int $conversationId, int $senderId, string $senderName): bool
    {
        $details = $messages->notificationDetails($conversationId, $senderId);
        if (!$details) {
            throw new RuntimeException('Destinataire de conversation introuvable.');
        }
        try {
            return MailService::sendMessageNotification(
                (string) $details['destinataire_email'],
                $senderName,
                (string) $details['objet'],
                $conversationId
            );
        } catch (RuntimeException $error) {
            error_log('Gaming Rent : échec de l’envoi de la notification e-mail d’un message.');
            return false;
        }
    }
}
