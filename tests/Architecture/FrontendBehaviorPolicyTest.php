<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class FrontendBehaviorPolicyTest extends TestCase
{
    public function testTemplatesAndAdminRenderersContainNoInlineStylesOrEventHandlers(): void
    {
        $violations = [];
        foreach ($this->files(['themes', 'app/Form', 'app/Table', 'app/Http/Controllers/Admin', 'app/Plugins/ThreadSeoPlugin/Services'], ['php', 'html']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/<style\b|\sstyle\s*=|\son(?:click|change|submit|input|load|error)\s*=/i', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testJavaScriptContainsNoNativeDialogs(): void
    {
        $violations = [];
        foreach ($this->files(['public', 'themes', 'resources/assets'], ['js']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/\b(?:alert|confirm|prompt)\s*\(/', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testAdminTemplatesContainNoHtmlComments(): void
    {
        $violations = [];
        foreach ($this->files(['themes', 'app', 'plugins'], ['php', 'html']) as $file) {
            if (str_contains((string)file_get_contents($file), '<!--')) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testAdminMutationFormsContainCsrfFields(): void
    {
        $violations = [];
        foreach ($this->files(['themes/default/admin'], ['php']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/<form\b[^>]*method=["\'](?:POST|PUT|PATCH|DELETE)["\']/i', $contents) !== 1) {
                continue;
            }

            if (preg_match('/csrf_field\s*\(|CsrfMiddleware::getField\s*\(|name=["\']_token["\']/', $contents) !== 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testCategoryPreviewDoesNotBuildMarkupWithInnerHtml(): void
    {
        $contents = (string)file_get_contents(dirname(__DIR__, 2) . '/resources/assets/js/admin-categories.js');

        self::assertDoesNotMatchRegularExpression('/\.innerHTML\s*=/', $contents);
    }

    public function testExecutableTemplateScriptsUseExternalSources(): void
    {
        $violations = [];
        foreach ($this->files(['themes'], ['php', 'html']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/<script(?![^>]*\bsrc=)(?![^>]*type=["\']application\/ld\+json["\'])[^>]*>/i', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testThemeAccentUsesCspCompatibleClassesInsteadOfInlineVariables(): void
    {
        $root = dirname(__DIR__, 2) . '/resources/assets/js/';
        $bootstrap = (string)file_get_contents($root . 'admin-theme-bootstrap.js');
        $admin = (string)file_get_contents($root . 'admin.js');

        self::assertStringContainsString('accent-${safeAccent}', $bootstrap);
        self::assertStringNotContainsString('root.style.setProperty', $bootstrap);
        self::assertStringContainsString('accent-${safeAccent}', $admin);
        self::assertStringNotContainsString('root.style.setProperty', $admin);
    }

    public function testSimpleAdminVisibilityBehaviorsDoNotUseInlineStyles(): void
    {
        $root = dirname(__DIR__, 2) . '/resources/assets/js/';
        foreach (['admin-roles.js', 'table-bulk.js'] as $filename) {
            $contents = (string)file_get_contents($root . $filename);
            self::assertDoesNotMatchRegularExpression('/\.style\./', $contents, $filename);
        }
    }

    public function testPublicForumTemplatesDoNotReferenceTailwind(): void
    {
        $violations = [];
        $publicForumRoots = [
            'themes/default/auth',
            'themes/default/categories',
            'themes/default/errors',
            'themes/default/gamification',
            'themes/default/layouts',
            'themes/default/notifications',
            'themes/default/partials',
            'themes/default/threads',
            'themes/default/user',
        ];

        foreach ($this->files($publicForumRoots, ['php']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/tailwind(?:\.min)?\.css|cdn\.tailwindcss\.com/i', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testStyleLoaderForumScopeDoesNotRenderTailwind(): void
    {
        $loader = \App\View\Theme\StyleLoader::getInstance();
        $loader->clear();
        $loader->loadDefaults('forum');

        $styles = $loader->renderStyles();
        $scripts = $loader->renderScripts(false);

        self::assertStringNotContainsString('admin_tailwind', $styles);
        self::assertStringNotContainsString('tailwind_cdn', $scripts);
        self::assertStringNotContainsString('tailwind', strtolower($styles));
        self::assertStringNotContainsString('tailwindcss', strtolower($scripts));

        $loader->clear();
    }

    private function files(array $roots, array $extensions): array
    {
        $files = [];
        foreach ($roots as $root) {
            $dir = dirname(__DIR__, 2) . '/' . $root;
            if (!is_dir($dir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if ($file->isFile() && in_array(strtolower($file->getExtension()), $extensions, true)) {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }
}
