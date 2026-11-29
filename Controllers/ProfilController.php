<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class ProfilController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'profile' && $method === 'PATCH') {
            $u=Auth::requireUser(); (new User($db))->updateProfile((int)$u['id'],$data);
            Response::ok((new User($db))->find((int)$u['id']),'Profil modifié.');
        }
    }
}
