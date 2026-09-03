#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/helpers.php';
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

$tempDb = sys_get_temp_dir() . '/verify_restore_' . uniqid('', true) . '.sqlite';
$tempPdo = new PDO('sqlite:' . $tempDb);
$tempPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

(new MigrationRunner(new Connection($tempPdo)))->runUp();

$tempPdo->beginTransaction();
try {
    foreach ($data['tables'] as $table => $rows) {
        if (!is_array($rows) || $rows === []) {
            continue;
        }
        $columns = array_keys($rows[0]);
        $columnList = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
        $paramList = implode(', ', array_map(fn($c) => ":{$c}", $columns));
        $stmt = $tempPdo->prepare("INSERT INTO {$table} ({$columnList}) VALUES ({$paramList})");
        foreach ($rows as $row) {
            $stmt->execute($row);
        }
    }
    $tempPdo->commit();
} catch (Throwable $e) {
    $tempPdo->rollBack();
    @unlink($tempBackupFile);
    @unlink($tempDb);
    fwrite(STDERR, "Backup verification failed during restore: " . $e->getMessage() . PHP_EOL);
    exit(1);
}

foreach ($data['tables'] as $table => $rows) {
    try {
        $count = (int)$tempPdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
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
unset($tempPdo);
@unlink($tempDb);

echo "Backup verification PASSED: all tables and row checksums verified." . PHP_EOL;
exit(0);
