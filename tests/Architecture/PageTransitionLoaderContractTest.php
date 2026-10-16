<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class PageTransitionLoaderContractTest extends TestCase
{
    public function testLoaderUsesDedicatedLocalizedStatusText(): void
    {
        $root = dirname(__DIR__, 2);
        $labels = [];

        foreach (['tr', 'en', 'de'] as $locale) {
            $translations = \App\Core\FileLoader::load($root . '/app/Modules/Experience/Resources/lang/' . $locale . '/theme.php');
            $label = $translations['navigation']['loading_page'] ?? '';
            self::assertIsString($label);
            self::assertNotSame('', trim($label));
            $labels[] = $label;
        }

        self::assertCount(3, array_unique($labels));

        $head = (string)file_get_contents($root . '/themes/default/partials/head.twig');
        self::assertStringContainsString("__('theme.navigation.loading_page')", $head);
        self::assertStringContainsString('role="status"', $head);
        self::assertStringContainsString('aria-atomic="true"', $head);
    }

    public function testLoaderBackdropFollowsActiveThemeTokens(): void
    {
        $root = dirname(__DIR__, 2);
        $criticalCss = (string)file_get_contents($root . '/themes/default/assets/css/critical.css');

        foreach (['dark', 'light', 'midnight', 'ocean'] as $theme) {
            self::assertStringContainsString('html.' . $theme, $criticalCss);
        }

        self::assertStringContainsString('var(--color-surface, var(--page-transition-surface))', $criticalCss);
        self::assertStringContainsString('var(--color-bg-overlay, var(--page-transition-backdrop))', $criticalCss);
        self::assertStringContainsString('var(--color-text, var(--page-transition-text))', $criticalCss);
        self::assertStringNotContainsString('background: rgba(15, 23, 42, 0.88)', $criticalCss);
    }

    public function testAutomaticLightModeDoesNotOverrideExplicitDarkThemeVariants(): void
    {
        $root = dirname(__DIR__, 2);
        $themeTokens = (string)file_get_contents($root . '/themes/default/assets/css/tokens/light-and-dark-themes.css');

        self::assertStringContainsString(':not([data-theme="midnight"])', $themeTokens);
        self::assertStringContainsString(':not([data-theme="ocean"])', $themeTokens);
        self::assertStringContainsString(':not(.midnight)', $themeTokens);
        self::assertStringContainsString(':not(.ocean)', $themeTokens);
    }
}
