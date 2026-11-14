<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Shared\Application\Pagination\KeysetCursor;
use App\Shared\Application\Pagination\KeysetCursorCodec;
use PHPUnit\Framework\TestCase;

final class KeysetNavigationTest extends TestCase
{
    public function testKeysetCursorRoundtrip(): void
    {
        $cursor = new KeysetCursor('2026-11-01 12:00:00', 42);
        $encoded = $cursor->encode();

        $decoded = KeysetCursor::decode($encoded);
        self::assertNotNull($decoded);
        self::assertSame('2026-11-01 12:00:00', $decoded->createdAt);
        self::assertSame(42, $decoded->id);
    }

    public function testCodecPaginatesAndGeneratesNextCursor(): void
    {
        $codec = new KeysetCursorCodec();
        $items = [
            ['id' => 10, 'created_at' => '2026-11-01 10:00:00'],
            ['id' => 9, 'created_at' => '2026-11-01 09:00:00'],
            ['id' => 8, 'created_at' => '2026-11-01 08:00:00'],
        ];

        $result = $codec->paginate($items, 2);

        self::assertTrue($result['has_more']);
        self::assertCount(2, $result['items']);
        self::assertNotNull($result['next_cursor']);

        $decoded = $codec->decodeCursor($result['next_cursor']);
        self::assertNotNull($decoded);
        self::assertSame(9, $decoded['id']);
        self::assertSame('2026-11-01 09:00:00', $decoded['created_at']);
    }

    public function testCodecTerminalPageHasNoNextCursor(): void
    {
        $codec = new KeysetCursorCodec();
        $items = [
            ['id' => 7, 'created_at' => '2026-11-01 07:00:00'],
        ];

        $result = $codec->paginate($items, 5);

        self::assertFalse($result['has_more']);
        self::assertCount(1, $result['items']);
        self::assertNull($result['next_cursor']);
    }

    public function testAroundPostIdCalculatesExpectedPageNumber(): void
    {
        $perPage = 10;
        $priorPostsCount = 25;
        $calculatedPage = max(1, (int)floor($priorPostsCount / $perPage) + 1);

        self::assertSame(3, $calculatedPage);
    }
}

