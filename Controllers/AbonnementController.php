<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class AbonnementController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'abonnements' && $method === 'POST') {
            $u=Auth::requireRole(['client']); 
            $s=$db->prepare('INSERT INTO abonnement(client_id,categorie_id,ville) VALUES(?,?,?)');
            $s->execute([(int)$u['id'],$data['categorie_id']??null,$data['ville']??null]);
            Response::ok(['id'=>(int)$db->lastInsertId()],'Abonnement créé.',201);
        }
        if ($resource === 'abonnements' && $method === 'GET') {
            $u=Auth::requireRole(['client']);
            $s=$db->prepare('SELECT * FROM abonnement WHERE client_id=?'); $s->execute([(int)$u['id']]);
            Response::ok($s->fetchAll());
        }
        if ($resource === 'abonnements' && $id && $method === 'DELETE') {
            $u=Auth::requireRole(['client']);
            $s=$db->prepare('DELETE FROM abonnement WHERE id=? AND client_id=?'); $s->execute([$id,(int)$u['id']]);
            Response::ok(null,'Abonnement supprimé.');
        }
    }
}
