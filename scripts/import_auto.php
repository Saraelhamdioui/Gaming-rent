<?php
declare(strict_types=1);
// Importe Database/schema.sql (création de la base, tables, vues, trigger, catégories).
// Usage : php import_auto.php

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement.'); }

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

$pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$delimiter = ';';
$buffer = '';
$count = 0;
foreach (file(dirname(__DIR__) . '/Database/schema.sql', FILE_IGNORE_NEW_LINES) as $line) {
    $trim = trim($line);
    if ($buffer === '' && ($trim === '' || str_starts_with($trim, '--'))) continue;
    if (stripos($trim, 'DELIMITER ') === 0) { $delimiter = trim(substr($trim, 10)); continue; }
    $buffer .= $line . "\n";
    if (str_ends_with($trim, $delimiter)) {
        $sql = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));
        if ($sql !== '') { $pdo->exec($sql); $count++; }
        $buffer = '';
    }
}
echo "Import terminé : {$count} instructions exécutées.\n";
