<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class CategorieController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'categories' && $method === 'GET') {
            Response::ok($db->query('SELECT id,nom FROM categorie ORDER BY nom')->fetchAll());
        }
        if ($resource === 'categories' && $method === 'POST') {
            Auth::requireRole(['admin']); Request::requireFields($data,['nom']);
            $s=$db->prepare('INSERT INTO categorie(nom) VALUES(?)'); $s->execute([$data['nom']]);
            Response::ok(['id'=>(int)$db->lastInsertId()],'Catégorie créée.',201);
        }
    }
}
