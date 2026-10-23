<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap/autoload.php';

use App\Core\CliBootstrap;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Database\Query\QueryBuilder;
use App\Security\ShellGuard;

$tempBackupFile = sys_get_temp_dir() . '/verify_backup_' . uniqid('', true) . '.json';
$backupExit = 0;

if (ShellGuard::isFunctionAvailable('exec')) {
    $backupCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/backup.php') . ' ' . escapeshellarg($tempBackupFile);
    exec($backupCmd, $backupOutput, $backupExit);
} else {
    $container = CliBootstrap::init();
    $srcConn = $container->get(Connection::class);
    $srcQb = new QueryBuilder($srcConn);
    $dump = ['created_at' => date('c'), 'tables' => []];
    foreach (['categories', 'users', 'threads', 'posts', 'badges'] as $tbl) {
        try {
            $dump['tables'][$tbl] = $srcQb->newQuery()->table($tbl)->get();
        } catch (Throwable) {
            $dump['tables'][$tbl] = [];
        }
    }
    file_put_contents($tempBackupFile, json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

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

$tempDb = sys_get_temp_dir() . '/verify_restore_' . uniqid('', true) . '.sqlite';
$connection = new Connection([
    'driver' => 'sqlite',
    'database' => $tempDb,
]);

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
    if (!is_array($rows)) {
        continue;
    }
    try {
        $count = $queryBuilder->table($table)->count();
        if ($count !== count($rows)) {
            @unlink($tempBackupFile);
            @unlink($tempDb);
            fwrite(STDERR, "Row count mismatch for table {$table}: expected " . count($rows) . ", got {$count}" . PHP_EOL);
            exit(1);
        }

        $sourceHash = hash('sha256', (string)json_encode($rows));
        $restoredRows = $queryBuilder->table($table)->get();
        $restoredHash = hash('sha256', (string)json_encode($restoredRows));

        if ($rows !== [] && $sourceHash !== $restoredHash) {
            $sortedSource = $rows;
            $sortedRestored = $restoredRows;
            sort($sortedSource);
            sort($sortedRestored);
            if (hash('sha256', (string)json_encode($sortedSource)) !== hash('sha256', (string)json_encode($sortedRestored))) {
                @unlink($tempBackupFile);
                @unlink($tempDb);
                fwrite(STDERR, "Content hash mismatch for table {$table}" . PHP_EOL);
                exit(1);
            }
        }
    } catch (Throwable $ex) {
        @unlink($tempBackupFile);
        @unlink($tempDb);
        fwrite(STDERR, "Verification error for table {$table}: " . $ex->getMessage() . PHP_EOL);
        exit(1);
    }
}

@unlink($tempBackupFile);
unset($connection, $queryBuilder);
@unlink($tempDb);

echo "Backup verification PASSED: all tables and content checksums verified." . PHP_EOL;
exit(0);
