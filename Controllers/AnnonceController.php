<?php
declare(strict_types=1);

final class AnnonceController extends Controller
{
    private Annonce $annonces;
    private AnnonceService $service;
    private AnnonceValidator $validator;
    private Photo $photos;
    private Categorie $categories;

    public function __construct(PDO $db)
    {
        parent::__construct($db);

        $this->annonces = new Annonce($db);
        $this->service = new AnnonceService($db);
        $this->validator = new AnnonceValidator();
        $this->photos = new Photo($db);
        $this->categories = new Categorie($db);
    }

    public function handle(
        string $resource,
        string $method,
        array $parts,
        ?int $id,
        array $data
    ): void {
        if ($resource !== 'annonces') {
            Response::error('Route introuvable.', 404);
        }

        $user = Auth::requireRole(['partenaire', 'admin']);

        // Toutes les opérations qui modifient les données sont protégées par CSRF.
        if ($method !== 'GET') {
            Csrf::verify();
        }

        // GET /api/annonces : annonces du partenaire connecté.
        if ($method === 'GET' && $id === null && count($parts) === 1) {
            Response::ok($this->annonces->byPartner((int) $user['id']));
        }

        // POST /api/annonces : création d'une annonce.
        if ($method === 'POST' && $id === null && count($parts) === 1) {
            $result = $this->validator->annonce($data, $this->categories->ids());
            if ($result['errors'] !== []) {
                Response::error('Veuillez vérifier les champs.', 422, $result['errors']);
            }

            try {
                $annonceId = $this->service->create(
                    (int) $user['id'],
                    $result['data'],
                    $_FILES['photos'] ?? []
                );
            } catch (InvalidArgumentException $exception) {
                Response::error($exception->getMessage(), 422);
            }

            Response::ok(['id' => $annonceId], 'Annonce créée avec succès.', 201);
        }

        if ($id === null) {
            Response::error('Identifiant d’annonce manquant.', 400);
        }

        $annonce = $this->annonces->findById($id);
        if (
            $annonce === null
            || ((int) $annonce['partenaire_id'] !== (int) $user['id'] && $user['role'] !== 'admin')
        ) {
            Response::error('Annonce introuvable.', 404);
        }

        // GET /api/annonces/{id} : détails et photos.
        if ($method === 'GET' && count($parts) === 2) {
            $annonce['photos'] = $this->photos->forObjet((int) $annonce['objet_id']);
            Response::ok($annonce);
        }

        // PATCH /api/annonces/{id} : modification des informations.
        if ($method === 'PATCH' && count($parts) === 2) {
            $result = $this->validator->annonce($data, $this->categories->ids());
            if ($result['errors'] !== []) {
                Response::error('Veuillez vérifier les champs.', 422, $result['errors']);
            }

            $this->service->update($annonce, $result['data']);
            Response::ok(null, 'Annonce modifiée avec succès.');
        }

        // POST /api/annonces/{id}/archive : archivage logique.
        if ($method === 'POST' && count($parts) === 3 && ($parts[2] ?? '') === 'archive') {
            $this->annonces->setStatut($id, 'archivee');
            Response::ok(null, 'Annonce archivée avec succès.');
        }

        if ($method === 'POST' && count($parts) === 3 && ($parts[2] ?? '') === 'reactivate') {
            if ($this->annonces->isBlocked($id)) {
                Response::error('Cette annonce a été bloquée par l’administration.', 403);
            }
            $this->annonces->setStatut($id, 'active');
            Notification::safeAnnounce($this->db, $id, 'ajout');
            Response::ok(null, 'Annonce réactivée avec succès.');
        }

        // POST /api/annonces/{id}/photos : ajout de photos.
        if ($method === 'POST' && count($parts) === 3 && ($parts[2] ?? '') === 'photos') {
            try {
                $this->service->addPhotos($annonce, $_FILES['photos'] ?? []);
                Notification::safeAnnounce($this->db, $id, 'modification');
            } catch (InvalidArgumentException $exception) {
                Response::error($exception->getMessage(), 422);
            }
            Response::ok(
                $this->photos->forObjet((int) $annonce['objet_id']),
                'Photos ajoutées avec succès.'
            );
        }

        // DELETE /api/annonces/{id}/photos/{photoId} : suppression d'une photo.
        if (
            $method === 'DELETE'
            && count($parts) === 4
            && ($parts[2] ?? '') === 'photos'
            && ctype_digit((string) $parts[3])
        ) {
            $this->service->deletePhoto($annonce, (int) $parts[3]);
            Response::ok(null, 'Photo supprimée avec succès.');
        }

        Response::error('Méthode ou route non prise en charge.', 405);
    }
}
