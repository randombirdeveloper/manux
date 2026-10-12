<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\View\Icons\SvgSpriteRegistry;
use PHPUnit\Framework\TestCase;

final class SvgSpriteRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SvgSpriteRegistry::reset();
    }

    public function testDefaultIconsAreLoaded(): void
    {
        $registry = SvgSpriteRegistry::getInstance();
        $this->assertTrue($registry->has('search'));
        $this->assertTrue($registry->has('reply'));
        $this->assertTrue($registry->has('check'));
        $this->assertTrue($registry->has('lock'));
        $this->assertTrue($registry->has('user'));
        $this->assertTrue($registry->has('heart'));
    }

    public function testNormalizeNameHandlesFontAwesomePrefixes(): void
    {
        $registry = SvgSpriteRegistry::getInstance();
        $this->assertTrue($registry->has('fa-search'));
        $this->assertTrue($registry->has('fa-solid fa-search'));
        $this->assertTrue($registry->has('fa-regular fa-heart'));
        $this->assertSame('reply', $registry->normalizeName('fa-solid fa-reply'));
        $this->assertSame('lock', $registry->normalizeName('fa-lock'));
    }

    public function testRenderOutputsSvgMarkupForRegisteredIcon(): void
    {
        $registry = SvgSpriteRegistry::getInstance();
        $html = $registry->render('search', 'w-5 h-5 text-primary', ['data-testid' => 'icon-search']);

        $this->assertStringContainsString('<svg class="icon icon-search w-5 h-5 text-primary"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('data-testid="icon-search"', $html);
        $this->assertStringContainsString('<use href="#icon-search"></use>', $html);
    }

    public function testRenderFallsBackToFontAwesomeForUnregisteredIcon(): void
    {
        $registry = SvgSpriteRegistry::getInstance();
        $html = $registry->render('unknown-custom-glyph', 'text-danger');

        $this->assertStringContainsString('<i class="fa-solid fa-unknown-custom-glyph', $html);
        $this->assertStringContainsString('text-danger', $html);
    }

    public function testRegisterAddsNewCustomIcon(): void
    {
        $registry = SvgSpriteRegistry::getInstance();
        $this->assertFalse($registry->has('custom-badge'));

        $registry->register('custom-badge', 'M0 0h24v24H0z');
        $this->assertTrue($registry->has('custom-badge'));

        $html = $registry->render('custom-badge');
        $this->assertStringContainsString('<use href="#icon-custom-badge"></use>', $html);
    }

    public function testRenderSpriteIncludesSymbols(): void
    {
        $registry = SvgSpriteRegistry::getInstance();
        $spriteHtml = $registry->renderSprite();

        $this->assertStringContainsString('<svg xmlns="http://www.w3.org/2000/svg"', $spriteHtml);
        $this->assertStringContainsString('<symbol id="icon-search"', $spriteHtml);
        $this->assertStringContainsString('<symbol id="icon-reply"', $spriteHtml);
    }

    public function testGlobalHelpersWork(): void
    {
        $iconHtml = svg_icon('reply', 'my-reply-class');
        $this->assertStringContainsString('icon-reply', $iconHtml);
        $this->assertStringContainsString('my-reply-class', $iconHtml);

        $sprite = svg_sprite();
        $this->assertStringContainsString('<svg xmlns="http://www.w3.org/2000/svg"', $sprite);
    }
}
