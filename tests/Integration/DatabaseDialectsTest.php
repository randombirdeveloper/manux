<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Dialects\DialectFactory;
use App\Database\Dialects\MariaDbDialect;
use App\Database\Dialects\SqliteDialect;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DatabaseDialectsTest extends TestCase
{
    public function testDialectFactoryCreatesCorrectDialects(): void
    {
        $sqlite = DialectFactory::create('sqlite');
        self::assertInstanceOf(SqliteDialect::class, $sqlite);

        $memory = DialectFactory::create('memory');
        self::assertInstanceOf(SqliteDialect::class, $memory);

        $maria = DialectFactory::create('mariadb');
        self::assertInstanceOf(MariaDbDialect::class, $maria);

        $mysql = DialectFactory::create('mysql');
        self::assertInstanceOf(MariaDbDialect::class, $mysql);
    }

    public function testDialectFactoryThrowsOnUnsupported(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DialectFactory::create('oracle_unknown');
    }

    public function testSqliteDialectMethods(): void
    {
        $dialect = new SqliteDialect();

        self::assertSame('sqlite', $dialect->getDriverName());
        self::assertSame('"users"', $dialect->escapeIdentifier('users'));
        self::assertSame('"user""name"', $dialect->escapeIdentifier('user"name'));
        self::assertSame('1', $dialect->formatBoolean(true));
        self::assertSame('0', $dialect->formatBoolean(false));

        $dt = new DateTimeImmutable('2026-09-24 15:30:00');
        self::assertSame('2026-09-24 15:30:00', $dialect->formatDateTime($dt));
        self::assertSame('2026-09-24 15:30:00', $dialect->formatDateTime('2026-09-24 15:30:00'));

        $upsert = $dialect->upsertSql('settings', ['key', 'value', 'tenant_id'], ['key', 'tenant_id'], ['value']);
        self::assertSame('INSERT INTO "settings" ("key", "value", "tenant_id") VALUES (:key, :value, :tenant_id) ON CONFLICT ("key", "tenant_id") DO UPDATE SET "value" = EXCLUDED."value"', $upsert);

        $paginated = $dialect->paginationSql('SELECT * FROM threads', 20, 40);
        self::assertSame('SELECT * FROM threads LIMIT 20 OFFSET 40', $paginated);

        self::assertSame('"body" LIKE :search', $dialect->fullTextSearchSql('body', 'search'));
        self::assertSame('RANDOM()', $dialect->randomOrderSql());
        self::assertFalse($dialect->supportsNamedLocks());
        self::assertSame('', $dialect->acquireNamedLockSql('lock', 5));
        self::assertSame('', $dialect->releaseNamedLockSql('lock'));
        self::assertSame('INSERT OR IGNORE INTO "posts" ("id") VALUES (:id)', $dialect->insertIgnoreSql('posts', ['id']));
        self::assertSame('', $dialect->forUpdateSql());
        self::assertFalse($dialect->supportsForUpdate());
        self::assertFalse($dialect->supportsFullText());
        self::assertSame('PRAGMA foreign_keys = ON', $dialect->enableForeignKeysSql());
        self::assertSame('PRAGMA foreign_keys = OFF', $dialect->disableForeignKeysSql());
        self::assertSame('PRAGMA table_info("posts")', $dialect->getTableColumnsSql('posts'));
        self::assertSame('PRAGMA index_list("posts")', $dialect->getIndexesSql('posts'));
        self::assertSame("SELECT 1 FROM sqlite_master WHERE type='table' AND name = :table_name", $dialect->hasTableSql('posts'));
        self::assertSame('INTEGER PRIMARY KEY AUTOINCREMENT', $dialect->autoIncrementTypeSql());
    }

    public function testMariaDbDialectMethods(): void
    {
        $dialect = new MariaDbDialect();

        self::assertSame('mariadb', $dialect->getDriverName());
        self::assertSame('`users`', $dialect->escapeIdentifier('users'));
        self::assertSame('`user``name`', $dialect->escapeIdentifier('user`name'));
        self::assertSame('1', $dialect->formatBoolean(true));
        self::assertSame('0', $dialect->formatBoolean(false));

        $dt = new DateTimeImmutable('2026-09-24 15:30:00');
        self::assertSame('2026-09-24 15:30:00', $dialect->formatDateTime($dt));

        $upsert = $dialect->upsertSql('settings', ['key', 'value'], ['key'], ['value']);
        self::assertSame('INSERT INTO `settings` (`key`, `value`) VALUES (:key, :value) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', $upsert);

        $paginated = $dialect->paginationSql('SELECT * FROM threads', 10, 0);
        self::assertSame('SELECT * FROM threads LIMIT 10 OFFSET 0', $paginated);

        self::assertSame('MATCH(`content`) AGAINST(:term IN BOOLEAN MODE)', $dialect->fullTextSearchSql('content', 'term'));
        self::assertSame('RAND()', $dialect->randomOrderSql());
        self::assertTrue($dialect->supportsNamedLocks());
        self::assertSame('SELECT GET_LOCK(:name, :timeout) AS acquired', $dialect->acquireNamedLockSql('lock', 5));
        self::assertSame('SELECT RELEASE_LOCK(:name) AS released', $dialect->releaseNamedLockSql('lock'));
        self::assertSame('INSERT IGNORE INTO `posts` (`id`) VALUES (:id)', $dialect->insertIgnoreSql('posts', ['id']));
        self::assertSame('FOR UPDATE', $dialect->forUpdateSql());
        self::assertTrue($dialect->supportsForUpdate());
        self::assertTrue($dialect->supportsFullText());
        self::assertSame('SET FOREIGN_KEY_CHECKS = 1', $dialect->enableForeignKeysSql());
        self::assertSame('SET FOREIGN_KEY_CHECKS = 0', $dialect->disableForeignKeysSql());
        self::assertSame("SHOW COLUMNS FROM `posts`", $dialect->getTableColumnsSql('posts'));
        self::assertSame("SHOW INDEX FROM `posts`", $dialect->getIndexesSql('posts'));
        self::assertSame("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table_name", $dialect->hasTableSql('posts'));
        self::assertSame('INT AUTO_INCREMENT', $dialect->autoIncrementTypeSql());
    }
}
