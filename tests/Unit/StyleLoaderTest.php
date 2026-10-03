<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Theme\StyleLoader;
use PHPUnit\Framework\TestCase;

final class StyleLoaderTest extends TestCase
{
    private StyleLoader $loader;

    protected function setUp(): void
    {
        $this->loader = StyleLoader::getInstance();
        $this->loader->clear();
        $this->loader->loadDefaults('forum');
    }

    public function testDefaultBundleLoading(): void
    {
        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-fontawesome"', $styles);
        $this->assertStringContainsString('id="style-outfit"', $styles);
        $this->assertStringContainsString('id="style-theme_core"', $styles);
        $this->assertStringContainsString('id="style-sweetalert2"', $styles);

        $headScripts = $this->loader->renderScripts(false);
        $this->assertStringContainsString('id="script-sweetalert2_js"', $headScripts);
        $this->assertStringContainsString('id="script-htmx"', $headScripts);
        $this->assertStringContainsString('id="script-htmx_ext_head_support"', $headScripts);
        $this->assertStringContainsString('hx-preserve="true"', $headScripts);

        $footerScripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-theme_app_js"', $footerScripts);
    }

    public function testParameterDrivenLoading(): void
    {
        $this->loader->clear();
        $this->loader->load(['fontawesome', 'inter']);

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-fontawesome"', $styles);
        $this->assertStringContainsString('id="style-inter"', $styles);
        $this->assertStringNotContainsString('id="style-outfit"', $styles);
    }

    public function testCustomAssetRegistration(): void
    {
        $this->loader->clear();
        $this->loader->register('custom_css', 'https://example.com/custom.css', 'css');
        $this->loader->register('custom_js', 'https://example.com/custom.js', 'js', ['defer' => 'defer'], true);

        $this->loader->enqueue('custom_css');
        $this->loader->enqueue('custom_js');

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-custom_css"', $styles);
        $this->assertStringContainsString('href="https://example.com/custom.css"', $styles);

        $scripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-custom_js"', $scripts);
        $this->assertStringContainsString('defer="defer"', $scripts);
    }

    public function testAdminScopeLoadsAdminCssAndDoesNotLoadTailwind(): void
    {
        $_ENV['APP_DEBUG'] = 'true';
        $this->loader->clear();
        $this->loader->loadDefaults('admin');

        $styles = $this->loader->renderStyles();
        $headScripts = $this->loader->renderScripts(false);

        $this->assertStringContainsString('id="style-admin_css"', $styles);
        $this->assertStringNotContainsString('id="script-tailwind_cdn"', $headScripts);
        $this->assertStringNotContainsString('id="style-admin_tailwind"', $styles);

        $_ENV['APP_DEBUG'] = 'false';
        $this->loader->clear();
        $this->loader->loadDefaults('admin');

        $prodStyles = $this->loader->renderStyles();
        $prodHeadScripts = $this->loader->renderScripts(false);

        $this->assertStringContainsString('id="style-admin_css"', $prodStyles);
        $this->assertStringNotContainsString('id="script-tailwind_cdn"', $prodHeadScripts);
        $this->assertStringNotContainsString('id="style-admin_tailwind"', $prodStyles);

        $_ENV['APP_DEBUG'] = 'true';
    }

    public function testForumScopeDoesNotLoadTailwind(): void
    {
        $_ENV['APP_DEBUG'] = 'true';
        $this->loader->clear();
        $this->loader->loadDefaults('forum');

        $styles = $this->loader->renderStyles();
        $headScripts = $this->loader->renderScripts(false);

        $this->assertStringNotContainsString('id="script-tailwind_cdn"', $headScripts);
        $this->assertStringNotContainsString('id="style-admin_tailwind"', $styles);

        $_ENV['APP_DEBUG'] = 'false';
        $this->loader->clear();
        $this->loader->loadDefaults('forum');

        $prodStyles = $this->loader->renderStyles();
        $prodHeadScripts = $this->loader->renderScripts(false);

        $this->assertStringNotContainsString('id="script-tailwind_cdn"', $prodHeadScripts);
        $this->assertStringNotContainsString('id="style-admin_tailwind"', $prodStyles);

        $_ENV['APP_DEBUG'] = 'true';
    }

    public function testLoadFontSwitchesActiveFontFamily(): void
    {
        $this->loader->clear();
        $this->loader->loadDefaults();
        $this->loader->loadFont('inter');

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-inter"', $styles);
        $this->assertStringNotContainsString('id="style-outfit"', $styles);
        $this->assertStringContainsString('rel="preconnect"', $styles);
    }

    public function testExpandedFontLoadingAndFontAwesomeHelpers(): void
    {
        $this->loader->clear();
        $this->loader->enqueueFontAwesome();
        $this->loader->enqueueFont('theme_fonts');
        $this->loader->registerGoogleFont('custom_mono', 'Fira Code', '400;600');
        $this->loader->enqueueFont('custom_mono');

        $this->assertTrue($this->loader->hasStyle('fontawesome'));
        $this->assertTrue($this->loader->hasStyle('theme_fonts'));
        $this->assertTrue($this->loader->hasStyle('custom_mono'));

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-fontawesome"', $styles);
        $this->assertStringContainsString('href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"', $styles);
        $this->assertStringContainsString('href="https://cdnjs.cloudflare.com"', $styles);
        $this->assertStringContainsString('href="https://fonts.googleapis.com"', $styles);
        $this->assertStringContainsString('href="https://fonts.gstatic.com"', $styles);
        $this->assertStringContainsString('id="style-theme_fonts"', $styles);
        $this->assertStringContainsString('id="style-custom_mono"', $styles);
    }

    public function testHeaderAndLeaderboardModuleRegistration(): void
    {
        $this->loader->clear();
        $this->loader->loadDefaults('forum');

        $footerScripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-theme_header_js"', $footerScripts);
        $this->assertStringContainsString('type="module"', $footerScripts);
        $this->assertStringContainsString('id="script-theme_mobile_bar_js"', $footerScripts);
        $this->assertStringContainsString('defer="defer"', $footerScripts);
        $this->assertMatchesRegularExpression('/<script id="script-theme_header_js"[^>]*type="module"/', $footerScripts);
        $this->assertMatchesRegularExpression('/<script id="script-theme_app_js"[^>]*type="module"/', $footerScripts);
        $this->assertMatchesRegularExpression('/<script id="script-theme_mobile_bar_js"[^>]*defer="defer"/', $footerScripts);
        $this->loader->enqueueLeaderboard();
        $scriptsWithLeaderboard = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-theme_leaderboard_js"', $scriptsWithLeaderboard);
        $this->assertMatchesRegularExpression('/<script id="script-theme_leaderboard_js"[^>]*type="module"/', $scriptsWithLeaderboard);
    }

    public function testAuthScopeLoadsCorrectAssets(): void
    {
        $this->loader->clear();
        $this->loader->loadDefaults('auth');

        $this->assertSame('auth', $this->loader->getScope());
        $this->assertTrue($this->loader->hasStyle('theme_tokens'));
        $this->assertTrue($this->loader->hasStyle('theme_critical'));
        $this->assertTrue($this->loader->hasStyle('fontawesome'));
        $this->assertTrue($this->loader->hasStyle('sweetalert2'));
        $this->assertTrue($this->loader->hasStyle('outfit'));
        $this->assertTrue($this->loader->hasStyle('inter'));
        $this->assertTrue($this->loader->hasStyle('theme_auth_css'));

        $this->assertFalse($this->loader->hasStyle('theme_core'));
        $this->assertFalse($this->loader->hasStyle('admin_tailwind'));
        $this->assertFalse($this->loader->hasStyle('admin_css'));

        $this->assertTrue($this->loader->hasScript('sweetalert2_js'));
        $this->assertTrue($this->loader->hasScript('theme_auth_js'));

        $this->assertFalse($this->loader->hasScript('htmx'));
        $this->assertFalse($this->loader->hasScript('htmx_ext_head_support'));
        $this->assertFalse($this->loader->hasScript('theme_app_js'));
        $this->assertFalse($this->loader->hasScript('theme_header_js'));
        $this->assertFalse($this->loader->hasScript('theme_mobile_bar_js'));
        $this->assertFalse($this->loader->hasScript('theme_customizer_js'));

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-theme_tokens"', $styles);
        $this->assertStringContainsString('id="style-theme_auth_css"', $styles);
        $this->assertStringNotContainsString('id="style-theme_core"', $styles);

        $headScripts = $this->loader->renderScripts(false);
        $this->assertStringContainsString('id="script-sweetalert2_js"', $headScripts);

        $footerScripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-theme_auth_js"', $footerScripts);
        $this->assertStringContainsString('type="module"', $footerScripts);
        $this->assertStringNotContainsString('id="script-theme_app_js"', $footerScripts);
    }

    public function testEnqueueAuthHelper(): void
    {
        $this->loader->clear();
        $this->loader->enqueueAuth();

        $this->assertTrue($this->loader->hasStyle('theme_auth_css'));
        $this->assertTrue($this->loader->hasScript('theme_auth_js'));
    }

    public function testDebugToolbarAssetRegistrationAndHelper(): void
    {
        $this->loader->clear();
        $this->loader->enqueueDebugToolbar();

        $this->assertTrue($this->loader->hasStyle('debug_toolbar_css'));
        $this->assertTrue($this->loader->hasScript('debug_toolbar_js'));

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-debug_toolbar_css"', $styles);

        $scripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-debug_toolbar_js"', $scripts);
        $this->assertStringContainsString('type="module"', $scripts);
    }

    public function testDebugToolbarAssetsPreservedAcrossScopeChanges(): void
    {
        $this->loader->clear();
        $this->loader->loadDefaults('admin');
        $this->loader->enqueueDebugToolbar();

        $this->assertTrue($this->loader->hasStyle('debug_toolbar_css'));
        $this->assertTrue($this->loader->hasScript('debug_toolbar_js'));

        $this->loader->loadDefaults('auth');

        $this->assertTrue($this->loader->hasStyle('debug_toolbar_css'));
        $this->assertTrue($this->loader->hasScript('debug_toolbar_js'));
        $this->assertTrue($this->loader->hasStyle('theme_auth_css'));
        $this->assertFalse($this->loader->hasStyle('theme_core'));
        $this->assertFalse($this->loader->hasStyle('admin_css'));

        $styles = $this->loader->renderStyles();
        $this->assertStringContainsString('id="style-debug_toolbar_css"', $styles);
        $this->assertStringContainsString('id="style-theme_auth_css"', $styles);

        $scripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-debug_toolbar_js"', $scripts);
        $this->assertStringContainsString('id="script-theme_auth_js"', $scripts);

        $this->loader->loadDefaults('forum');

        $this->assertTrue($this->loader->hasStyle('debug_toolbar_css'));
        $this->assertTrue($this->loader->hasScript('debug_toolbar_js'));
        $this->assertTrue($this->loader->hasStyle('theme_core'));
        $this->assertFalse($this->loader->hasStyle('theme_auth_css'));
    }

    public function testPostbitScriptHasModuleType(): void
    {
        $this->loader->clear();
        $this->loader->enqueue('theme_postbit_js');

        $scripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-theme_postbit_js"', $scripts);
        $this->assertStringContainsString('type="module"', $scripts);
        $this->assertStringNotContainsString('defer="defer"', $scripts);
    }

    public function testUserSettingsScriptRegistration(): void
    {
        $this->loader->clear();
        $this->loader->enqueue('user_settings_js');

        $this->assertTrue($this->loader->hasScript('user_settings_js'));
        $scripts = $this->loader->renderScripts(true);
        $this->assertStringContainsString('id="script-user_settings_js"', $scripts);
        $this->assertStringContainsString('defer="defer"', $scripts);
    }
}
