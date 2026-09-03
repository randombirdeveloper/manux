<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\Application\Pagination\KeysetCursor;
use PHPUnit\Framework\TestCase;

final class KeysetCursorTest extends TestCase
{
    public function testEncodeAndDecodeKeysetCursor(): void
    {
        $cursor = new KeysetCursor('2026-09-03 18:00:00', 42);
        $encoded = $cursor->encode();

        self::assertNotEmpty($encoded);
        self::assertFalse(str_contains($encoded, '+'));
        self::assertFalse(str_contains($encoded, '/'));
        self::assertFalse(str_contains($encoded, '='));

        $decoded = KeysetCursor::decode($encoded);
        self::assertNotNull($decoded);
        self::assertSame('2026-09-03 18:00:00', $decoded->createdAt);
        self::assertSame(42, $decoded->id);
    }

    public function testInvalidCursorReturnsNull(): void
    {
        self::assertNull(KeysetCursor::decode('invalid-cursor-payload'));
        self::assertNull(KeysetCursor::decode(''));
    }
}
