<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Console\Commands\DatabaseTransferCommand;
use App\Core\Path;
use App\Database\Connection;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseTransferTest extends TestCase
{
    private PDO $sourcePdo;
    private PDO $targetPdo;
    private Connection $sourceConn;
    private Connection $targetConn;
    private string $manifestPath;

    protected function setUp(): void
    {
        $this->sourcePdo = new PDO('sqlite::memory:');
        $this->sourcePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->targetPdo = new PDO('sqlite::memory:');
        $this->targetPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->sourcePdo->exec('CREATE TABLE test_forums (id INTEGER PRIMARY KEY, title TEXT, slug TEXT)');
        $this->sourcePdo->exec('CREATE TABLE test_topics (id INTEGER PRIMARY KEY, forum_id INTEGER, name TEXT)');

        $this->targetPdo->exec('CREATE TABLE test_forums (id INTEGER PRIMARY KEY, title TEXT, slug TEXT)');
        $this->targetPdo->exec('CREATE TABLE test_topics (id INTEGER PRIMARY KEY, forum_id INTEGER, name TEXT)');

        $this->sourcePdo->exec("INSERT INTO test_forums VALUES (1, 'General Discussion', 'general')");
        $this->sourcePdo->exec("INSERT INTO test_forums VALUES (2, 'News & Announcements', 'news')");
        $this->sourcePdo->exec("INSERT INTO test_topics VALUES (101, 1, 'Welcome Topic')");
        $this->sourcePdo->exec("INSERT INTO test_topics VALUES (102, 2, 'Version 2 Release')");

        $this->sourceConn = new Connection($this->sourcePdo);
        $this->targetConn = new Connection($this->targetPdo);

        $this->manifestPath = Path::storage('database_transfer_rollback.json');
        if (file_exists($this->manifestPath)) {
            @unlink($this->manifestPath);
        }
    }

    protected function tearDown(): void
    {
        if (file_exists($this->manifestPath)) {
            @unlink($this->manifestPath);
        }
    }

    public function testDatabaseTransferDryRunReportsCounts(): void
    {
        $command = new DatabaseTransferCommand(null, $this->sourceConn, $this->targetConn);

        ob_start();
        $exitCode = $command->execute(['--from=sqlite', '--to=mariadb', '--dry-run']);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Dry-run', (string)$output);
        self::assertStringContainsString('2 tables', (string)$output);
        self::assertStringContainsString('4 total rows', (string)$output);
    }

    public function testDatabaseTransferReplicatesDataAndVerifiesParity(): void
    {
        $command = new DatabaseTransferCommand(null, $this->sourceConn, $this->targetConn);

        ob_start();
        $exitCode = $command->execute(['--from=sqlite', '--to=mariadb']);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('100% parity', (string)$output);
        self::assertFileExists($this->manifestPath);

        $manifest = json_decode((string)file_get_contents($this->manifestPath), true);
        self::assertIsArray($manifest);
        self::assertSame(2, $manifest['tables_replicated']);
        self::assertSame(4, $manifest['rows_copied']);
        self::assertTrue($manifest['verification']['is_consistent']);

        $stmt = $this->targetPdo->query('SELECT COUNT(*) FROM test_forums');
        self::assertSame(2, (int)($stmt ? $stmt->fetchColumn() : 0));

        $stmt = $this->targetPdo->query('SELECT COUNT(*) FROM test_topics');
        self::assertSame(2, (int)($stmt ? $stmt->fetchColumn() : 0));
    }

    public function testDatabaseTransferIdenticalDriversFails(): void
    {
        $command = new DatabaseTransferCommand(null, $this->sourceConn, $this->targetConn);

        ob_start();
        $exitCode = $command->execute(['--from=sqlite', '--to=sqlite']);
        $output = ob_get_clean();

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('cannot be identical', (string)$output);
    }
}
