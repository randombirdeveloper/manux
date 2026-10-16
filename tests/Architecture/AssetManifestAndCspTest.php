<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\View\AssetManifest;
use PHPUnit\Framework\TestCase;

final class AssetManifestAndCspTest extends TestCase
{
    public function testManifestFilesMatchSourceHashesAndIntegrity(): void
    {
        $root = dirname(__DIR__, 2);
        $manifest = new AssetManifest($root . '/public/assets/manifest.json');
        $assets = $manifest->assets();

        self::assertNotEmpty($assets);
        foreach ($assets as $source => $entry) {
            $sourceContents = (string)file_get_contents($root . '/resources/assets/' . $source);
            if (str_ends_with($source, '.css')) {
                $sourceContents = (string)preg_replace('/\/\*[\s\S]*?\*\//', '', $sourceContents);
            }
            $distPath = $root . '/public/assets/' . $entry['file'];
            self::assertFileExists($distPath);
            $distContents = (string)file_get_contents($distPath);
            self::assertSame($sourceContents, $distContents);
            self::assertSame(hash('sha256', $distContents), $entry['sha256']);
            self::assertSame('sha384-' . base64_encode(hash('sha384', $distContents, true)), $entry['integrity']);
            self::assertMatchesRegularExpression('/\.[a-f0-9]{12}\.(?:css|js)$/', $entry['file']);
        }
    }

    public function testAssetHelperResolvesHashedManifestEntry(): void
    {
        $url = asset('css/admin.css');
        self::assertMatchesRegularExpression('~/assets/dist/css/admin\.[a-f0-9]{12}\.css$~', $url);
        self::assertStringStartsWith('sha384-', asset_integrity('css/admin.css'));
    }

    public function testThemeProxyAliasesDoNotReplaceViteEntries(): void
    {
        $root = dirname(__DIR__, 2);
        $viteManifest = json_decode((string)file_get_contents($root . '/public/build/.vite/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $themeManifest = json_decode((string)file_get_contents($root . '/themes/default/manifest.json'), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(
            $viteManifest['assets/js/core/app.js']['file'],
            $themeManifest['assets/js/core/app.js']['file']
        );
        self::assertStringStartsWith('assets/main-', $themeManifest['assets/js/core/app.js']['file']);
    }

    public function testTemplatesDoNotBypassManifestOrRegisterDuplicateAdminAssets(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = [];
        foreach (['themes/default/admin/partials/head.twig', 'themes/default/admin/partials/scripts.twig'] as $relative) {
            $contents = (string)file_get_contents($root . '/' . $relative);
            preg_match_all("/asset\('([^']+)'\)/", $contents, $matches);
            if (count($matches[1]) !== count(array_unique($matches[1]))) {
                $violations[] = $relative;
            }
        }

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/themes'));
        foreach ($iterator as $file) {
            if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['php', 'twig'], true)) {
                continue;
            }
            $contents = (string)file_get_contents($file->getPathname());
            if (preg_match('~(?:href|src)=["\']/assets/|\?v=(?:<\?=|\{\{)\s*time\s*\(\s*\)~', $contents) === 1) {
                $violations[] = $file->getPathname();
            }
        }

        self::assertSame([], $violations);
    }

    public function testScriptCspDisallowsInlineAndEvalExecution(): void
    {
        $security = \App\Core\FileLoader::load('config.security');
        $csp = (string)$security['headers']['Content-Security-Policy'];
        preg_match('/(?:^|;\s*)script-src\s+([^;]+)/', $csp, $matches);
        $scriptPolicy = (string)($matches[1] ?? '');
        self::assertStringContainsString("object-src 'none'", $csp);
        self::assertStringContainsString("frame-ancestors 'self'", $csp);
        self::assertStringContainsString("style-src-attr 'none'", $csp);
        self::assertStringContainsString("https://cdn.jsdelivr.net", $scriptPolicy);
        self::assertStringNotContainsString("'unsafe-inline'", $csp);
        self::assertStringNotContainsString("'unsafe-eval'", $csp);
    }

}
