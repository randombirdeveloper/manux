<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\View\ThemeManager;

class ViteAssetAndThemePreviewTest extends TestCase
{
    public function testThemePreviewMode(): void
    {
        $tm = new ThemeManager('default');
        $this->assertTrue($tm->getActiveTheme() === 'default', 'Active theme should be default');

        $tm->setPreviewTheme('dark_mode');
        $this->assertTrue($tm->getActiveTheme() === 'dark_mode', 'Preview theme should override active theme');

        $tm->setPreviewTheme(null);
        $this->assertTrue($tm->getActiveTheme() === 'default', 'Clearing preview theme reverts back to active theme');
    }

    public function testViteAssetResolution(): void
    {
        $tm = new ThemeManager('default');

        $devAsset = $tm->themeAsset('assets/js/main.js', true);
        $this->assertTrue(str_contains($devAsset, 'http://localhost:5173'), 'Dev asset should point to Vite dev server');

        $prodAsset = $tm->themeAsset('assets/js/main.js', false);
        $this->assertTrue(str_contains($prodAsset, '/themes/default/assets/js/main.js'), 'Prod asset without manifest should return asset path');
    }
}
