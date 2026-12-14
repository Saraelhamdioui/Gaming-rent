<?php
declare(strict_types=1);

// Routeur du serveur PHP local : php -S localhost:8000 router.php
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (preg_match('~(?:^|/)\.|\\\\|\x00~', $path)) {
    http_response_code(403);
    exit('Accès interdit.');
}
$file = realpath(__DIR__ . $path);
if (preg_match('~^/(assets|uploads)/~i', $path) && $file !== false && is_file($file)) {
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $root = realpath(__DIR__ . '/assets');
    $uploads = realpath(__DIR__ . '/uploads');
    $logs = realpath(__DIR__ . '/uploads/logs');
    $inAssets = str_starts_with($file, $root . DIRECTORY_SEPARATOR);
    $inUploads = str_starts_with($file, $uploads . DIRECTORY_SEPARATOR) && !str_starts_with($file, $logs . DIRECTORY_SEPARATOR);
    if (($inAssets && in_array($extension, ['css','js','png','jpg','jpeg','gif','webp','svg','ico','woff','woff2','mp4','webm'], true)) ||
        ($inUploads && in_array($extension, ['png','jpg','jpeg','gif','webp'], true))) {
        return false;
    }
}
if (preg_match('~^/(Controllers|Models|Core|Config|Database|Views|Services|tests|scripts|import|vendor|uploads|assets)(/|$)~i', $path)) {
    http_response_code(403);
    exit('Accès interdit.');
}
if (preg_match('~^/(?:composer\.(?:json|lock)|README\.md|router\.php)$~i', $path)) {
    http_response_code(403);
    exit('Accès interdit.');
}
require __DIR__ . '/index.php';
