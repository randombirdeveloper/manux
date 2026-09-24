<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Backup\DatabaseBackupService;
use App\Database\Connection;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseBackupServiceTest extends TestCase
{
    private string $tempSqlFile;
    private string $tempSqliteFile;

    protected function setUp(): void
    {
        $this->tempSqlFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_backup_' . uniqid('', true) . '.sql';
        $this->tempSqliteFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_backup_db_' . uniqid('', true) . '.sqlite';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempSqlFile)) {
            @unlink($this->tempSqlFile);
        }
        if (file_exists($this->tempSqliteFile)) {
            @unlink($this->tempSqliteFile);
        }
    }

    public function testSplitSqlStatementsHandlesComplexCases(): void
    {
        $service = new DatabaseBackupService();
        $sql = "
            -- Line comment
            CREATE TABLE test (id INT, note TEXT);
            /* Block comment with ; inside */
            INSERT INTO test (id, note) VALUES (1, 'Hello; World; with; semicolons');
            INSERT INTO test (id, note) VALUES (2, 'It\'s a test; with escaped \' quotes');
            INSERT INTO test (id, note) VALUES (3, \"Double; quoted; text\");
        ";

        $statements = $service->splitSqlStatements($sql);

        $this->assertCount(4, $statements);
        $this->assertStringStartsWith('CREATE TABLE test', $statements[0]);
        $this->assertStringContainsString("'Hello; World; with; semicolons'", $statements[1]);
        $this->assertStringContainsString("'It\'s a test; with escaped \' quotes'", $statements[2]);
        $this->assertStringContainsString('"Double; quoted; text"', $statements[3]);
    }

    public function testRestoreThrowsExceptionOnInvalidFile(): void
    {
        $service = new DatabaseBackupService();
        $this->expectException(InvalidArgumentException::class);
        $service->restoreSql('/non/existent/path/backup.sql');
    }

    public function testRestoreThrowsExceptionOnBadSqlAndDoesNotSwallow(): void
    {
        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => $this->tempSqliteFile,
        ]);
        $service = new DatabaseBackupService($connection);

        $badSql = "
            CREATE TABLE valid_table (id INTEGER PRIMARY KEY);
            INSERT INTO non_existent_table (id) VALUES (1);
        ";
        file_put_contents($this->tempSqlFile, $badSql);

        $this->expectException(RuntimeException::class);
        $service->restoreSql($this->tempSqlFile);
    }

    public function testExportAndRestoreSqliteDatabase(): void
    {
        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => $this->tempSqliteFile,
        ]);
        $pdo = $connection->getPdo();
        $pdo->exec("CREATE TABLE users_test (id INTEGER PRIMARY KEY, name TEXT, email TEXT);");
        $pdo->exec("INSERT INTO users_test (id, name, email) VALUES (1, 'John Doe', 'john@example.com');");
        $pdo->exec("INSERT INTO users_test (id, name, email) VALUES (2, 'Jane; Special', 'jane@example.com');");

        $service = new DatabaseBackupService($connection);
        $service->exportSql($this->tempSqlFile);

        $this->assertFileExists($this->tempSqlFile);
        $content = (string)file_get_contents($this->tempSqlFile);
        $this->assertStringContainsString('users_test', $content);
        $this->assertStringContainsString('Jane; Special', $content);

        $restoreDbFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_restore_db_' . uniqid('', true) . '.sqlite';
        $restoreConn = new Connection([
            'driver' => 'sqlite',
            'database' => $restoreDbFile,
        ]);
        $restoreService = new DatabaseBackupService($restoreConn);
        $restoreService->restoreSql($this->tempSqlFile);

        $stmt = $restoreConn->getPdo()->query("SELECT COUNT(*) FROM users_test");
        $this->assertEquals(2, (int)$stmt->fetchColumn());

        @unlink($restoreDbFile);
    }
}
