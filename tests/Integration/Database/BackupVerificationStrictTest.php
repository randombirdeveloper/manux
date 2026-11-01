<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Backup\BackupVerificationService;
use App\Database\Backup\DatabaseBackupService;
use App\Database\Connection;
use PDO;
use PHPUnit\Framework\TestCase;

final class BackupVerificationStrictTest extends TestCase
{
    public function testVerificationFailsWhenSqlIsCorrupt(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE sample (id INTEGER PRIMARY KEY, title TEXT)');
        $pdo->exec("INSERT INTO sample VALUES (1, 'Test')");

        $connection = new Connection($pdo);
        $backupService = new DatabaseBackupService($connection);
        $service = new BackupVerificationService($connection, $backupService);

        $tempPath = sys_get_temp_dir() . '/corrupt_test_' . bin2hex(random_bytes(4)) . '.sql';
        file_put_contents($tempPath, "CREATE TABLE sample (id INTEGER PRIMARY KEY);\nINVALID SQL STATEMENT SYNTAX !!!;\n");

        $targetPdo = new PDO('sqlite::memory:');
        $result = $service->verify($tempPath, $targetPdo, false);

        self::assertSame('failed', $result['status']);
        self::assertFalse($result['parity']);
        self::assertStringContainsString('sql_execution_failed', $result['error']);
    }

    public function testVerificationDetectsMissingTableInRestore(): void
    {
        $srcPdo = new PDO('sqlite::memory:');
        $srcPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $srcPdo->exec('CREATE TABLE table_a (id INTEGER PRIMARY KEY)');
        $srcPdo->exec('CREATE TABLE table_b (id INTEGER PRIMARY KEY)');
        $srcPdo->exec("INSERT INTO table_a VALUES (1)");
        $srcPdo->exec("INSERT INTO table_b VALUES (1)");

        $targetPdo = new PDO('sqlite::memory:');
        $targetPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $targetPdo->exec('CREATE TABLE table_a (id INTEGER PRIMARY KEY)');
        $targetPdo->exec("INSERT INTO table_a VALUES (1)");

        $connection = new Connection($srcPdo);
        $backupService = new DatabaseBackupService($connection);
        $service = new BackupVerificationService($connection, $backupService);

        $tempPath = sys_get_temp_dir() . '/missing_table_' . bin2hex(random_bytes(4)) . '.sql';
        file_put_contents($tempPath, "SELECT 1;\n");

        $result = $service->verify($tempPath, $targetPdo, false);

        self::assertSame('mismatch', $result['status']);
        self::assertFalse($result['parity']);
        self::assertArrayHasKey('table_b', $result['tables']);
        self::assertFalse($result['tables']['table_b']['parity']);
    }

    public function testBackupVerificationServicePassesAndCommandReportsSuccess(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE test_users (id INTEGER PRIMARY KEY, name TEXT, email TEXT)');
        $pdo->exec("INSERT INTO test_users VALUES (1, 'Alice', 'alice@test.com')");

        $connection = new Connection($pdo);
        $backupService = new DatabaseBackupService($connection);
        $service = new BackupVerificationService($connection, $backupService);

        $tempPath = sys_get_temp_dir() . '/test_backup_' . bin2hex(random_bytes(6)) . '.sql';
        $result = $service->verify($tempPath);

        self::assertSame('verified', $result['status']);
        self::assertTrue($result['parity']);
        self::assertFileDoesNotExist($tempPath);

        $command = new \App\Console\Commands\BackupVerifyCommand(null, $service);
        ob_start();
        $exitCode = $command->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('100%', $output);
    }
}
