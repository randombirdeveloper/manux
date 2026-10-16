<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\View\Theme\StyleLoader;
use App\View\Theme\StyleRegistry;
use App\View\Theme\StyleScopeDefaults;
use PHPUnit\Framework\TestCase;

final class HeadSupportNavigationContractTest extends TestCase
{
    private StyleLoader $loader;

    protected function setUp(): void
    {
        $this->loader = StyleLoader::getInstance();
        $this->loader->clear();
    }

    public function testHeadSupportRegisteredInStyleRegistryWithIntegrityAndPreserve(): void
    {
        $registry = StyleRegistry::getDefaults();
        self::assertArrayHasKey('htmx', $registry);
        self::assertArrayHasKey('htmx_ext_head_support', $registry);

        $htmx = $registry['htmx'];
        self::assertSame('js', $htmx['type']);
        self::assertFalse($htmx['in_footer']);
        self::assertSame('true', $htmx['attributes']['hx-preserve'] ?? null);

        $headSupport = $registry['htmx_ext_head_support'];
        self::assertSame('js', $headSupport['type']);
        self::assertFalse($headSupport['in_footer']);
        self::assertSame('true', $headSupport['attributes']['hx-preserve'] ?? null);
        self::assertSame('defer', $headSupport['attributes']['defer'] ?? null);
        self::assertSame('sha384-alEpTwaoXBHw9xh1d3fDZ4lNnOqQYkcIaRQTSQXgSZnAhcnj1H4F27lOZ1Eci1Sp', $headSupport['attributes']['integrity'] ?? null);
        self::assertSame('anonymous', $headSupport['attributes']['crossorigin'] ?? null);
        self::assertStringContainsString('htmx-ext-head-support@2.0.5', $headSupport['src']);
    }

    public function testForumScopeRendersHtmxBeforeHeadSupport(): void
    {
        $this->loader->loadDefaults('forum');

        $headScripts = $this->loader->renderScripts(false);
        $htmxPos = strpos($headScripts, 'id="script-htmx"');
        $headSupportPos = strpos($headScripts, 'id="script-htmx_ext_head_support"');

        self::assertNotFalse($htmxPos);
        self::assertNotFalse($headSupportPos);
        self::assertLessThan($headSupportPos, $htmxPos);

        self::assertStringContainsString('hx-preserve="true"', $headScripts);
        self::assertStringContainsString('defer="defer"', $headScripts);
    }

    public function testScopeDefaultsIncludesHeadSupportAndAdminSpaInAdminScope(): void
    {
        $this->loader->loadDefaults('admin');
        self::assertTrue($this->loader->hasScript('htmx'));
        self::assertTrue($this->loader->hasScript('htmx_ext_head_support'));
        self::assertTrue($this->loader->hasScript('admin_spa_navigation_js'));

        $adminHead = $this->loader->renderScripts(false);
        $htmxPos = strpos($adminHead, 'id="script-htmx"');
        $headSupportPos = strpos($adminHead, 'id="script-htmx_ext_head_support"');
        $adminSpaPos = strpos($adminHead, 'id="script-admin_spa_navigation_js"');

        self::assertNotFalse($htmxPos);
        self::assertNotFalse($headSupportPos);
        self::assertNotFalse($adminSpaPos);
        self::assertLessThan($headSupportPos, $htmxPos);
        self::assertLessThan($adminSpaPos, $headSupportPos);

        $this->loader->loadDefaults('auth');
        self::assertFalse($this->loader->hasScript('htmx'));
        self::assertFalse($this->loader->hasScript('htmx_ext_head_support'));
        self::assertFalse($this->loader->hasScript('admin_spa_navigation_js'));

        $authHead = $this->loader->renderScripts(false);
        self::assertStringNotContainsString('id="script-htmx"', $authHead);
        self::assertStringNotContainsString('id="script-htmx_ext_head_support"', $authHead);

        $this->loader->loadDefaults('admin_login');
        self::assertFalse($this->loader->hasScript('htmx'));
        self::assertFalse($this->loader->hasScript('htmx_ext_head_support'));
        self::assertFalse($this->loader->hasScript('admin_spa_navigation_js'));
    }

    public function testSanitizeScopeRemovesHeadSupportForNonForumAndNonAdmin(): void
    {
        $scopeDefaults = new StyleScopeDefaults();
        $styles = [];
        $scripts = [
            'htmx' => ['type' => 'js', 'src' => '...'],
            'htmx_ext_head_support' => ['type' => 'js', 'src' => '...'],
            'admin_spa_navigation_js' => ['type' => 'js', 'src' => '...'],
        ];

        $scopeDefaults->sanitizeScope('admin', $styles, $scripts);
        self::assertArrayHasKey('htmx', $scripts);
        self::assertArrayHasKey('htmx_ext_head_support', $scripts);
        self::assertArrayHasKey('admin_spa_navigation_js', $scripts);

        $scripts['htmx_ext_head_support'] = ['type' => 'js', 'src' => '...'];
        $scripts['admin_spa_navigation_js'] = ['type' => 'js', 'src' => '...'];
        $scopeDefaults->sanitizeScope('auth', $styles, $scripts);
        self::assertArrayNotHasKey('htmx', $scripts);
        self::assertArrayNotHasKey('htmx_ext_head_support', $scripts);
        self::assertArrayNotHasKey('admin_spa_navigation_js', $scripts);
    }

    public function testForumHeadPartialContractAttributes(): void
    {
        $headFilePath = dirname(__DIR__, 2) . '/themes/default/partials/head.twig';
        self::assertFileExists($headFilePath);

        $headContent = (string)file_get_contents($headFilePath);
        self::assertStringContainsString('<head hx-head="merge">', $headContent);
        self::assertStringContainsString('<body class="site-shell" hx-boost="true" hx-ext="head-support">', $headContent);
        self::assertStringContainsString('hx-preserve="true"', $headContent);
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
