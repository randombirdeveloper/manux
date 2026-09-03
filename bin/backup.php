#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Container;
use App\Database\Connection;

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

$backupDir = __DIR__ . '/../storage/backups';
if (!is_dir($backupDir)) {
    @mkdir($backupDir, 0755, true);
}

$outputFile = $argv[1] ?? ($backupDir . '/backup_' . date('Ymd_His') . '.json');

$tables = ['categories', 'users', 'threads', 'posts', 'badges'];
$dump = [
    'created_at' => date('c'),
    'tables' => [],
];

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT * FROM {$table}");
        $dump['tables'][$table] = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable) {
        $dump['tables'][$table] = [];
    }
}

file_put_contents($outputFile, json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "Backup successfully created: {$outputFile}" . PHP_EOL;
exit(0);
