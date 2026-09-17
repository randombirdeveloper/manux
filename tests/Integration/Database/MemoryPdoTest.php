<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\MemoryPdo;
use PDO;
use PHPUnit\Framework\TestCase;

final class MemoryPdoTest extends TestCase
{
    private MemoryPdo $pdo;

    protected function setUp(): void
    {
        $this->pdo = new MemoryPdo(':memory:');
    }

    public function testExecCreatesAndDropsTable(): void
    {
        self::assertSame(0, $this->pdo->exec('CREATE TABLE IF NOT EXISTS test_items (id INT)'));
        self::assertTrue($this->pdo->hasTable('test_items'));

        self::assertSame(0, $this->pdo->exec('DROP TABLE IF EXISTS test_items'));
        self::assertFalse($this->pdo->hasTable('test_items'));
    }

    public function testInsertSelectUpdateDeleteWorkflow(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS users (id INT, name VARCHAR, status VARCHAR)');

        $insertStmt = $this->pdo->prepare('INSERT INTO users (name, status) VALUES (:name, :status)');
        self::assertTrue($insertStmt->execute(['name' => 'Alice', 'status' => 'active']));
        self::assertTrue($insertStmt->execute(['name' => 'Bob', 'status' => 'pending']));
        self::assertSame('2', $this->pdo->lastInsertId());

        $selectStmt = $this->pdo->prepare('SELECT * FROM users WHERE status = :status');
        self::assertTrue($selectStmt->execute(['status' => 'active']));
        $results = $selectStmt->fetchAll(PDO::FETCH_ASSOC);
        self::assertCount(1, $results);
        self::assertSame('Alice', $results[0]['name']);

        $updateStmt = $this->pdo->prepare('UPDATE users SET status = :status WHERE id = :id');
        self::assertTrue($updateStmt->execute(['id' => 1, 'status' => 'inactive']));

        $verifyStmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        self::assertTrue($verifyStmt->execute(['id' => 1]));
        $updated = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        self::assertSame('inactive', $updated['status']);

        $deleteStmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        self::assertTrue($deleteStmt->execute(['id' => 2]));
        self::assertSame(1, $deleteStmt->rowCount());

        $finalStmt = $this->pdo->prepare('SELECT COUNT(*) FROM users');
        self::assertTrue($finalStmt->execute());
        $count = $finalStmt->fetchColumn();
        self::assertSame(1, $count);
    }

    public function testTransactionMethods(): void
    {
        self::assertFalse($this->pdo->inTransaction());
        self::assertTrue($this->pdo->beginTransaction());
        self::assertTrue($this->pdo->inTransaction());
        self::assertTrue($this->pdo->commit());
        self::assertFalse($this->pdo->inTransaction());

        self::assertTrue($this->pdo->beginTransaction());
        self::assertTrue($this->pdo->rollBack());
        self::assertFalse($this->pdo->inTransaction());
    }

    public function testDriverAttributeAndQuote(): void
    {
        self::assertSame('sqlite', $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        self::assertSame("'safe_string'", $this->pdo->quote('safe_string'));
    }
}
