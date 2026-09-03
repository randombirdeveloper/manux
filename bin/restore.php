#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Container;
use App\Database\Connection;

if (!isset($argv[1])) {
    fwrite(STDERR, "Usage: php bin/restore.php <backup-file.json>" . PHP_EOL);
    exit(1);
}

$inputFile = $argv[1];
if (!is_file($inputFile)) {
    fwrite(STDERR, "Backup file not found: {$inputFile}" . PHP_EOL);
    exit(1);
}

$container = new Container();
$providers = require __DIR__ . '/../config/providers.php';
foreach ($providers as $providerClass) {
    if (class_exists($providerClass)) {
        $provider = new $providerClass($container);
        $provider->register();
        $provider->boot();
    }
}

/** @var Connection $connection */
$connection = $container->get(Connection::class);
$pdo = $connection->getPdo();

$data = json_decode((string)file_get_contents($inputFile), true);
if (!is_array($data) || !isset($data['tables']) || !is_array($data['tables'])) {
    fwrite(STDERR, "Invalid backup format in file: {$inputFile}" . PHP_EOL);
    exit(1);
}

$pdo->beginTransaction();
try {
    foreach ($data['tables'] as $table => $rows) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', (string)$table)) {
            continue;
        }
        $pdo->exec("DELETE FROM {$table}");
        if (!is_array($rows) || $rows === []) {
            continue;
        }
        $columns = array_keys($rows[0]);
        $columnList = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
        $paramList = implode(', ', array_map(fn($c) => ":{$c}", $columns));
        $stmt = $pdo->prepare("INSERT INTO {$table} ({$columnList}) VALUES ({$paramList})");
        foreach ($rows as $row) {
            $stmt->execute($row);
        }
    }
    $pdo->commit();
    echo "Restore completed successfully from: {$inputFile}" . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Restore failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
