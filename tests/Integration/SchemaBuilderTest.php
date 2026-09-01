<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Schema\Blueprint;
use App\Database\Schema\Grammar;
use PHPUnit\Framework\TestCase;

final class SchemaBuilderTest extends TestCase
{
    private Grammar $grammar;

    protected function setUp(): void
    {
        $this->grammar = new Grammar();
    }

    public function testSqliteCreateTableCompilation(): void
    {
        $blueprint = new Blueprint('users');
        $blueprint->id();
        $blueprint->string('username', 100)->unique();
        $blueprint->string('email', 255)->unique();
        $blueprint->string('password_hash', 255);
        $blueprint->integer('role_id')->default(2);
        $blueprint->boolean('is_active')->default(true);
        $blueprint->timestamps();

        $sql = $this->grammar->compileCreateTable($blueprint, 'sqlite');

        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS `users`', $sql);
        self::assertStringContainsString('`id` INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        self::assertStringContainsString('`username` VARCHAR(100) UNIQUE NOT NULL', $sql);
        self::assertStringContainsString('`is_active` INTEGER NOT NULL DEFAULT 1', $sql);
        self::assertStringContainsString('`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', $sql);
    }

    public function testMariadbCreateTableCompilation(): void
    {
        $blueprint = new Blueprint('users');
        $blueprint->id();
        $blueprint->string('username', 100)->unique();
        $blueprint->string('email', 255)->unique();
        $blueprint->string('password_hash', 255);
        $blueprint->integer('role_id')->default(2);
        $blueprint->boolean('is_active')->default(true);
        $blueprint->timestamps();

        $sql = $this->grammar->compileCreateTable($blueprint, 'mariadb');

        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS `users`', $sql);
        self::assertStringContainsString('`id` INT AUTO_INCREMENT', $sql);
        self::assertStringContainsString('`username` VARCHAR(100) UNIQUE NOT NULL', $sql);
        self::assertStringContainsString('`is_active` TINYINT(1) NOT NULL DEFAULT 1', $sql);
        self::assertStringContainsString('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', $sql);
    }

    public function testPostgresqlCreateTableCompilation(): void
    {
        $blueprint = new Blueprint('users');
        $blueprint->id();
        $blueprint->string('username', 100)->unique();
        $blueprint->string('email', 255)->unique();
        $blueprint->string('password_hash', 255);
        $blueprint->integer('role_id')->default(2);
        $blueprint->boolean('is_active')->default(true);
        $blueprint->timestamps();

        $sql = $this->grammar->compileCreateTable($blueprint, 'pgsql');

        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS "users"', $sql);
        self::assertStringContainsString('"id" SERIAL', $sql);
        self::assertStringContainsString('"username" VARCHAR(100) UNIQUE NOT NULL', $sql);
        self::assertStringContainsString('"is_active" BOOLEAN NOT NULL DEFAULT 1', $sql);
        self::assertStringContainsString('"created_at" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP', $sql);
    }

    public function testArrayDefinitionImport(): void
    {
        $blueprint = new Blueprint('categories');
        $blueprint->addColumns([
            'id' => ['type' => 'integer', 'primary' => true, 'autoincrement' => true],
            'name' => ['type' => 'string', 'length' => 100],
            'slug' => ['type' => 'string', 'length' => 120, 'unique' => true],
            'is_active' => ['type' => 'boolean', 'default' => true],
        ]);

        $sqlSqlite = $this->grammar->compileCreateTable($blueprint, 'sqlite');
        $sqlMariadb = $this->grammar->compileCreateTable($blueprint, 'mariadb');

        self::assertStringContainsString('`id` INTEGER PRIMARY KEY AUTOINCREMENT', $sqlSqlite);
        self::assertStringContainsString('`id` INT AUTO_INCREMENT', $sqlMariadb);
        self::assertStringContainsString('`slug` VARCHAR(120) UNIQUE NOT NULL', $sqlMariadb);
    }

    public function testForeignKeysCompilation(): void
    {
        $blueprint = new Blueprint('user_two_factor_auth');
        $blueprint->bigId();
        $blueprint->integer('user_id')->unique();
        $blueprint->string('secret', 255);
        $blueprint->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

        $sqlMariadb = $this->grammar->compileCreateTable($blueprint, 'mariadb');
        $sqlSqlite = $this->grammar->compileCreateTable($blueprint, 'sqlite');

        self::assertStringContainsString('CONSTRAINT `fk_user_two_factor_auth_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE', $sqlMariadb);
        self::assertStringContainsString('FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE', $sqlSqlite);
    }
}
