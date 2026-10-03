<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use PHPUnit\Framework\TestCase;

final class QueryBuilderAdvancedCapabilitiesTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $pdo = $this->connection->getPdo();
        $pdo->exec('CREATE TABLE test_items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, category_id INTEGER, score INTEGER)');
        $pdo->exec("INSERT INTO test_items (name, category_id, score) VALUES ('Item A', 1, 10), ('Item B', 1, 20), ('Item C', 2, 30), ('Item D', 2, 40)");

        $pdo->exec('CREATE TABLE test_categories (id INTEGER PRIMARY KEY, title TEXT)');
        $pdo->exec("INSERT INTO test_categories (id, title) VALUES (1, 'Cat 1'), (2, 'Cat 2')");
    }

    public function testWhereInSubqueryWithClosure(): void
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('test_items')
            ->select('name')
            ->whereInSubquery('category_id', function (QueryBuilder $sub) {
                $sub->table('test_categories')->select('id')->where('title', '=', 'Cat 1');
            })
            ->orderBy('id', 'ASC');

        $rows = $qb->get();
        self::assertCount(2, $rows);
        self::assertSame('Item A', $rows[0]['name']);
        self::assertSame('Item B', $rows[1]['name']);
    }

    public function testWhereInWithDirectClosure(): void
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('test_items')
            ->select('name')
            ->whereIn('category_id', function (QueryBuilder $sub) {
                $sub->table('test_categories')->select('id')->where('title', '=', 'Cat 2');
            })
            ->orderBy('id', 'ASC');

        $rows = $qb->get();
        self::assertCount(2, $rows);
        self::assertSame('Item C', $rows[0]['name']);
        self::assertSame('Item D', $rows[1]['name']);
    }

    public function testRawExpressionInSelect(): void
    {
        $expr = QueryBuilder::raw('COUNT(*) as total_count');
        self::assertInstanceOf(Expression::class, $expr);

        $qb = (new QueryBuilder($this->connection))
            ->table('test_items')
            ->select($expr);

        $rows = $qb->get();
        self::assertCount(1, $rows);
        self::assertSame(4, (int)$rows[0]['total_count']);
    }

    public function testLockingClausesIgnoredInSqlite(): void
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('test_items')
            ->select('id')
            ->lockForUpdate();

        self::assertSame('update', $qb->getLock());
        $sql = $qb->toSql();
        self::assertStringNotContainsString('FOR UPDATE', $sql);
    }

    public function testCursorPagination(): void
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('test_items')
            ->select('id', 'name');

        $page1 = $qb->cursorPaginate('id', null, 2, 'asc');
        self::assertTrue($page1['has_more']);
        self::assertCount(2, $page1['items']);
        self::assertSame(2, $page1['next_cursor']);

        $page2 = $qb->cursorPaginate('id', $page1['next_cursor'], 2, 'asc');
        self::assertFalse($page2['has_more']);
        self::assertCount(2, $page2['items']);
        self::assertSame('Item C', $page2['items'][0]['name']);
        self::assertSame('Item D', $page2['items'][1]['name']);
    }
}
