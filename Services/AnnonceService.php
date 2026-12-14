<?php
declare(strict_types=1);

final class AnnonceService
{
    private Annonce $annonces;
    private Objet $objets;
    private Photo $photos;
    private PhotoUploader $uploader;

    public function __construct(private PDO $db)
    {
        $this->annonces = new Annonce($db);
        $this->objets = new Objet($db);
        $this->photos = new Photo($db);
        $this->uploader = new PhotoUploader();
    }

    public function create(int $partenaireId, array $data, array $files = []): int
    {
        $uploadedPaths = [];

        try {
            $this->db->beginTransaction();

            $objetId = $this->objets->create($partenaireId, $data, null);
            $annonceId = $this->annonces->create($objetId, $this->withCoordinates($data));

            if ($this->hasFiles($files)) {
                $uploadedPaths = $this->uploader->store($files, PhotoUploader::MAX_PHOTOS);
                foreach ($uploadedPaths as $path) {
                    $this->photos->add($objetId, $path);
                }
                if ($uploadedPaths !== []) {
                    $this->objets->updatePhoto($objetId, $uploadedPaths[0]);
                }
            }

            $this->db->commit();
            Notification::safeAnnounce($this->db, $annonceId, 'ajout');
            return $annonceId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->deleteUploadedFiles($uploadedPaths);
            throw $exception;
        }
    }

    public function update(array $existing, array $data): void
    {
        $this->db->beginTransaction();

        try {
            $this->objets->update((int) $existing['objet_id'], $data);
            $this->annonces->update((int) $existing['annonce_id'], $this->withCoordinates($data));
            $this->db->commit();
            Notification::safeAnnounce($this->db, (int) $existing['annonce_id'], 'modification');
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function addPhotos(array $annonce, array $files): void
    {
        $objetId = (int) $annonce['objet_id'];
        $availableSlots = PhotoUploader::MAX_PHOTOS - $this->photos->count($objetId);
        $uploadedPaths = $this->uploader->store($files, $availableSlots);

        try {
            $this->db->beginTransaction();
            foreach ($uploadedPaths as $path) {
                $this->photos->add($objetId, $path);
            }

            if (empty($annonce['photo']) && $uploadedPaths !== []) {
                if ($uploadedPaths !== []) {
                    $this->objets->updatePhoto($objetId, $uploadedPaths[0]);
                }
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->deleteUploadedFiles($uploadedPaths);
            throw $exception;
        }
    }

    public function deletePhoto(array $annonce, int $photoId): void
    {
        $photo = $this->photos->find($photoId);
        if ($photo === null || (int) $photo['objet_id'] !== (int) $annonce['objet_id']) {
            Response::error('Photo introuvable.', 404);
        }

        $objetId = (int) $annonce['objet_id'];
        $this->db->beginTransaction();

        try {
            $this->photos->delete($photoId);
            $remainingPhotos = $this->photos->forObjet($objetId);
            $this->objets->updatePhoto($objetId, $remainingPhotos[0]['chemin'] ?? null);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->uploader->delete($photo['chemin']);
    }

    private function withCoordinates(array $data): array
    {
        [$data['latitude'], $data['longitude']] = Ville::coordinates($data['ville']);
        return $data;
    }

    private function hasFiles(array $files): bool
    {
        if (!isset($files['name'], $files['error']) || !is_array($files['name']) || !is_array($files['error'])) {
            return false;
        }

        foreach ($files['error'] as $error) {
            if ($error !== UPLOAD_ERR_NO_FILE) {
                return true;
            }
        }

        return false;
    }

    private function deleteUploadedFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $this->uploader->delete($path);
        }
    }
}
