<?php
declare(strict_types=1);

// Responsabilité unique : valider, enregistrer et supprimer les fichiers photo.
final class PhotoUploader
{
    public const MAX_PHOTOS = 5;

    private const MAX_BYTES = 2 * 1024 * 1024;
    private const WEB_DIR = '/uploads/annonces/';
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @return string[] Chemins web des photos enregistrées. */
    public function store(array $files, int $slotsLeft): array
    {
        $normalizedFiles = $this->normalize($files);
        if ($normalizedFiles === []) {
            return [];
        }
        if ($slotsLeft < 1 || count($normalizedFiles) > $slotsLeft) {
            throw new InvalidArgumentException('Maximum ' . self::MAX_PHOTOS . ' photos par objet.');
        }

        // Valider tous les fichiers avant d'enregistrer le premier.
        $extensions = [];
        foreach ($normalizedFiles as $file) {
            $extensions[] = $this->extensionOf($file);
        }

        $savedPaths = [];
        try {
            $directory = $this->directory();

            foreach ($normalizedFiles as $index => $file) {
                $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$index];
                if (!move_uploaded_file($file['tmp_name'], $directory . $filename)) {
                    throw new InvalidArgumentException("Impossible d'enregistrer une photo.");
                }
                $savedPaths[] = self::WEB_DIR . $filename;
            }

            return $savedPaths;
        } catch (Throwable $exception) {
            $this->deleteMany($savedPaths);
            throw $exception;
        }
    }

    public function delete(string $webPath): void
    {
        $filename = basename($webPath);
        $filePath = $this->directory() . $filename;

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    private function deleteMany(array $paths): void
    {
        foreach ($paths as $path) {
            $this->delete($path);
        }
    }

    private function extensionOf(array $file): string
    {
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException("Échec de l'envoi d'une photo.");
        }
        if ($file['size'] < 1 || $file['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException('Chaque photo doit faire 2 Mo maximum.');
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mimeType])) {
            throw new InvalidArgumentException('Formats acceptés : JPG, PNG ou WebP.');
        }

        return self::TYPES[$mimeType];
    }

    private function normalize(array $files): array
    {
        if (!isset($files['name'], $files['tmp_name'], $files['error'], $files['size'])) {
            return [];
        }

        $normalized = [];
        foreach ((array) $files['name'] as $index => $name) {
            $error = $files['error'][$index] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $normalized[] = [
                'name' => $name,
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $error,
                'size' => (int) ($files['size'][$index] ?? 0),
            ];
        }

        return $normalized;
    }

    private function directory(): string
    {
        $directory = dirname(__DIR__) . '/uploads/annonces/';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException("Impossible de créer le dossier des photos.");
        }

        return $directory;
    }
}
