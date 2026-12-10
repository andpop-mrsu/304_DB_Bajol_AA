<?php

declare(strict_types=1);

// Recreates the SQLite database file from db_init.sql.
// Usage: php init_db.php

$databasePath = __DIR__ . '/university.db';
$sqlPath = __DIR__ . '/db_init.sql';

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
