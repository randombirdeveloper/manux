<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\MigrationRunner;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrationIdempotencyTest extends TestCase
{
    public function testMigrationsFullLifecycleUpRollbackReUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);

        $upBatch1 = $runner->runUp();
        self::assertNotEmpty($upBatch1);

        $tablesAfterUp = $this->getTableNames($connection->getPdo());
        self::assertContains('threads', $tablesAfterUp);
        self::assertContains('posts', $tablesAfterUp);
        self::assertContains('users', $tablesAfterUp);

        $rolledBack = $runner->rollback();
        self::assertCount(count($upBatch1), $rolledBack);

        $tablesAfterRollback = $this->getTableNames($connection->getPdo());
        self::assertNotContains('threads', $tablesAfterRollback);

        $upBatch2 = $runner->runUp();
        self::assertSame($upBatch1, $upBatch2);

        $tablesAfterReUp = $this->getTableNames($connection->getPdo());
        self::assertSame($tablesAfterUp, $tablesAfterReUp);
    }

    private function getTableNames(PDO $pdo): array
    {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        sort($tables);
        return $tables;
    }
}
