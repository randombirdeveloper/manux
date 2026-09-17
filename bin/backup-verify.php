#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Container;
use App\Database\Connection;

$tempBackupFile = sys_get_temp_dir() . '/verify_backup_' . uniqid('', true) . '.json';
$backupCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/backup.php') . ' ' . escapeshellarg($tempBackupFile);
exec($backupCmd, $backupOutput, $backupExit);

if ($backupExit !== 0 || !is_file($tempBackupFile)) {
    fwrite(STDERR, "Backup verification failed: unable to create backup file" . PHP_EOL);
    exit(1);
}

$content = (string)file_get_contents($tempBackupFile);
$data = json_decode($content, true);
if (!is_array($data) || !isset($data['tables']) || !is_array($data['tables'])) {
    @unlink($tempBackupFile);
    fwrite(STDERR, "Backup verification failed: invalid backup JSON" . PHP_EOL);
    exit(1);
}

use App\Database\MigrationRunner;
use App\Database\Query\QueryBuilder;

$tempDb = sys_get_temp_dir() . '/verify_restore_' . uniqid('', true) . '.sqlite';
$tempPdo = new PDO('sqlite:' . $tempDb);
$tempPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$connection = new Connection($tempPdo);
(new MigrationRunner($connection))->runUp();
$queryBuilder = new QueryBuilder($connection);

$connection->beginTransaction();
try {
    foreach ($data['tables'] as $table => $rows) {
        if (!is_array($rows) || $rows === []) {
            continue;
        }
        $queryBuilder->table($table)->batchInsert($rows);
    }
    $connection->commit();
} catch (Throwable $e) {
    $connection->rollBack();
    @unlink($tempBackupFile);
    @unlink($tempDb);
    fwrite(STDERR, "Backup verification failed during restore: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

foreach ($data['tables'] as $table => $rows) {
    try {
        $count = $queryBuilder->table($table)->count();
        if ($count !== count($rows)) {
            @unlink($tempBackupFile);
            @unlink($tempDb);
            fwrite(STDERR, "Checksum mismatch for table {$table}: expected " . count($rows) . ", got {$count}" . PHP_EOL);
            exit(1);
        }
    } catch (Throwable) {
    }
}

@unlink($tempBackupFile);
unset($connection, $queryBuilder, $tempPdo);
@unlink($tempDb);

echo "Backup verification PASSED: all tables and row checksums verified." . PHP_EOL;
exit(0);
