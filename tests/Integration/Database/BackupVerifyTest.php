<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Console\Commands\BackupVerifyCommand;
use App\Database\Backup\BackupVerificationService;
use App\Database\Backup\DatabaseBackupService;
use App\Database\Connection;
use PDO;
use PHPUnit\Framework\TestCase;

final class BackupVerifyTest extends TestCase
{
    private PDO $pdo;
    private Connection $connection;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE test_users (id INTEGER PRIMARY KEY, name TEXT, email TEXT)');
        $this->pdo->exec('CREATE TABLE test_posts (id INTEGER PRIMARY KEY, user_id INTEGER, content TEXT)');

        $this->pdo->exec("INSERT INTO test_users VALUES (1, 'Alice', 'alice@test.com')");
        $this->pdo->exec("INSERT INTO test_users VALUES (2, 'Bob', 'bob@test.com')");
        $this->pdo->exec("INSERT INTO test_posts VALUES (10, 1, 'Hello from Alice')");

        $this->connection = new Connection($this->pdo);
    }

    public function testBackupVerificationServicePassesWithMatchingTables(): void
    {
        $backupService = new DatabaseBackupService($this->connection);
        $service = new BackupVerificationService($this->connection, $backupService);

        $tempPath = sys_get_temp_dir() . '/test_backup_' . bin2hex(random_bytes(6)) . '.sql';
        $result = $service->verify($tempPath);

        self::assertSame('verified', $result['status']);
        self::assertTrue($result['parity']);
        self::assertGreaterThanOrEqual(2, $result['tables_verified']);
        self::assertSame(3, $result['total_rows_restored']);
        self::assertFileDoesNotExist($tempPath);
    }

    public function testBackupVerifyCommandReportsSuccess(): void
    {
        $backupService = new DatabaseBackupService($this->connection);
        $service = new BackupVerificationService($this->connection, $backupService);
        $command = new BackupVerifyCommand(null, $service);

        ob_start();
        $exitCode = $command->execute([]);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('100%', $output);
    }
}
