<?php
declare(strict_types=1);

// Contrôleur issu des routes existantes ; comportement métier conservé.
final class EvaluationController extends Controller
{
    public function handle(string $resource, string $method, array $parts, ?int $id, array $data): void
    {
        $db = $this->db;
        if ($resource === 'evaluations' && $method === 'POST') {
            $u=Auth::requireUser(); Request::requireFields($data,['reservation_id','cible','note']);
            if (!Validator::enum($data['cible'],['objet','partenaire','client']) || !filter_var($data['note'],FILTER_VALIDATE_INT) || (int)$data['note']<1 || (int)$data['note']>5) Response::error('Évaluation invalide.',422);
            $s=$db->prepare('SELECT id FROM reservation WHERE id=? AND statut="terminee" AND (client_id=? OR EXISTS(SELECT 1 FROM annonce a JOIN objet o ON o.id=a.objet_id WHERE a.id=reservation.annonce_id AND o.partenaire_id=?))');
            $s->execute([(int)$data['reservation_id'],(int)$u['id'],(int)$u['id']]);
            if (!$s->fetch()) Response::error('Vous ne pouvez pas évaluer cette réservation.',403);
            $ins=$db->prepare('INSERT INTO evaluation(reservation_id,auteur_id,cible,note,commentaire) VALUES(?,?,?,?,?)');
            try { $ins->execute([(int)$data['reservation_id'],(int)$u['id'],$data['cible'],(int)$data['note'],$data['commentaire']??null]); }
            catch(PDOException $e) { Response::error('Évaluation déjà envoyée ou données invalides.',409); }
            Response::ok(['id'=>(int)$db->lastInsertId()],'Évaluation enregistrée.',201);
        }
    }
}
