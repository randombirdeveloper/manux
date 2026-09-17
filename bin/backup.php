#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\CliBootstrap;
use App\Database\Connection;
use App\Database\Query\QueryBuilder;

$container = CliBootstrap::init();

/** @var Connection $connection */
$connection = $container->get(Connection::class);
$queryBuilder = new QueryBuilder($connection);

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
        $dump['tables'][$table] = $queryBuilder->newQuery()->table($table)->get();
    } catch (Throwable) {
        $dump['tables'][$table] = [];
    }
}

file_put_contents($outputFile, json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "Backup successfully created: {$outputFile}" . PHP_EOL;
exit(0);
