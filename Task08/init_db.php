<?php

declare(strict_types=1);

// Recreates the SQLite database file data/university.db from data/db_init.sql.
// Usage: php init_db.php

$databasePath = __DIR__ . '/data/university.db';
$sqlPath = __DIR__ . '/data/db_init.sql';

try {
    $sql = file_get_contents($sqlPath);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $sqlPath);
    }

    if (file_exists($databasePath)) {
        unlink($databasePath);
    }

    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($sql);

    echo 'Database created: ' . $databasePath . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
