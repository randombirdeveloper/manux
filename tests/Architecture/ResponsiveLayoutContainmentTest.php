<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class ResponsiveLayoutContainmentTest extends TestCase
{
    public function testMobilePaginationContainsWideTouchTargets(): void
    {
        $css = $this->themeCss('components/navigation/dropdowns-and-pagination.css');

        self::assertStringContainsString('overflow-x: auto;', $css);
        self::assertStringContainsString('overscroll-behavior-inline: contain;', $css);
        self::assertStringContainsString('min-width: max-content;', $css);
    }

    public function testThreadComposerAllowsChildrenToShrink(): void
    {
        $layoutCss = $this->themeCss('composer/layout-and-fields.css');
        $optionsCss = $this->themeCss('composer/options-and-toggles.css');

        self::assertStringContainsString('min-width: 0;', $layoutCss);
        self::assertStringContainsString('max-width: 100%;', $layoutCss);
        self::assertStringContainsString('overflow-wrap: anywhere;', $optionsCss);
        self::assertStringContainsString('white-space: normal;', $optionsCss);
    }

    public function testBuilderAndBlogGridsUseShrinkableTracks(): void
    {
        $gridCss = $this->themeCss('layout/grid.css');
        $blogCss = $this->themeCss('blog/editor.css');

        self::assertMatchesRegularExpression('/\.builder-widget-wrapper\s*\{[^}]*min-width:\s*0;/s', $gridCss);
        self::assertStringContainsString('grid-template-columns: minmax(0, 1fr);', $blogCss);
        self::assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $blogCss);
    }

    public function testThemeCustomizerTriggerRemainsVisibleAcrossResponsiveLayouts(): void
    {
        $css = $this->themeCss('components/customizer/theme-panel-and-tabs.css');

        self::assertDoesNotMatchRegularExpression('/body:has\(\.mobile-bottom-bar\)\s+\.theme-customizer-toggle\s*\{[^}]*display:\s*none/s', $css);
        self::assertDoesNotMatchRegularExpression('/@media\s*\(max-width:\s*768px\)[\s\S]*?\.theme-customizer-toggle\s*\{[^}]*display:\s*none/s', $css);
        self::assertStringContainsString('bottom: calc(64px + env(safe-area-inset-bottom, 0px) + 12px);', $css);
        self::assertMatchesRegularExpression('/\.theme-customizer-panel\s*\{[^}]*z-index:\s*calc\(var\(--z-fixed, 10000\) \+ 2\);/s', $css);
        self::assertMatchesRegularExpression('/\.theme-customizer-backdrop\s*\{[^}]*z-index:\s*calc\(var\(--z-fixed, 10000\) \+ 1\);/s', $css);
    }

    private function themeCss(string $path): string
    {
        return (string)file_get_contents(dirname(__DIR__, 2) . '/themes/default/assets/css/' . $path);
    }
}
