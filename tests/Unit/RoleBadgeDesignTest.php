<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\RoleBadgePreset;
use App\Domain\ValueObjects\RoleBadgeDesign;
use PHPUnit\Framework\TestCase;

final class RoleBadgeDesignTest extends TestCase
{
    public function testDefaultValuesAndStyleGeneration(): void
    {
        $design = new RoleBadgeDesign(
            text: 'VIP',
            bgColor: '#4f46e5',
            textColor: '#ffffff',
            borderColor: '#818cf8',
            borderWidth: 2,
            borderRadius: 12,
            effect: 'glow'
        );

        $style = $design->toCssInlineStyle();
        $this->assertStringContainsString('background-color: #4f46e5', $style);
        $this->assertStringContainsString('color: #ffffff', $style);
        $this->assertStringContainsString('border: 2px solid #818cf8', $style);
        $this->assertStringContainsString('border-radius: 12px', $style);
        $this->assertStringContainsString('box-shadow: 0 0 12px #818cf8', $style);
    }

    public function testJsonSerializationRoundtrip(): void
    {
        $original = new RoleBadgeDesign(
            text: 'SUPER ADMIN',
            bgColor: 'linear-gradient(135deg, #c026d3 0%, #7c3aed 100%)',
            textColor: '#ffffff',
            watermarkText: 'VERIFIED',
            watermarkOpacity: 0.3,
            effect: 'neon'
        );

        $json = $original->toJson();
        $restored = RoleBadgeDesign::fromJson($json);

        $this->assertSame('SUPER ADMIN', $restored->text);
        $this->assertSame('linear-gradient(135deg, #c026d3 0%, #7c3aed 100%)', $restored->bgColor);
        $this->assertSame('VERIFIED', $restored->watermarkText);
        $this->assertSame(0.3, $restored->watermarkOpacity);
        $this->assertSame('neon', $restored->effect);
    }

    public function testPresetsReturnValidStyles(): void
    {
        $presets = RoleBadgePreset::options();
        $this->assertArrayHasKey('brand_indigo', $presets);
        $this->assertArrayHasKey('emerald_vip', $presets);
        $this->assertSame('linear-gradient(135deg, #059669 0%, #10b981 100%)', $presets['emerald_vip']['styles']['bg_color']);
    }
}
