<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\TurkishStringNormalizer;
use PHPUnit\Framework\TestCase;

final class TurkishStringNormalizerTest extends TestCase
{
    public function testTurkishLowerAndUpper(): void
    {
        self::assertSame('istanbul', TurkishStringNormalizer::toLower('İSTANBUL'));
        self::assertSame('ışık', TurkishStringNormalizer::toLower('IŞIK'));
        self::assertSame('ağaç', TurkishStringNormalizer::toLower('AĞAÇ'));
        self::assertSame('özgür', TurkishStringNormalizer::toLower('ÖZGÜR'));

        self::assertSame('İSTANBUL', TurkishStringNormalizer::toUpper('istanbul'));
        self::assertSame('IŞIK', TurkishStringNormalizer::toUpper('ışık'));
    }

    public function testNormalizeSearchQuery(): void
    {
        self::assertSame('istanbul forum rehberi', TurkishStringNormalizer::normalize("  İSTANBUL   Forum   Rehberi  "));
        self::assertSame('', TurkishStringNormalizer::normalize('   '));
    }
}
