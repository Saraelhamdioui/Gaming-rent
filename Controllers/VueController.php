<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class VueController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'vues' && ($parts[1] ?? '') === 'fiche-client' && $id && $method === 'GET') {
            $s=$db->prepare('SELECT * FROM vue_fiche_client WHERE id=?'); $s->execute([$id]); Response::ok($s->fetch() ?: null);
        }
        if ($resource === 'vues' && ($parts[1] ?? '') === 'annonces-recherche' && $method === 'GET') {
            Response::ok($db->query('SELECT * FROM vue_annonces_recherche')->fetchAll());
        }
    }
}
