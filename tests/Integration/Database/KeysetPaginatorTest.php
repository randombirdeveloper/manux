<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Pagination\KeysetPaginator;
use PHPUnit\Framework\TestCase;

final class KeysetPaginatorTest extends TestCase
{
    private KeysetPaginator $paginator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paginator = new KeysetPaginator();
    }

    public function testCursorEncodingAndDecodingRoundtrip(): void
    {
        $createdAt = '2026-10-04 12:00:00';
        $id = 42;

        $cursor = $this->paginator->encodeCursor($createdAt, $id);
        self::assertNotEmpty($cursor);

        $decoded = $this->paginator->decodeCursor($cursor);
        self::assertNotNull($decoded);
        self::assertSame($createdAt, $decoded['created_at']);
        self::assertSame($id, $decoded['id']);
    }

    public function testDecodeInvalidCursorReturnsNull(): void
    {
        self::assertNull($this->paginator->decodeCursor(null));
        self::assertNull($this->paginator->decodeCursor(''));
        self::assertNull($this->paginator->decodeCursor('invalid-base64-content!'));
    }

    public function testBuildWhereClauseDescending(): void
    {
        $cursor = $this->paginator->encodeCursor('2026-10-04 12:00:00', 10);
        $clause = $this->paginator->buildWhereClause('p.created_at', 'p.id', 'DESC', $cursor);

        self::assertStringContainsString('p.created_at < :cursor_created_at', $clause['sql']);
        self::assertStringContainsString('p.id < :cursor_id', $clause['sql']);
        self::assertSame('2026-10-04 12:00:00', $clause['params']['cursor_created_at']);
        self::assertSame(10, $clause['params']['cursor_id']);
    }

    public function testBuildWhereClauseAscending(): void
    {
        $cursor = $this->paginator->encodeCursor('2026-10-04 12:00:00', 10);
        $clause = $this->paginator->buildWhereClause('p.created_at', 'p.id', 'ASC', $cursor);

        self::assertStringContainsString('p.created_at > :cursor_created_at', $clause['sql']);
        self::assertStringContainsString('p.id > :cursor_id', $clause['sql']);
    }

    public function testPaginateItemsProducesCursorWhenMoreItemsAvailable(): void
    {
        $items = [
            ['id' => 3, 'created_at' => '2026-10-04 12:02:00', 'title' => 'C'],
            ['id' => 2, 'created_at' => '2026-10-04 12:01:00', 'title' => 'B'],
            ['id' => 1, 'created_at' => '2026-10-04 12:00:00', 'title' => 'A'],
        ];

        $result = $this->paginator->paginate($items, 2);

        self::assertTrue($result['has_more']);
        self::assertCount(2, $result['items']);
        self::assertNotNull($result['next_cursor']);

        $decoded = $this->paginator->decodeCursor($result['next_cursor']);
        self::assertSame(2, $decoded['id']);
        self::assertSame('2026-10-04 12:01:00', $decoded['created_at']);
    }
}
