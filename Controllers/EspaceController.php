<?php
declare(strict_types=1);

final class EspaceController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'espace' || ($parts[1] ?? '') !== 'alertes' || count($parts) !== 2) {
            Response::error('Route introuvable.', 404);
        }

        $user = Auth::requireRole(['client']);
        if ($method === 'GET') {
            Response::ok(['active' => (new Espace($this->db))->clientAlertsEnabled((int) $user['id'])]);
        }

        if (!in_array($method, ['POST', 'DELETE'], true)) {
            Response::error('Méthode non prise en charge.', 405);
        }
        Csrf::verify();
        (new Espace($this->db))->setClientAlerts((int) $user['id'], $method === 'POST');
        Response::ok(['active' => $method === 'POST'], 'Préférences enregistrées.');
    }
}
