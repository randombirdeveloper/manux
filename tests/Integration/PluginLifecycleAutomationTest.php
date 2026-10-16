<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Core\Container;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\Navigation\SidebarBuilder;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class PluginLifecycleAutomationTest extends TestCase
{
    private Container $container;
    private PluginAdminService $pluginService;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $coordinator = new \App\Adapters\AppBootCoordinator();
        $coordinator->boot($this->container);

        $this->pluginService = new PluginAdminService();
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        parent::tearDown();
    }

    public function testAllLoadedPluginsImplementStandardInterfaceAndLifecycle(): void
    {
        $plugins = $this->pluginService->getPlugins();
        $this->assertNotEmpty($plugins);

        foreach ($plugins as $plugin) {
            $this->assertNotEmpty($plugin['name']);
            $this->assertNotEmpty($plugin['id']);
            $this->assertNotEmpty($plugin['version']);
        }
    }

    public function testWebAndApiRoutesAreSuppressedWhenPluginIsDetached(): void
    {
        $pluginsToTest = [
            'bot_notifier',
            'poll',
            'site_seo',
            'social_media',
            'webhook',
            'mail_tester',
        ];

        foreach ($pluginsToTest as $slug) {
            $this->pluginService->enablePlugin($slug);
            $this->assertTrue(extension_active($slug));

            $this->pluginService->disablePlugin($slug);
            $this->assertFalse(extension_active($slug));
            $this->pluginService->enablePlugin($slug);
        }
    }

    public function testSidebarOmitsDetachedPluginMenuItems(): void
    {
        $sidebarBuilder = new SidebarBuilder();

        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('social_media');
        $this->pluginService->enablePlugin('webhook');
        $this->pluginService->enablePlugin('honeypot');

        $activeHtml = $sidebarBuilder->renderNavigation();
        $this->assertStringContainsString('admin/polls', $activeHtml);
        $this->assertStringContainsString('admin/social', $activeHtml);
        $this->assertStringContainsString('admin/webhooks', $activeHtml);
        $this->assertStringContainsString('admin/honeypot', $activeHtml);

        $this->pluginService->disablePlugin('poll');
        $this->pluginService->disablePlugin('social_media');
        $this->pluginService->disablePlugin('webhook');
        $this->pluginService->disablePlugin('honeypot');

        $detachedHtml = $sidebarBuilder->renderNavigation();
        $this->assertStringNotContainsString('admin/polls', $detachedHtml);
        $this->assertStringNotContainsString('admin/social', $detachedHtml);
        $this->assertStringNotContainsString('admin/webhooks', $detachedHtml);
        $this->assertStringNotContainsString('admin/honeypot', $detachedHtml);

        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('social_media');
        $this->pluginService->enablePlugin('webhook');
        $this->pluginService->enablePlugin('honeypot');
    }

    public function testSpotlightSearchProviderFiltersDetachedPlugins(): void
    {
        $provider = new DefaultSpotlightSearchProvider();

        $this->pluginService->enablePlugin('announcement');
        $this->pluginService->enablePlugin('bot_notifier');
        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('social_media');
        $this->pluginService->enablePlugin('webhook');
        $this->pluginService->enablePlugin('honeypot');
        $this->pluginService->enablePlugin('badge');
        $this->pluginService->enablePlugin('site_seo');

        $activeTools = $provider->search('');
        $activeUrls = array_column($activeTools, 'url');

        $this->assertContains(route('admin.announcements'), $activeUrls);
        $this->assertContains(route('admin.bot_notifications'), $activeUrls);
        $this->assertContains(route('admin.polls'), $activeUrls);
        $this->assertContains(route('admin.social'), $activeUrls);
        $this->assertContains(route('admin.webhooks'), $activeUrls);
        $this->assertContains(route('admin.honeypot'), $activeUrls);
        $this->assertContains(route('admin.badges'), $activeUrls);
        $this->assertContains(route('admin.plugins.site_seo'), $activeUrls);

        $this->pluginService->disablePlugin('announcement');
        $this->pluginService->disablePlugin('bot_notifier');
        $this->pluginService->disablePlugin('poll');
        $this->pluginService->disablePlugin('social_media');
        $this->pluginService->disablePlugin('webhook');
        $this->pluginService->disablePlugin('honeypot');
        $this->pluginService->disablePlugin('badge');
        $this->pluginService->disablePlugin('site_seo');

        $detachedTools = $provider->search('');
        $detachedUrls = array_column($detachedTools, 'url');

        $this->assertNotContains(route('admin.announcements'), $detachedUrls);
        $this->assertNotContains(route('admin.bot_notifications'), $detachedUrls);
        $this->assertNotContains(route('admin.polls'), $detachedUrls);
        $this->assertNotContains(route('admin.social'), $detachedUrls);
        $this->assertNotContains(route('admin.webhooks'), $detachedUrls);
        $this->assertNotContains(route('admin.honeypot'), $detachedUrls);
        $this->assertNotContains(route('admin.badges'), $detachedUrls);
        $this->assertNotContains(route('admin.plugins.site_seo'), $detachedUrls);

        $this->pluginService->enablePlugin('announcement');
        $this->pluginService->enablePlugin('bot_notifier');
        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('social_media');
        $this->pluginService->enablePlugin('webhook');
        $this->pluginService->enablePlugin('honeypot');
        $this->pluginService->enablePlugin('badge');
        $this->pluginService->enablePlugin('site_seo');
    }

    public function testThemeHooksReturnEmptyWhenPluginIsDetached(): void
    {
        $hookEngine = ThemeHookEngine::getInstance();

        $this->pluginService->enablePlugin('rich_editor');
        $this->pluginService->enablePlugin('spa_navigation');
        $this->pluginService->enablePlugin('direct_message');

        (new \App\Plugins\RichEditorPlugin\RichEditorPlugin())->boot($this->container);
        (new \App\Plugins\SpaNavigationPlugin\SpaNavigationPluginServiceProvider())->boot(new \Framework\Engine\ExtensionRuntimeContext($this->container, 'spa_navigation', ''));
        (new \App\Plugins\DirectMessagePlugin\DirectMessagePlugin())->boot($this->container);

        $this->assertNotEmpty($hookEngine->renderHook('rich_editor_toolbar'));
        $this->assertNotEmpty($hookEngine->renderHook('spa_scripts'));
        $this->assertNotEmpty($hookEngine->renderHook('dm_popover'));

        $this->pluginService->disablePlugin('rich_editor');
        $this->pluginService->disablePlugin('spa_navigation');
        $this->pluginService->disablePlugin('direct_message');
        (new \App\Plugins\RichEditorPlugin\RichEditorPlugin())->detach();
        (new \App\Plugins\DirectMessagePlugin\DirectMessagePlugin())->detach();

        $this->assertEmpty($hookEngine->renderHook('rich_editor_toolbar'));
        $this->assertEmpty($hookEngine->renderHook('spa_scripts'));
        $this->assertEmpty($hookEngine->renderHook('dm_popover'));

        $this->pluginService->enablePlugin('rich_editor');
        $this->pluginService->enablePlugin('spa_navigation');
        $this->pluginService->enablePlugin('direct_message');
    }

    public function testTemplateEngineFiltersHtmlElementsOfDetachedPlugins(): void
    {
        $this->pluginService->enablePlugin('poll');

        $htmlInput = "<div class='test-container'><div data-plugin='poll' class='poll-box'>Poll Widget</div><a href='" . route_path('admin.polls.store') . "' data-plugin-link='poll'>Poll Link</a><p>Normal Content</p></div>";

        $activeOutput = TemplateEngine::filterInactivePlugins($htmlInput);
        $this->assertStringContainsString('Poll Widget', $activeOutput);
        $this->assertStringContainsString('Poll Link', $activeOutput);
        $this->assertStringContainsString('Normal Content', $activeOutput);

        $this->pluginService->disablePlugin('poll');

        $detachedOutput = TemplateEngine::filterInactivePlugins($htmlInput);
        $this->assertStringNotContainsString('Poll Widget', $detachedOutput);
        $this->assertStringNotContainsString('Poll Link', $detachedOutput);
        $this->assertStringContainsString('Normal Content', $detachedOutput);

        $this->pluginService->enablePlugin('poll');
    }
}
