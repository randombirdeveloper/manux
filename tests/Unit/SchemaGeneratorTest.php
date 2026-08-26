<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\SchemaGenerator;
use App\Domain\Entities\User;

class SchemaGeneratorTest extends TestCase
{
    public function testGenerateSqlFromUserEntity(): void
    {
        $sqlSqlite = SchemaGenerator::generateSql(User::class, 'sqlite');
        if (!str_contains($sqlSqlite, 'CREATE TABLE IF NOT EXISTS users')) {
            throw new \Exception('SchemaGenerator failed to generate CREATE TABLE users statement');
        }

        if (!str_contains($sqlSqlite, 'id INTEGER PRIMARY KEY AUTOINCREMENT')) {
            throw new \Exception('SchemaGenerator failed to generate SQLite primary key for User');
        }

        if (!str_contains($sqlSqlite, 'role_id INT DEFAULT 0 NOT NULL')) {
            throw new \Exception('SchemaGenerator failed to generate role_id column for User');
        }

        $sqlMysql = SchemaGenerator::generateSql(User::class, 'mysql');
        if (!str_contains($sqlMysql, 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;')) {
            throw new \Exception('SchemaGenerator failed to generate MySQL engine clause');
        }
    }

    public function testSyncAllEntitiesToDatabase(): void
    {
        $connection = new Connection(['driver' => 'memory']);
        $synced = SchemaGenerator::syncAll($connection, __DIR__ . '/../../app/Domain/Entities');

        if (count($synced) < 6) {
            throw new \Exception('SchemaGenerator syncAll failed to compile all entities. Count: ' . count($synced));
        }
    }
}
