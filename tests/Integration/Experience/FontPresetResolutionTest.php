<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Services\ThemeResolutionService;
use App\View\ViewModels\HeadViewModel;
use PHPUnit\Framework\TestCase;

final class FontPresetResolutionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_COOKIE = [];
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_COOKIE = [];
        $_SESSION = [];
        parent::tearDown();
    }

    public function testResolveFontPresetDefaultsToModern(): void
    {
        $service = new ThemeResolutionService();
        $this->assertSame('modern', $service->resolveFontPreset());
    }

    public function testResolveFontPresetWithJakartaCookie(): void
    {
        $_COOKIE['theme_font_preset'] = 'jakarta';
        $service = new ThemeResolutionService();
        $this->assertSame('jakarta', $service->resolveFontPreset());
    }

    public function testResolveFontPresetWithEditorialCookie(): void
    {
        $_COOKIE['theme_font_preset'] = 'editorial';
        $service = new ThemeResolutionService();
        $this->assertSame('editorial', $service->resolveFontPreset());
    }

    public function testResolveFontPresetWithInvalidCookieFallsBackToModern(): void
    {
        $_COOKIE['theme_font_preset'] = 'comic-sans-invalid';
        $service = new ThemeResolutionService();
        $this->assertSame('modern', $service->resolveFontPreset());
    }

    public function testResolveThemeDefaultsIncludesFontPreset(): void
    {
        $_COOKIE['theme_font_preset'] = 'jakarta';
        $service = new ThemeResolutionService();
        $defaults = $service->resolveThemeDefaults();

        $this->assertArrayHasKey('font_preset', $defaults);
        $this->assertSame('jakarta', $defaults['font_preset']);
    }

    public function testHeadViewModelExposesFontPreset(): void
    {
        $_COOKIE['theme_font_preset'] = 'editorial';
        $viewModel = new HeadViewModel();

        $this->assertSame('editorial', $viewModel->fontPreset);
    }
}
