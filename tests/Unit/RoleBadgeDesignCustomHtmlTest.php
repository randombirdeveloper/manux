<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ValueObjects\RoleBadgeDesign;
use PHPUnit\Framework\TestCase;

final class RoleBadgeDesignCustomHtmlTest extends TestCase
{
    public function testCustomHtmlModeDetectionAndRendering(): void
    {
        $design = new RoleBadgeDesign(
            mode: 'html',
            rawHtml: '<span class="custom-badge font-bold">{role_name}</span>'
        );

        $this->assertTrue($design->isCustomHtmlMode());
        $this->assertSame(
            '<span class="custom-badge font-bold">SUPER ADMIN</span>',
            $design->getRenderedHtml('SUPER ADMIN')
        );
    }

    public function testCustomHtmlSerializationRoundtrip(): void
    {
        $original = new RoleBadgeDesign(
            mode: 'html',
            rawHtml: '<div class="vip"><i class="fa-solid fa-crown"></i> {role_name}</div>'
        );

        $json = $original->toJson();
        $restored = RoleBadgeDesign::fromJson($json);

        $this->assertSame('html', $restored->mode);
        $this->assertSame('<div class="vip"><i class="fa-solid fa-crown"></i> {role_name}</div>', $restored->rawHtml);
        $this->assertTrue($restored->isCustomHtmlMode());
        $this->assertSame(
            '<div class="vip"><i class="fa-solid fa-crown"></i> MODERATÖR</div>',
            $restored->getRenderedHtml('MODERATÖR')
        );
    }
}
