<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use PDO;
use PHPUnit\Framework\TestCase;

final class EntityManagerTableInspectionTest extends TestCase
{
    public function testSqliteHasTableReturnsTrueForEmptyAndPopulatedTables(): void
    {
        $sqlitePdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $sqlitePdo->exec('CREATE TABLE empty_sample (id INTEGER PRIMARY KEY, name TEXT)');
        $sqlitePdo->exec('CREATE TABLE populated_sample (id INTEGER PRIMARY KEY, name TEXT)');
        $sqlitePdo->exec("INSERT INTO populated_sample (name) VALUES ('active_row')");

        $connection = new Connection($sqlitePdo);
        $em = new EntityManager($connection);

        self::assertTrue($em->hasTable('empty_sample'), 'Empty table must return true');
        self::assertTrue($em->hasTable('populated_sample'), 'Populated table must return true');
        self::assertTrue($em->hasTable('`empty_sample`'), 'Table with backticks must return true');
        self::assertTrue($em->hasTable('[empty_sample]'), 'Table with brackets must return true');
        self::assertFalse($em->hasTable('non_existent_table'), 'Missing table must return false');
    }

    public function testMemoryPdoHasTableReturnsTrueForEmptyTables(): void
    {
        $memoryPdo = new MemoryPdo(':memory:');
        $memoryPdo->exec('CREATE TABLE IF NOT EXISTS empty_memory_table (id INT)');

        $connection = new Connection($memoryPdo);
        $em = new EntityManager($connection);

        self::assertTrue($em->hasTable('empty_memory_table'), 'MemoryPdo empty table must return true');
        self::assertFalse($em->hasTable('non_existent_memory_table'), 'MemoryPdo missing table must return false');
    }

    public function testMariadbInformationSchemaQueryExecution(): void
    {
        $mockPdo = $this->createMock(PDO::class);
        $mockStmt = $this->createMock(\PDOStatement::class);

        $mockPdo->method('getAttribute')
            ->with(PDO::ATTR_DRIVER_NAME)
            ->willReturn('mysql');

        $expectedSql = 'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table LIMIT 1';

        $mockPdo->expects(self::once())
            ->method('prepare')
            ->with($expectedSql)
            ->willReturn($mockStmt);

        $mockStmt->expects(self::once())
            ->method('execute')
            ->with(['table' => 'threads'])
            ->willReturn(true);

        $mockStmt->expects(self::once())
            ->method('fetchColumn')
            ->willReturn('threads');

        $connection = new Connection($mockPdo);
        $em = new EntityManager($connection);

        self::assertTrue($em->hasTable('`threads`'));
    }
}
