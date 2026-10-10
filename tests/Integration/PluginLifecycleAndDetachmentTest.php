<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Router;
use App\I18n\Translator;
use App\Infrastructure\Services\DefaultSpotlightSearchProvider;
use App\Navigation\SidebarBuilder;
use App\Navigation\SidebarConfig;
use App\Plugins\AnnouncementPlugin\AnnouncementPlugin;
use App\Plugins\HoneypotAuthPlugin\HoneypotAuthPlugin;
use App\Plugins\MailTesterPlugin\MailTesterPlugin;
use App\Plugins\PluginManager;
use App\Plugins\PollPlugin\PollPlugin;
use App\Plugins\SiteSeoPlugin\SiteSeoPlugin;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Plugins\SpotlightPlugin\SpotlightPlugin;
use App\Plugins\ThreadSeoPlugin\ThreadSeoPlugin;
use App\Plugins\TwoFactorAuthPlugin\TwoFactorAuthPlugin;
use App\Plugins\WebhookPlugin\WebhookPlugin;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class PluginLifecycleAndDetachmentTest extends TestCase
{
    private Connection $connection;
    private Container $container;
    private PluginManager $pluginManager;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->container = new Container();
        Container::setInstance($this->container);

        $translator = new Translator(dirname(__DIR__, 2) . '/lang');
        $this->container->instance(Connection::class, $this->connection);
        $this->container->instance(Translator::class, $translator);

        $this->pluginManager = new PluginManager($this->container, $this->connection);
        $this->container->instance(PluginManager::class, $this->pluginManager);
    }

    protected function tearDown(): void
    {
        $this->pluginManager->reset();
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();
        PluginManager::setStaticInstance(null);
        \App\Core\View\ViewRegistry::getDefaultInstance()->reset();
        Container::setInstance(null);
        parent::tearDown();
    }

    public function testPluginManagerLoadsAllPluginsAndRunsMigrations(): void
    {
        $this->pluginManager->loadPlugins();
        $plugins = $this->pluginManager->getLoadedPlugins();

        $this->assertGreaterThanOrEqual(5, count($plugins));

        $this->pluginManager->bootPlugins();

        $this->assertTrue(SocialMediaPlugin::isAttached());
        $this->assertTrue(TwoFactorAuthPlugin::isAttached());
        $this->assertTrue(ThreadSeoPlugin::isAttached());
        $this->assertTrue(SiteSeoPlugin::isAttached());
        $this->assertTrue(AnnouncementPlugin::isAttached());
        $this->assertTrue(MailTesterPlugin::isAttached());
        $this->assertTrue(SpotlightPlugin::isAttached());

        $pdo = $this->connection->getPdo();
        $stmt2fa = $pdo->query("SELECT COUNT(*) FROM user_two_factor_auth");
        $this->assertNotFalse($stmt2fa);

        $stmtThreadSeo = $pdo->query("SELECT COUNT(*) FROM thread_seo_metadata");
        $this->assertNotFalse($stmtThreadSeo);

        $stmtSiteSeo = $pdo->query("SELECT COUNT(*) FROM site_seo_settings");
        $this->assertNotFalse($stmtSiteSeo);
    }

    public function testDetachingPluginsSuppressesAllOutputsAndHooks(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $this->pluginManager->detachPlugin((new SocialMediaPlugin())->getName());
        $this->assertFalse(SocialMediaPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('footer_social'));

        $this->pluginManager->detachPlugin((new TwoFactorAuthPlugin())->getName());
        $this->assertFalse(TwoFactorAuthPlugin::isAttached());

        $this->pluginManager->detachPlugin((new ThreadSeoPlugin())->getName());
        $this->assertFalse(ThreadSeoPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('thread_head_seo', ['id' => 1]));

        $this->pluginManager->detachPlugin((new SiteSeoPlugin())->getName());
        $this->assertFalse(SiteSeoPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('site_head_meta'));
    }

    public function testPluginRoutesRegisterInRouter(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $router = new Router();
        $this->pluginManager->registerPluginRoutes($router);

        $routes = $router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testDetachedPluginRoutesAreNotRegisteredInRouter(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $poll = new PollPlugin();
        $poll->detach();
        $this->assertFalse(PollPlugin::isAttached());

        $router = new Router();
        $poll->registerRoutes($router);
        $this->assertEmpty($router->getRoutes());

        $webhook = new WebhookPlugin();
        $webhook->detach();
        $this->assertFalse(WebhookPlugin::isAttached());

        $routerWebhook = new Router();
        $webhook->registerRoutes($routerWebhook);
        $this->assertEmpty($routerWebhook->getRoutes());
    }

    public function testDetachedPluginsAreExcludedFromSidebarNavigation(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $builder = new SidebarBuilder('dashboard', new SidebarConfig());
        $navAttached = $builder->renderNavigation();
        $this->assertStringContainsString('admin/polls', $navAttached);
        $this->assertStringContainsString('admin/social', $navAttached);
        $this->assertStringContainsString('admin/announcements', $navAttached);
        $this->assertStringContainsString('admin/mail-test', $navAttached);

        $this->pluginManager->detachPlugin('poll');
        $this->pluginManager->detachPlugin('social_media');
        $this->pluginManager->detachPlugin('announcement');
        $this->pluginManager->detachPlugin('mail-tester');

        $navDetached = $builder->renderNavigation();
        $this->assertStringNotContainsString('admin/polls', $navDetached);
        $this->assertStringNotContainsString('admin/social', $navDetached);
        $this->assertStringNotContainsString('admin/announcements', $navDetached);
        $this->assertStringNotContainsString('admin/mail-test', $navDetached);
    }

    public function testDetachedPluginsAreExcludedFromSpotlightSearch(): void
    {
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $provider = new DefaultSpotlightSearchProvider($this->connection);
        $resultsAttached = $provider->search('');
        $announcementUrls = array_column($resultsAttached, 'url');
        $this->assertContains(route('admin.announcements'), $announcementUrls);

        $this->pluginManager->detachPlugin('announcement');
        $resultsDetached = $provider->search('');
        $urlsDetached = array_column($resultsDetached, 'url');
        $this->assertNotContains(route('admin.announcements'), $urlsDetached);
    }
}
