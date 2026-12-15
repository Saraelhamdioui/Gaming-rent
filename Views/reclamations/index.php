<?php
declare(strict_types=1);

Auth::requireRole(['client', 'partenaire']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}

header('Location: ' . $baseUrl . '/espace#reclamations', true, 302);
exit;
