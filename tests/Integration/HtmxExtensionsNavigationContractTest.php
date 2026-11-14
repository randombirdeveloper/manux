<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\View\Theme\StyleLoader;
use App\View\Theme\StyleRegistry;
use App\View\Theme\StyleScopeDefaults;
use PHPUnit\Framework\TestCase;

final class HtmxExtensionsNavigationContractTest extends TestCase
{
    private const HEAD_ENTRY = 'htmx_ext_head';
    private const PRELOAD_ENTRY = 'htmx_ext_preload';

    private StyleLoader $loader;

    protected function setUp(): void
    {
        $this->loader = StyleLoader::getInstance();
        $this->loader->clear();
    }

    public function testExtensionsAreRegisteredWithIntegrityAndPreserve(): void
    {
        $registry = StyleRegistry::getDefaults();
        self::assertArrayHasKey('htmx', $registry);
        self::assertFalse($registry['htmx']['in_footer']);
        self::assertSame('true', $registry['htmx']['attributes']['hx-preserve'] ?? null);

        foreach ([self::HEAD_ENTRY => 'hx-head.min.js', self::PRELOAD_ENTRY => 'hx-preload.min.js'] as $handle => $file) {
            self::assertArrayHasKey($handle, $registry);
            $entry = $registry[$handle];
            self::assertSame('js', $entry['type']);
            self::assertFalse($entry['in_footer']);
            self::assertSame('true', $entry['attributes']['hx-preserve'] ?? null);
            self::assertSame('defer', $entry['attributes']['defer'] ?? null);
            self::assertSame('anonymous', $entry['attributes']['crossorigin'] ?? null);
            self::assertSame('/assets/vendor/htmx/' . $file, $entry['src']);
            self::assertSame(
                'sha384-' . base64_encode(hash_file('sha384', dirname(__DIR__, 2) . '/public' . $entry['src'], true)),
                $entry['attributes']['integrity'] ?? null
            );
        }
    }

    public function testLegacyHeadSupportEntryIsGone(): void
    {
        self::assertArrayNotHasKey('htmx_ext_head_support', StyleRegistry::getDefaults());
        self::assertFileDoesNotExist(dirname(__DIR__, 2) . '/public/assets/vendor/htmx/head-support.js');
    }

    public function testForumScopeRendersHtmxBeforeExtensions(): void
    {
        $this->loader->loadDefaults('forum');

        $headScripts = $this->loader->renderScripts(false);
        $htmxPos = strpos($headScripts, 'id="script-htmx"');
        $headPos = strpos($headScripts, 'id="script-' . self::HEAD_ENTRY . '"');
        $preloadPos = strpos($headScripts, 'id="script-' . self::PRELOAD_ENTRY . '"');

        self::assertNotFalse($htmxPos);
        self::assertNotFalse($headPos);
        self::assertNotFalse($preloadPos);
        self::assertLessThan($headPos, $htmxPos);
        self::assertLessThan($preloadPos, $headPos);
        self::assertStringContainsString('hx-preserve="true"', $headScripts);
        self::assertStringContainsString('defer="defer"', $headScripts);
    }

    public function testScopeDefaultsLoadExtensionsOnlyForForumAndAdmin(): void
    {
        $this->loader->loadDefaults('admin');
        self::assertTrue($this->loader->hasScript('htmx'));
        self::assertTrue($this->loader->hasScript(self::HEAD_ENTRY));
        self::assertTrue($this->loader->hasScript(self::PRELOAD_ENTRY));
        self::assertTrue($this->loader->hasScript('admin_spa_navigation_js'));

        $adminHead = $this->loader->renderScripts(false);
        $htmxPos = strpos($adminHead, 'id="script-htmx"');
        $headPos = strpos($adminHead, 'id="script-' . self::HEAD_ENTRY . '"');
        $adminSpaPos = strpos($adminHead, 'id="script-admin_spa_navigation_js"');

        self::assertNotFalse($htmxPos);
        self::assertNotFalse($headPos);
        self::assertNotFalse($adminSpaPos);
        self::assertLessThan($headPos, $htmxPos);
        self::assertLessThan($adminSpaPos, $headPos);

        foreach (['auth', 'admin_login'] as $scope) {
            $this->loader->loadDefaults($scope);
            self::assertFalse($this->loader->hasScript('htmx'));
            self::assertFalse($this->loader->hasScript(self::HEAD_ENTRY));
            self::assertFalse($this->loader->hasScript(self::PRELOAD_ENTRY));
            self::assertFalse($this->loader->hasScript('admin_spa_navigation_js'));
        }
    }

    public function testSanitizeScopeRemovesExtensionsForNonForumAndNonAdmin(): void
    {
        $scopeDefaults = new StyleScopeDefaults();
        $styles = [];
        $scripts = [
            'htmx' => ['type' => 'js', 'src' => '...'],
            self::HEAD_ENTRY => ['type' => 'js', 'src' => '...'],
            self::PRELOAD_ENTRY => ['type' => 'js', 'src' => '...'],
            'admin_spa_navigation_js' => ['type' => 'js', 'src' => '...'],
        ];

        $scopeDefaults->sanitizeScope('admin', $styles, $scripts);
        self::assertArrayHasKey('htmx', $scripts);
        self::assertArrayHasKey(self::HEAD_ENTRY, $scripts);
        self::assertArrayHasKey(self::PRELOAD_ENTRY, $scripts);
        self::assertArrayHasKey('admin_spa_navigation_js', $scripts);

        $scopeDefaults->sanitizeScope('auth', $styles, $scripts);
        self::assertArrayNotHasKey('htmx', $scripts);
        self::assertArrayNotHasKey(self::HEAD_ENTRY, $scripts);
        self::assertArrayNotHasKey(self::PRELOAD_ENTRY, $scripts);
        self::assertArrayNotHasKey('admin_spa_navigation_js', $scripts);
    }

    public function testForumHeadPartialDeclaresHtmx4Contract(): void
    {
        $headContent = (string)file_get_contents(dirname(__DIR__, 2) . '/themes/default/partials/head.twig');

        self::assertStringContainsString('<head hx-head="merge">', $headContent);
        self::assertStringContainsString('<body class="site-shell" hx-boost:inherited="true">', $headContent);
        self::assertStringNotContainsString('hx-ext', $headContent);
        self::assertStringContainsString('"extensions":"hx-head,preload"', $headContent);
        self::assertStringContainsString('"transitions":true', $headContent);
        self::assertStringContainsString('"noSwap":[204,304,"419","5xx"]', $headContent);
        self::assertStringContainsString('hx-preserve="true"', $headContent);
    }

    public function testAdminHeadPartialSharesTheSameHtmxConfiguration(): void
    {
        $adminHead = (string)file_get_contents(dirname(__DIR__, 2) . '/themes/default/admin/partials/head.twig');

        self::assertStringContainsString('"extensions":"hx-head,preload"', $adminHead);
        self::assertStringContainsString('"transitions":true', $adminHead);
        self::assertStringContainsString('"noSwap":[204,304,"419","5xx"]', $adminHead);
    }
    public function testPageStyleHandlesProduceStableStyleIds(): void
    {
        $pageHandles = [
            'profile_css' => 'style-profile_css',
            'messages_css' => 'style-messages_css',
            'discovery_feed_css' => 'style-discovery_feed_css',
            'shop_css' => 'style-shop_css',
            'leaderboard_css' => 'style-leaderboard_css',
            'media_library_css' => 'style-media_library_css',
            'tier_editor_css' => 'style-tier_editor_css',
        ];

        foreach ($pageHandles as $handle => $expectedId) {
            $this->loader->clear();
            $this->loader->loadDefaults('forum');
            $this->loader->enqueue($handle);

            $styles = $this->loader->renderStyles();
            self::assertStringContainsString("id=\"{$expectedId}\"", $styles);
            self::assertStringContainsString('id="style-theme_core"', $styles);
            self::assertStringContainsString('id="style-fontawesome"', $styles);
            self::assertStringContainsString('id="style-sweetalert2"', $styles);

            $idMatches = [];
            preg_match_all("/id=\"{$expectedId}\"/", $styles, $idMatches);
            self::assertCount(1, $idMatches[0]);
        }
    }

    public function testForumAndAdminHeadRendersNavigationManifest(): void
    {
        $forumHeadFile = dirname(__DIR__, 2) . '/themes/default/partials/head.twig';
        self::assertFileExists($forumHeadFile);
        $forumContent = (string)file_get_contents($forumHeadFile);
        self::assertStringContainsString('renderNavigationManifest()', $forumContent);

        $adminHeadFile = dirname(__DIR__, 2) . '/themes/default/admin/partials/head.twig';
        self::assertFileExists($adminHeadFile);
        $adminContent = (string)file_get_contents($adminHeadFile);
        self::assertStringContainsString('renderNavigationManifest()', $adminContent);
    }

    public function testAssetManagerScriptRegisteredWithPreserve(): void
    {
        $registry = StyleRegistry::getDefaults();
        self::assertArrayHasKey('asset_manager_js', $registry);
        self::assertSame('module', $registry['asset_manager_js']['attributes']['type'] ?? null);
        self::assertSame('true', $registry['asset_manager_js']['attributes']['hx-preserve'] ?? null);
        self::assertArrayNotHasKey('defer', $registry['asset_manager_js']['attributes']);
        self::assertFalse($registry['asset_manager_js']['in_footer']);

        $this->loader->loadDefaults('forum');
        $headScripts = $this->loader->renderScripts(false);
        self::assertStringContainsString('id="script-asset_manager_js"', $headScripts);
        self::assertMatchesRegularExpression('/<script[^>]*id="script-asset_manager_js"[^>]*type="module"[^>]*hx-preserve="true"/', $headScripts);
        self::assertDoesNotMatchRegularExpression('/<script[^>]*id="script-asset_manager_js"[^>]*defer/', $headScripts);

        $this->loader->loadDefaults('admin');
        $adminHead = $this->loader->renderScripts(false);
        self::assertStringContainsString('id="script-asset_manager_js"', $adminHead);
        self::assertMatchesRegularExpression('/<script[^>]*id="script-asset_manager_js"[^>]*type="module"[^>]*hx-preserve="true"/', $adminHead);
        self::assertDoesNotMatchRegularExpression('/<script[^>]*id="script-asset_manager_js"[^>]*defer/', $adminHead);
    }
}
