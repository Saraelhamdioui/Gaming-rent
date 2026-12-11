<?php
declare(strict_types=1);

final class PremiumController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'premium' || $method !== 'POST' || $id === null || count($parts) !== 2) {
            Response::error('Route introuvable.', 404);
        }

        $user = Auth::requireRole(['partenaire']);
        Csrf::verify();
        $days = filter_var($data['duree'] ?? null, FILTER_VALIDATE_INT);
        if ($days === false) {
            Response::error('Veuillez choisir une durée Premium valide.', 422);
        }

        try {
            $period = (new PremiumService($this->db))->activate($id, (int) $user['id'], $days);
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        }

        Response::ok($period, 'Option Premium activée.');
    }
}
