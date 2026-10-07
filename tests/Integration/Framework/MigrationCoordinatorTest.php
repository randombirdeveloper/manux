<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use Framework\Adapter\Database\MigrationCoordinator;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrationCoordinatorTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function testEnsureTableExistsCreatesMigrationTable(): void
    {
        $coordinator = new MigrationCoordinator();
        $coordinator->ensureTableExists($this->pdo);

        $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='extension_migrations'");
        self::assertSame('extension_migrations', $stmt->fetchColumn());
    }

    public function testMigrateRunsPendingMigrationsAndIsIdempotent(): void
    {
        $coordinator = new MigrationCoordinator();

        $dummyMigrationClass = new class () {
            public static int $runCount = 0;
            public function up(PDO $pdo): void
            {
                self::$runCount++;
                $pdo->exec('CREATE TABLE dummy_test (id INT PRIMARY KEY)');
            }
        };

        $className = get_class($dummyMigrationClass);

        $applied = $coordinator->migrate($this->pdo, [
            'dummy_ext' => [$className],
        ]);

        self::assertSame([$className], $applied);
        self::assertSame(1, $dummyMigrationClass::$runCount);

        $appliedSecond = $coordinator->migrate($this->pdo, [
            'dummy_ext' => [$className],
        ]);

        self::assertSame([], $appliedSecond);
        self::assertSame(1, $dummyMigrationClass::$runCount);

        $executed = $coordinator->getExecutedMigrations($this->pdo);
        self::assertContains($className, $executed);
    }
}
