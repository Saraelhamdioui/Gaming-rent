<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class ReservationController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'reservations' && $method === 'POST') {
            $u=Auth::requireRole(['client']);
            Request::requireFields($data,['annonce_id','date_debut','date_fin']);
            if (!Validator::date($data['date_debut']) || !Validator::date($data['date_fin']) || $data['date_fin'] < $data['date_debut']) Response::error('Période invalide.',422);
            $rid=(new Reservation($db))->create((int)$u['id'],$data);
            Response::ok(['reservation_id'=>$rid],'Réservation créée.',201);
        }
        if ($resource === 'reservations' && $method === 'GET') {
            $u=Auth::requireUser();
            if ($u['role']==='client') Response::ok((new Reservation($db))->mine((int)$u['id']));
            $sql='SELECT r.*,o.nom AS objet,u.surnom AS client FROM reservation r JOIN annonce a ON a.id=r.annonce_id JOIN objet o ON o.id=a.objet_id JOIN utilisateur u ON u.id=r.client_id ORDER BY r.date_creation DESC';
            Response::ok($db->query($sql)->fetchAll());
        }
        if ($resource === 'reservations' && $id && ($parts[2] ?? '') === 'status' && $method === 'PATCH') {
            $u=Auth::requireRole(['partenaire','admin']);
            Request::requireFields($data,['statut']);
            if (!Validator::enum($data['statut'],['en_attente','confirmee','terminee','annulee'])) Response::error('Statut invalide.',422);
            $check=$db->prepare('SELECT o.partenaire_id FROM reservation r JOIN annonce a ON a.id=r.annonce_id JOIN objet o ON o.id=a.objet_id WHERE r.id=?');
            $check->execute([$id]); $owner=$check->fetchColumn();
            if ($owner===false || ($u['role']!=='admin' && (int)$owner!==(int)$u['id'])) Response::error('Accès refusé.',403);
            (new Reservation($db))->updateStatus($id,$data['statut']);
            Response::ok(null,'Statut de réservation modifié.');
        }
    }
}
