<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ValueObjects\RoleBadgeDesign;
use PHPUnit\Framework\TestCase;

final class RoleBadgeDesignGradientTest extends TestCase
{
    public function testLinearGradientStyleGeneration(): void
    {
        $design = new RoleBadgeDesign(
            text: 'MODERATOR',
            bgMode: 'linear',
            bgColorStart: '#059669',
            bgColorEnd: '#10b981',
            gradientAngle: 90,
            textColor: '#ffffff',
            borderColor: '#34d399',
            borderWidth: 2,
            borderStyle: 'dashed'
        );

        $style = $design->toCssInlineStyle();
        $this->assertStringContainsString('linear-gradient(90deg, #059669 0%, #10b981 100%)', $style);
        $this->assertStringContainsString('border: 2px dashed #34d399', $style);
    }

    public function testRadialGradientStyleGeneration(): void
    {
        $design = new RoleBadgeDesign(
            text: 'VIP',
            bgMode: 'radial',
            bgColorStart: '#c026d3',
            bgColorEnd: '#7c3aed',
            textColor: '#ffffff'
        );

        $style = $design->toCssInlineStyle();
        $this->assertStringContainsString('radial-gradient(circle at center, #c026d3 0%, #7c3aed 100%)', $style);
    }

    public function testSerializationPreservesGradientAndBorder(): void
    {
        $design = new RoleBadgeDesign(
            text: 'GOLD',
            bgMode: 'linear',
            bgColorStart: '#b45309',
            bgColorEnd: '#f59e0b',
            gradientAngle: 45,
            borderStyle: 'double'
        );

        $json = $design->toJson();
        $restored = RoleBadgeDesign::fromJson($json);

        $this->assertSame('linear', $restored->bgMode);
        $this->assertSame('#b45309', $restored->bgColorStart);
        $this->assertSame('#f59e0b', $restored->bgColorEnd);
        $this->assertSame(45, $restored->gradientAngle);
        $this->assertSame('double', $restored->borderStyle);
    }
}
