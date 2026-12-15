<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI uniquement.');
}

require_once dirname(__DIR__) . '/Config/database.php';

$path = dirname(__DIR__) . '/Database/gamingrent.sql';

if (!is_readable($path)) {
    exit("Fichier gamingrent.sql introuvable.\n");
}

$pdo = Database::connection();

if ($pdo->query('SHOW FULL TABLES')->fetchColumn() !== false) {
    exit("Import annule : la base doit etre vide.\n");
}

$delimiter = ';';
$buffer = '';
$count = 0;

foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
    $trim = trim($line);

    if ($buffer === '' && ($trim === '' || str_starts_with($trim, '--'))) {
        continue;
    }

    if (stripos($trim, 'DELIMITER ') === 0) {
        $delimiter = trim(substr($trim, 10));
        continue;
    }

    $buffer .= $line . "\n";

    if (str_ends_with($trim, $delimiter)) {
        $sql = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));

        if ($sql !== '') {
            if (preg_match('/^SELECT\b/i', $sql)) {
                $pdo->query($sql)->closeCursor();
            } else {
                $pdo->exec($sql);
            }

            $count++;
        }

        $buffer = '';
    }
}

echo "Import termine : {$count} instructions executees.\n";
