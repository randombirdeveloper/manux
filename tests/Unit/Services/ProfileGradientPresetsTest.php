<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ProfileGradientPresets;
use PHPUnit\Framework\TestCase;

final class ProfileGradientPresetsTest extends TestCase
{
    public function testPresetsCountAndStructure(): void
    {
        $presets = ProfileGradientPresets::all();
        self::assertCount(18, $presets);
        self::assertArrayHasKey('sunset_blaze', $presets);
        self::assertArrayHasKey('ocean_depths', $presets);
        self::assertArrayHasKey('aurora_borealis', $presets);
        self::assertArrayHasKey('midnight_purple', $presets);
        self::assertArrayHasKey('cyber_neon', $presets);
        self::assertArrayHasKey('dark_minimal', $presets);
    }

    public function testHasAndDefaultKey(): void
    {
        self::assertTrue(ProfileGradientPresets::has('sunset_blaze'));
        self::assertTrue(ProfileGradientPresets::has('blood_moon'));
        self::assertFalse(ProfileGradientPresets::has('non_existent'));
        self::assertSame('sunset_blaze', ProfileGradientPresets::defaultKey());
    }

    public function testGetCss(): void
    {
        $css = ProfileGradientPresets::getCss('sunset_blaze');
        self::assertStringStartsWith('linear-gradient', $css);

        $fallbackCss = ProfileGradientPresets::getCss('unknown_key');
        self::assertSame(ProfileGradientPresets::getCss('sunset_blaze'), $fallbackCss);
    }
}
