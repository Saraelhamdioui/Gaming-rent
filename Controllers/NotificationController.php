<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class NotificationController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'notifications' && $method === 'GET') {
            $u=Auth::requireUser(); Response::ok((new Notification($db))->mine((int)$u['id']));
        }
        if ($resource === 'notifications' && $id && ($parts[2] ?? '') === 'read' && $method === 'PATCH') {
            $u=Auth::requireUser();
            $s=$db->prepare('UPDATE notification SET lue=1 WHERE id=? AND utilisateur_id=?'); $s->execute([$id,(int)$u['id']]);
            Response::ok(null,'Notification marquée comme lue.');
        }
    }
}
