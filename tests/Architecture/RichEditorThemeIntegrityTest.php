<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class RichEditorThemeIntegrityTest extends TestCase
{
    public function testCssHasZeroHardcodedHexColors(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/resources/assets/css/rich-editor.css';
        $this->assertFileExists($cssPath);

        $css = $this->getCssContent($cssPath);
        $matches = [];
        preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $css, $matches);

        $this->assertEmpty($matches[0], 'rich-editor.css must not contain hardcoded hex colors. Found: ' . implode(', ', $matches[0]));
    }

    public function testCssHasZeroRawBlackWhiteRgba(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/resources/assets/css/rich-editor.css';
        $css = $this->getCssContent($cssPath);

        $this->assertDoesNotMatchString('/rgba\(\s*255\s*,/i', $css, 'rich-editor.css must not contain hardcoded rgba(255, ...). Use color-mix with theme tokens.');
        $this->assertDoesNotMatchString('/rgba\(\s*0\s*,/i', $css, 'rich-editor.css must not contain hardcoded rgba(0, ...). Use color-mix with theme tokens.');
    }

    public function testCssUsesContainerQueries(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/resources/assets/css/rich-editor.css';
        $css = $this->getCssContent($cssPath);

        $this->assertStringContainsString('container-type: inline-size;', $css);
        $this->assertStringContainsString('container-name: rich-editor;', $css);
        $this->assertStringContainsString('@container rich-editor (min-width: 720px)', $css);
        $this->assertStringContainsString('@container rich-editor (max-width: 719px)', $css);
    }

    public function testEditorGeometryStaysInsideItsContainer(): void
    {
        $root = dirname(__DIR__, 2);
        $paths = [
            $root . '/resources/assets/css/rich-editor.css',
            $root . '/app/Plugins/RichEditorPlugin/Resources/assets/css/rich-editor.css',
        ];

        foreach ($paths as $cssPath) {
            $css = $this->getCssContent($cssPath);

            $this->assertStringContainsString('grid-template-columns: minmax(0, 1fr);', $css);
            $this->assertStringContainsString('overscroll-behavior-inline: contain;', $css);
            $this->assertStringContainsString('box-sizing: border-box;', $css);
        }
    }

    public function testCssHasZeroGlobalButtonOrBadgeClasses(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/resources/assets/css/rich-editor.css';
        $css = $this->getCssContent($cssPath);

        $this->assertDoesNotMatchString('/\.btn\b/', $css);
        $this->assertDoesNotMatchString('/\.badge\b/', $css);
    }

    public function testComponentHasZeroTailwindAndGlobalBtnClasses(): void
    {
        $componentPath = dirname(__DIR__, 2) . '/app/View/Components/Forum/RichEditorComponent.php';
        $templatePath = dirname(__DIR__, 2) . '/themes/default/components/blocks/forum/rich_editor.twig';
        $this->assertFileExists($componentPath);
        $this->assertFileExists($templatePath);

        $code = (string)file_get_contents($componentPath) . "\n" . (string)file_get_contents($templatePath);

        $this->assertStringNotContainsString('btn--xs', $code);
        $this->assertStringNotContainsString('btn--ghost', $code);
        $this->assertStringNotContainsString('badge--neutral', $code);
        $this->assertStringNotContainsString('badge--surface', $code);
        $this->assertStringNotContainsString('bg-black', $code);
        $this->assertStringNotContainsString('bg-white', $code);
        $this->assertStringNotContainsString('border-white', $code);
        $this->assertStringNotContainsString('divide-white', $code);
        $this->assertStringNotContainsString('bg-surface/30', $code);
        $this->assertStringNotContainsString('bg-surface/50', $code);
        $this->assertStringNotContainsString('bg-surface/60', $code);
        $this->assertStringNotContainsString('bg-emerald', $code);

        $this->assertStringContainsString('rich-editor-tool-btn', $code);
        $this->assertStringContainsString('rich-editor-chip', $code);
        $this->assertStringContainsString('rich-editor-tabs', $code);
        $this->assertStringContainsString('rich_editor_css', $code);
        $this->assertStringContainsString('rich_editor_js', $code);
    }

    public function testStyleRegistryRegistersHashedAssets(): void
    {
        $registryPath = dirname(__DIR__, 2) . '/app/View/Theme/StyleRegistry.php';
        $code = (string)file_get_contents($registryPath);

        $this->assertTrue(
            str_contains($code, "'rich_editor_css' => ['type' => 'css', 'src' => 'theme_asset:css/rich-editor.css'")
            || str_contains($code, "'rich_editor_css' => ['type' => 'css', 'src' => 'asset:css/rich-editor.css'"),
            'StyleRegistry must register rich_editor_css'
        );
        $this->assertStringContainsString("'rich_editor_js' => ['type' => 'js', 'src' => 'theme_asset:js/rich-editor.js'", $code);
    }

    public function testThemeManifestResolvesCompiledEditorCss(): void
    {
        $root = dirname(__DIR__, 2);
        $manager = new ThemeManager('default', $root . '/themes');
        $url = $manager->themeAsset('assets/css/rich-editor.css');

        $this->assertMatchesRegularExpression('#^/build/assets/rich_editor-css-rich-editor-[A-Za-z0-9_-]+\.css$#', $url);
        $this->assertFileExists($root . '/public' . $url);
    }

    public function testThreadsFormHasNoEditorVisualReference(): void
    {
        $jsPath = dirname(__DIR__, 2) . '/resources/assets/js/threads-form.js';
        $js = (string)file_get_contents($jsPath);

        $this->assertStringNotContainsString('editorVisual', $js);
        $this->assertStringContainsString('rich-editor:change', $js);
        $this->assertStringContainsString('rich-editor:ready', $js);
    }

    public function testCssHasZeroInvalidMutedOrForegroundTokens(): void
    {
        $cssPath = dirname(__DIR__, 2) . '/resources/assets/css/rich-editor.css';
        $css = $this->getCssContent($cssPath);

        $this->assertStringNotContainsString('--color-foreground', $css);
        $this->assertStringNotContainsString('--color-muted', $css);
    }

    private function getCssContent(string $cssPath): string
    {
        $css = (string)file_get_contents($cssPath);
        $matches = [];
        if (preg_match_all('/@import\s+[\'"]([^\'"]+)[\'"];/', $css, $matches)) {
            $dir = dirname($cssPath);
            foreach ($matches[1] as $index => $importFile) {
                $importedPath = realpath($dir . '/' . $importFile) ?: $dir . '/' . $importFile;
                if (is_file($importedPath)) {
                    $css = str_replace($matches[0][$index], (string)file_get_contents($importedPath), $css);
                }
            }
        }
        return $css;
    }

    private function assertDoesNotMatchString(string $pattern, string $string, string $message = ''): void
    {
        $this->assertSame(0, preg_match($pattern, $string), $message);
    }
}
