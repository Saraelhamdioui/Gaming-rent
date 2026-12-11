<?php
declare(strict_types=1);

final class FavoriController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        if ($resource !== 'favoris') {
            Response::error('Route introuvable.', 404);
        }

        $user = Auth::requireRole(['client', 'partenaire']);
        $favorites = new Favori($this->db);

        if ($method === 'GET' && count($parts) === 1) {
            Response::ok($favorites->forClient((int) $user['id']));
        }

        if ($method !== 'GET') {
            Csrf::verify();
        }

        if ($method === 'POST' && count($parts) === 1) {
            $annonceId = filter_var($data['annonce_id'] ?? null, FILTER_VALIDATE_INT);
            if ($annonceId === false || $annonceId === null || $annonceId < 1) {
                Response::error('Annonce invalide.', 422);
            }
            if (!$favorites->add((int) $user['id'], $annonceId)) {
                Response::error('Cette annonce n’est plus disponible.', 404);
            }

            Response::ok(['annonce_id' => $annonceId], 'Annonce ajoutée aux favoris.', 201);
        }

        if ($method === 'DELETE' && $id !== null && count($parts) === 2) {
            $favorites->remove((int) $user['id'], $id);
            Response::ok(['annonce_id' => $id], 'Annonce retirée des favoris.');
        }

        Response::error('Route ou méthode non prise en charge.', 404);
    }
}
