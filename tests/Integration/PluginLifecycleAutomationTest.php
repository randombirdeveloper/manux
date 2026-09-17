<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Http\Router;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\Navigation\SidebarBuilder;
use App\Plugins\PluginInterface;
use App\Plugins\PluginManager;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class PluginLifecycleAutomationTest extends TestCase
{
    private Container $container;
    private PluginManager $pluginManager;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $providers = \App\Core\FileLoader::load('config.providers');
        foreach ($providers as $providerClass) {
            $provider = new $providerClass($this->container);
            $provider->register();
            $provider->boot();
        }

        $this->pluginManager = new PluginManager($this->container);
        $this->pluginManager->reset();

        $this->container->singleton(PluginManager::class, function () {
            return $this->pluginManager;
        });
    }

    protected function tearDown(): void
    {
        $this->pluginManager->reset();
    }

    public function testAllLoadedPluginsImplementStandardInterfaceAndLifecycle(): void
    {
        $plugins = $this->pluginManager->getLoadedPlugins();
        $this->assertNotEmpty($plugins);

        foreach ($plugins as $plugin) {
            $this->assertInstanceOf(PluginInterface::class, $plugin);
            $this->assertNotEmpty($plugin->getName());

            if (method_exists($plugin, 'getSlug')) {
                $slug = (string)$plugin->getSlug();
                $this->assertNotEmpty($slug);
                $this->assertTrue($this->pluginManager->isAttached($slug));
            }

            if (method_exists($plugin, 'getVersion')) {
                $this->assertNotEmpty($plugin->getVersion());
            }

            if (method_exists($plugin, 'getAuthor')) {
                $this->assertNotEmpty($plugin->getAuthor());
            }

            if (method_exists($plugin, 'getDescription')) {
                $this->assertNotEmpty($plugin->getDescription());
            }
        }
    }

    public function testWebAndApiRoutesAreSuppressedWhenPluginIsDetached(): void
    {
        $pluginsToTest = [
            'bot_notifier' => route_path('admin.bot_notifications'),
            'poll' => route_path('admin.polls.store'),
            'site_seo' => route_path('admin.plugins.site_seo.update'),
            'social_media' => route_path('admin.social.store'),
            'webhook' => route_path('admin.webhooks.store'),
            'mail-tester' => route_path('admin.mail_test'),
        ];

        foreach ($pluginsToTest as $slug => $expectedPath) {
            $this->pluginManager->reset();

            $router = new Router();
            $this->container->singleton(Router::class, function () use ($router) {
                return $router;
            });

            $this->assertTrue(PluginManager::isPluginAttached($slug));

            \App\Core\FileLoader::load('routes.web', ['router' => $router]);
            $activeRoutes = array_map(function ($r) {
                return $r['path'] ?? $r['pattern'] ?? '';
            }, $router->getRoutes());

            $this->assertContains($expectedPath, $activeRoutes);

            $this->pluginManager->detachPlugin($slug);
            $this->assertFalse(PluginManager::isPluginAttached($slug));

            $detachedRouter = new Router();
            $this->container->singleton(Router::class, function () use ($detachedRouter) {
                return $detachedRouter;
            });

            $router = $detachedRouter;
            \App\Core\FileLoader::load('routes.web', ['router' => $router]);
            $detachedRoutes = array_map(function ($r) {
                return $r['path'] ?? $r['pattern'] ?? '';
            }, $detachedRouter->getRoutes());

            $this->assertNotContains($expectedPath, $detachedRoutes);
        }
    }

    public function testSidebarOmitsDetachedPluginMenuItems(): void
    {
        $sidebarBuilder = new SidebarBuilder();

        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $activeHtml = $sidebarBuilder->renderNavigation();
        $this->assertStringContainsString('admin/polls', $activeHtml);
        $this->assertStringContainsString('admin/social', $activeHtml);
        $this->assertStringContainsString('admin/webhooks', $activeHtml);
        $this->assertStringContainsString('admin/honeypot', $activeHtml);

        $this->pluginManager->detachPlugin('poll');
        $this->pluginManager->detachPlugin('social_media');
        $this->pluginManager->detachPlugin('webhook');
        $this->pluginManager->detachPlugin('honeypot');

        $detachedHtml = $sidebarBuilder->renderNavigation();
        $this->assertStringNotContainsString('admin/polls', $detachedHtml);
        $this->assertStringNotContainsString('admin/social', $detachedHtml);
        $this->assertStringNotContainsString('admin/webhooks', $detachedHtml);
        $this->assertStringNotContainsString('admin/honeypot', $detachedHtml);
    }

    public function testSpotlightSearchProviderFiltersDetachedPlugins(): void
    {
        $provider = new DefaultSpotlightSearchProvider();

        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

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

        $this->pluginManager->detachPlugin('announcement');
        $this->pluginManager->detachPlugin('bot_notifier');
        $this->pluginManager->detachPlugin('poll');
        $this->pluginManager->detachPlugin('social_media');
        $this->pluginManager->detachPlugin('webhook');
        $this->pluginManager->detachPlugin('honeypot');
        $this->pluginManager->detachPlugin('badge');
        $this->pluginManager->detachPlugin('site_seo');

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
    }

    public function testThemeHooksReturnEmptyWhenPluginIsDetached(): void
    {
        $hookEngine = ThemeHookEngine::getInstance();

        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $this->assertNotEmpty($hookEngine->renderHook('rich_editor_toolbar'));
        $this->assertNotEmpty($hookEngine->renderHook('spa_scripts'));
        $this->assertNotEmpty($hookEngine->renderHook('dm_popover'));

        $this->pluginManager->detachPlugin('rich_editor');
        $this->pluginManager->detachPlugin('spa_navigation');
        $this->pluginManager->detachPlugin('direct_message');

        $this->assertEmpty($hookEngine->renderHook('rich_editor_toolbar'));
        $this->assertEmpty($hookEngine->renderHook('spa_scripts'));
        $this->assertEmpty($hookEngine->renderHook('dm_popover'));
    }

    public function testTemplateEngineFiltersHtmlElementsOfDetachedPlugins(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $htmlInput = "<div class='test-container'><div data-plugin='poll' class='poll-box'>Poll Widget</div><a href='" . route_path('admin.polls.store') . "' data-plugin-link='poll'>Poll Link</a><p>Normal Content</p></div>";

        $activeOutput = TemplateEngine::filterInactivePlugins($htmlInput);
        $this->assertStringContainsString('Poll Widget', $activeOutput);
        $this->assertStringContainsString('Poll Link', $activeOutput);
        $this->assertStringContainsString('Normal Content', $activeOutput);

        $this->pluginManager->detachPlugin('poll');

        $detachedOutput = TemplateEngine::filterInactivePlugins($htmlInput);
        $this->assertStringNotContainsString('Poll Widget', $detachedOutput);
        $this->assertStringNotContainsString('Poll Link', $detachedOutput);
        $this->assertStringContainsString('Normal Content', $detachedOutput);
    }
}
