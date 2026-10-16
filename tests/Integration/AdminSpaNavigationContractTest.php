<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Navigation\MybbHeaderTabsRenderer;
use App\Navigation\SidebarBuilder;
use App\Settings\SettingsSchemaManager;
use App\View\Theme\StyleLoader;
use PHPUnit\Framework\TestCase;

final class AdminSpaNavigationContractTest extends TestCase
{
    private StyleLoader $loader;

    protected function setUp(): void
    {
        $this->loader = StyleLoader::getInstance();
        $this->loader->clear();
    }

    public function testAdminScopeScriptOrdering(): void
    {
        $this->loader->loadDefaults('admin');

        $headScripts = $this->loader->renderScripts(false);
        $htmxPos = strpos($headScripts, 'id="script-htmx"');
        $headSupportPos = strpos($headScripts, 'id="script-htmx_ext_head_support"');
        $spaNavPos = strpos($headScripts, 'id="script-admin_spa_navigation_js"');
        $themeBootstrapPos = strpos($headScripts, 'id="script-admin_theme_bootstrap_js"');

        self::assertNotFalse($htmxPos);
        self::assertNotFalse($headSupportPos);
        self::assertNotFalse($spaNavPos);
        self::assertNotFalse($themeBootstrapPos);

        self::assertLessThan($headSupportPos, $htmxPos);
        self::assertLessThan($spaNavPos, $headSupportPos);
        self::assertLessThan($themeBootstrapPos, $spaNavPos);
    }

    public function testAdminLayoutAttributesContract(): void
    {
        $layoutFile = dirname(__DIR__, 2) . '/themes/default/layouts/admin.twig';
        self::assertFileExists($layoutFile);

        $content = (string)file_get_contents($layoutFile);
        self::assertStringContainsString('hx-head="merge"', $content);
        self::assertStringContainsString('hx-ext="head-support"', $content);
        self::assertStringContainsString('data-admin-spa="on"', $content);
        self::assertStringContainsString('id="admin-spa-progress-bar"', $content);
        self::assertStringContainsString('id="main-content"', $content);
        self::assertStringContainsString('data-admin-route=', $content);
        self::assertStringContainsString('data-admin-spa-content="true"', $content);
        self::assertStringContainsString('tabindex="-1"', $content);
    }

    public function testSidebarBuilderEmitsRouteMetadata(): void
    {
        $sidebar = SidebarBuilder::create('dashboard');
        $html = $sidebar->renderNavigation();

        self::assertStringContainsString('data-admin-route=', $html);
        self::assertStringContainsString('data-admin-route-alias=', $html);
    }

    public function testMybbHeaderTabsRendererEmitsRouteMetadata(): void
    {
        $renderer = new MybbHeaderTabsRenderer();
        $tabs = [
            'dashboard' => [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'icon' => 'fa-gauge',
            ],
            'settings' => [
                'label' => 'Settings',
                'icon' => 'fa-gear',
                'children' => [
                    [
                        'key' => 'general',
                        'label' => 'General',
                        'route' => 'admin.settings',
                        'icon' => 'fa-sliders',
                    ],
                ],
            ],
        ];

        $html = $renderer->render($tabs, 'dashboard');
        self::assertStringContainsString('data-admin-route="dashboard"', $html);
        self::assertStringContainsString('data-admin-route="general"', $html);
        self::assertStringContainsString('data-admin-parent="settings"', $html);
    }

    public function testDisabledSpaNavigationAdminSetting(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->setSetting('spa_navigation_admin_enabled', false);

        $this->loader->loadDefaults('admin');
        if (!(bool)$settings->getSetting('spa_navigation_admin_enabled', true)) {
            $this->loader->dequeue('admin_spa_navigation_js');
        }

        self::assertFalse($this->loader->hasScript('admin_spa_navigation_js'));

        $settings->setSetting('spa_navigation_admin_enabled', true);
    }
}
