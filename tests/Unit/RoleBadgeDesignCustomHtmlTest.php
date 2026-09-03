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
            rawHtml: '<span class="vip"><i class="fa-solid fa-crown"></i> {role_name}</span>'
        );

        $json = $original->toJson();
        $restored = RoleBadgeDesign::fromJson($json);

        $this->assertSame('html', $restored->mode);
        $this->assertSame('<span class="vip"><i class="fa-solid fa-crown"></i> {role_name}</span>', $restored->rawHtml);
        $this->assertTrue($restored->isCustomHtmlMode());
        $this->assertSame(
            '<span class="vip"><i class="fa-solid fa-crown"></i> MODERATÖR</span>',
            $restored->getRenderedHtml('MODERATÖR')
        );
    }

    public function testCustomHtmlRemovesExecutableAndNonAllowlistedMarkup(): void
    {
        $design = new RoleBadgeDesign(
            mode: 'html',
            rawHtml: '<span class="safe" onclick="alert(1)"><script>alert(1)</script><img src=x onerror=alert(1)><i class="fa-solid fa-crown bad&lt;token"></i>{role_name}</span>'
        );

        $this->assertSame(
            '<span class="safe">alert(1)<i class="fa-solid fa-crown"></i>{role_name}</span>',
            $design->rawHtml
        );
        $this->assertSame(
            '<span class="safe">alert(1)<i class="fa-solid fa-crown"></i>ADMIN</span>',
            $design->getRenderedHtml('ADMIN')
        );
    }
}
