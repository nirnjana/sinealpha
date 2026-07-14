<?php

require_once __DIR__ . '/src/OrderImporter.php';

function envValue(string $key, ?string $default = null): ?string
{
    $value = getenv($key);

    return $value === false ? $default : $value;
}

$jsonPath = $argv[1] ?? __DIR__ . '/orders_raw.json';

$host = envValue('DB_HOST', '127.0.0.1');
$port = envValue('DB_PORT', '3306');
$database = envValue('DB_NAME', 'order_ingestion');
$username = envValue('DB_USER', 'root');
$password = envValue('DB_PASS', '');

$dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $importer = new OrderImporter($pdo);
    $summary = $importer->import($jsonPath);

    echo "Import complete." . PHP_EOL;
    echo "Processed: {$summary['processed']}" . PHP_EOL;
    echo "Failed: {$summary['failed']}" . PHP_EOL;
    echo "Duplicates updated: {$summary['duplicates_updated']}" . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, "Import failed: {$exception->getMessage()}" . PHP_EOL);
    exit(1);
}
