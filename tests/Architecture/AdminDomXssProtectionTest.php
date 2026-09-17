<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class AdminDomXssProtectionTest extends TestCase
{
    public function testJavaScriptFilesContainNoEvalOrDocumentWrite(): void
    {
        $violations = [];
        $jsFiles = $this->getJsFiles();

        foreach ($jsFiles as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/\b(?:eval|document\.write|document\.writeln)\s*\(/i', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations, 'JavaScript files must not use eval() or document.write()');
    }

    public function testJavaScriptCategoryPreviewDoesNotAssignUnsanitizedInnerHtml(): void
    {
        $file = dirname(__DIR__, 2) . '/resources/assets/js/admin-categories.js';
        self::assertFileExists($file);
        $contents = (string)file_get_contents($file);

        self::assertDoesNotMatchRegularExpression('/\.innerHTML\s*=/', $contents);
    }

    public function testBadgeDesignerSanitizesCustomMarkupBeforeRendering(): void
    {
        $file = dirname(__DIR__, 2) . '/resources/assets/js/badge-designer.js';
        self::assertFileExists($file);
        $contents = (string)file_get_contents($file);

        self::assertStringContainsString('renderSanitizedBadgeMarkup', $contents);
        self::assertStringContainsString("new DOMParser().parseFromString", $contents);
        self::assertDoesNotMatchRegularExpression('/\.innerHTML\s*=|insertAdjacentHTML\s*\(/', $contents);
    }

    public function testAdminRuntimeStylesAvoidInlineDomStyleAssignments(): void
    {
        $root = dirname(__DIR__, 2) . '/resources/assets/js/';
        foreach (['admin.js', 'badge-designer.js'] as $filename) {
            $contents = (string)file_get_contents($root . $filename);
            self::assertDoesNotMatchRegularExpression('/\.style\.|\.style\s*\.cssText/', $contents, $filename);
        }

        $registry = (string)file_get_contents($root . 'csp-style-registry.js');
        self::assertStringContainsString('insertRule', $registry);
        self::assertStringNotContainsString('createElement(\'style\')', $registry);
    }

    public function testAdminSearchRendersApiDataWithoutHtmlInjectionSinks(): void
    {
        $file = dirname(__DIR__, 2) . '/resources/assets/js/admin-search.js';
        self::assertFileExists($file);
        $contents = (string)file_get_contents($file);

        self::assertStringContainsString('safeInternalUrl', $contents);
        self::assertDoesNotMatchRegularExpression('/\.innerHTML\s*=|insertAdjacentHTML\s*\(/', $contents);
    }

    public function testCustomSelectsUseSafeIconMetadataAndDomNodes(): void
    {
        $jsFile = dirname(__DIR__, 2) . '/resources/assets/js/admin.js';
        $formBuilderFile = dirname(__DIR__, 2) . '/app/Form/FormBuilder.php';
        $formRendererFile = dirname(__DIR__, 2) . '/app/Form/FormFieldRenderer.php';
        $jsContents = (string)file_get_contents($jsFile);
        $formBuilderContents = (string)file_get_contents($formBuilderFile) . (file_exists($formRendererFile) ? (string)file_get_contents($formRendererFile) : '');

        self::assertStringContainsString('createCustomSelectOptionContent', $jsContents);
        self::assertStringNotContainsString('optionIconHtml', $jsContents);
        self::assertStringNotContainsString('data-option-icon-html', $jsContents);
        self::assertDoesNotMatchRegularExpression('/\.innerHTML\s*=|insertAdjacentHTML\s*\(/', $jsContents);
        self::assertStringContainsString('data-option-icon', $formBuilderContents);
        self::assertStringNotContainsString("['icon_html']", $formBuilderContents);
        self::assertStringNotContainsString("['svg']", $formBuilderContents);
    }

    public function testTopicEditorsSanitizeRichContentBeforePreviewingIt(): void
    {
        $root = dirname(__DIR__, 2) . '/resources/assets/js/';
        foreach (['admin-topics.js', 'threads-form.js'] as $filename) {
            $contents = (string)file_get_contents($root . $filename);
            self::assertStringContainsString('sanitizeEditorMarkup', $contents, $filename);
            self::assertStringContainsString('new DOMParser().parseFromString', $contents, $filename);
            self::assertDoesNotMatchRegularExpression('/\.innerHTML\s*=|insertAdjacentHTML\s*\(/', $contents, $filename);
        }
    }

    public function testFirstPartySourceScriptsAvoidMarkupAndInlineStyleSinks(): void
    {
        $violations = [];
        foreach ($this->getJsFiles() as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/\.innerHTML\s*=|insertAdjacentHTML\s*\(|\.style\.|\.style\s*\.cssText/', $contents) === 1) {
                $violations[] = basename($file);
            }
        }

        self::assertSame([], $violations);
    }

    private function getJsFiles(): array
    {
        $files = [];
        $root = dirname(__DIR__, 2) . '/resources/assets/js';
        if (!is_dir($root)) {
            return $files;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'js') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
