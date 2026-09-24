<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\DatabaseManager;
use App\Database\Dialects\SqliteDialect;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseManagerIntegrationTest extends TestCase
{
    private DatabaseManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $config = [
            'default' => 'sqlite',
            'fetch_mode' => PDO::FETCH_ASSOC,
            'statement_cache_size' => 10,
            'connections' => [
                'sqlite' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
            ],
        ];
        $this->manager = new DatabaseManager($config);
    }

    public function testGetConnectionAndPdo(): void
    {
        $conn = $this->manager->connection('sqlite');
        self::assertInstanceOf(Connection::class, $conn);

        $pdo = $this->manager->getPdo('sqlite');
        self::assertInstanceOf(PDO::class, $pdo);
        self::assertTrue($this->manager->ping('sqlite'));
    }

    public function testGetDialect(): void
    {
        $dialect = $this->manager->getDialect('sqlite');
        self::assertInstanceOf(SqliteDialect::class, $dialect);
    }

    public function testTransaction(): void
    {
        $pdo = $this->manager->getPdo('sqlite');
        $pdo->exec('CREATE TABLE IF NOT EXISTS test_mgr (id INTEGER PRIMARY KEY, val TEXT)');

        $result = $this->manager->transaction(function () use ($pdo): string {
            $pdo->exec("INSERT INTO test_mgr (val) VALUES ('saved')");
            return 'success';
        }, 'sqlite');

        self::assertSame('success', $result);

        $stmt = $pdo->query('SELECT COUNT(*) FROM test_mgr');
        self::assertSame(1, (int)$stmt->fetchColumn());
    }

    public function testReconnectAndDisconnect(): void
    {
        $conn1 = $this->manager->connection('sqlite');
        $conn2 = $this->manager->reconnect('sqlite');

        self::assertNotSame($conn1, $conn2);

        $this->manager->disconnect('sqlite');
        $conn3 = $this->manager->connection('sqlite');
        self::assertNotSame($conn2, $conn3);
    }
}
