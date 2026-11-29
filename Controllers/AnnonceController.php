<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class AnnonceController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'annonces' && $method === 'GET') {
            Response::ok((new Listing($db))->search($_GET));
        }
        if ($resource === 'annonces' && $method === 'POST') {
            $u=Auth::requireRole(['partenaire','admin']);
            Request::requireFields($data,['categorie_id','nom','prix_jour','ville','date_disponibilite']);
            if (!Validator::positiveNumber($data['prix_jour'])) Response::error('Le prix doit être supérieur à zéro.',422);
            if (!Validator::date($data['date_disponibilite'])) Response::error('Date de disponibilité invalide.',422);
            if (!empty($data['date_fin_disponibilite']) && !Validator::date($data['date_fin_disponibilite'])) Response::error('Date de fin invalide.',422);
            $listing=new Listing($db); $db->beginTransaction();
            try {
                $objectId=$listing->createObject((int)$u['id'],$data);
                $annonceId=$listing->createListing($objectId,$data);
                (new Notification($db))->createForSubscribers($annonceId,'ajout',(int)$u['id']);
                $db->commit();
            } catch(Throwable $e) { $db->rollBack(); throw $e; }
            Response::ok(['objet_id'=>$objectId,'annonce_id'=>$annonceId],'Annonce publiée.',201);
        }
        if ($resource === 'annonces' && $id && ($parts[2] ?? '') === 'archive' && $method === 'PATCH') {
            $u=Auth::requireRole(['partenaire','admin']);
            if (!(new Listing($db))->archive($id,(int)$u['id']) && $u['role'] !== 'admin') Response::error('Annonce introuvable ou accès refusé.',404);
            Response::ok(null,'Annonce archivée.');
        }
    }
}
