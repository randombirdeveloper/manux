#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\CliBootstrap;
use App\Database\Connection;
use App\Database\Query\QueryBuilder;

if (!isset($argv[1])) {
    fwrite(STDERR, "Usage: php bin/restore.php <backup-file.json>" . PHP_EOL);
    exit(1);
}

$inputFile = $argv[1];
if (!is_file($inputFile)) {
    fwrite(STDERR, "Backup file not found: {$inputFile}" . PHP_EOL);
    exit(1);
}

$container = CliBootstrap::init();

/** @var Connection $connection */
$connection = $container->get(Connection::class);
$builder = new QueryBuilder($connection);

$data = json_decode((string)file_get_contents($inputFile), true);
if (!is_array($data) || !isset($data['tables']) || !is_array($data['tables'])) {
    fwrite(STDERR, "Invalid backup format in file: {$inputFile}" . PHP_EOL);
    exit(1);
}

$connection->beginTransaction();
try {
    foreach ($data['tables'] as $table => $rows) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', (string)$table)) {
            continue;
        }
        $builder->newQuery()->table((string)$table)->delete();
        if (!is_array($rows) || $rows === []) {
            continue;
        }
        $builder->newQuery()->table((string)$table)->batchInsert($rows);
    }
    $connection->commit();
    echo "Restore completed successfully from: {$inputFile}" . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    if ($connection->inTransaction()) {
        $connection->rollBack();
    }
    fwrite(STDERR, "Restore failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
