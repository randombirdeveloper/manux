<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Plugins\PluginAdminService;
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
    private PluginAdminService $pluginService;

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

        $coordinator = new \App\Adapters\AppBootCoordinator();
        $coordinator->boot($this->container);

        $this->pluginService = new PluginAdminService();
    }

    protected function tearDown(): void
    {
        \App\Core\View\ViewRegistry::getDefaultInstance()->reset();
        Container::setInstance(null);
        parent::tearDown();
    }

    public function testPluginManagerLoadsAllPluginsAndRunsMigrations(): void
    {
        $plugins = $this->pluginService->getPlugins();
        $this->assertGreaterThanOrEqual(5, count($plugins));

        $social = new SocialMediaPlugin();
        $social->register($this->container);
        $social->boot($this->container);

        $twoFactor = new TwoFactorAuthPlugin();
        $twoFactor->register($this->container);
        $twoFactor->boot($this->container);

        $threadSeo = new ThreadSeoPlugin();
        $threadSeo->register($this->container);
        $threadSeo->boot($this->container);

        $siteSeo = new SiteSeoPlugin();
        $siteSeo->register($this->container);
        $siteSeo->boot($this->container);

        $announcement = new AnnouncementPlugin();
        $announcement->register($this->container);
        $announcement->boot($this->container);

        $spotlight = new SpotlightPlugin();
        $spotlight->register($this->container);
        $spotlight->boot($this->container);

        $this->assertTrue(SocialMediaPlugin::isAttached());
        $this->assertTrue(TwoFactorAuthPlugin::isAttached());
        $this->assertTrue(ThreadSeoPlugin::isAttached());
        $this->assertTrue(SiteSeoPlugin::isAttached());
        $this->assertTrue(AnnouncementPlugin::isAttached());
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
        $social = new SocialMediaPlugin();
        $social->register($this->container);
        $social->boot($this->container);

        $twoFactor = new TwoFactorAuthPlugin();
        $twoFactor->register($this->container);
        $twoFactor->boot($this->container);

        $threadSeo = new ThreadSeoPlugin();
        $threadSeo->register($this->container);
        $threadSeo->boot($this->container);

        $siteSeo = new SiteSeoPlugin();
        $siteSeo->register($this->container);
        $siteSeo->boot($this->container);

        $social->detach();
        $this->assertFalse(SocialMediaPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('footer_social'));

        $twoFactor->detach();
        $this->assertFalse(TwoFactorAuthPlugin::isAttached());

        $threadSeo->detach();
        $this->assertFalse(ThreadSeoPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('thread_head_seo', ['id' => 1]));

        $siteSeo->detach();
        $this->assertFalse(SiteSeoPlugin::isAttached());
        $this->assertSame('', ThemeHookEngine::getInstance()->renderHook('site_head_meta'));
    }

    public function testPluginRoutesRegisterInRouter(): void
    {
        $router = new Router();
        $poll = new PollPlugin();
        $poll->register($this->container);
        $poll->boot($this->container);
        $poll->registerRoutes($router);

        $routes = $router->getRoutes();
        $this->assertNotEmpty($routes);
    }

    public function testDetachedPluginRoutesAreNotRegisteredInRouter(): void
    {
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
        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('social_media');
        $this->pluginService->enablePlugin('announcement');
        $this->pluginService->enablePlugin('mail_tester');

        $builder = new SidebarBuilder('dashboard', new SidebarConfig());
        $navAttached = $builder->renderNavigation();
        $this->assertStringContainsString('admin/polls', $navAttached);
        $this->assertStringContainsString('admin/social', $navAttached);
        $this->assertStringContainsString('admin/announcements', $navAttached);
        $this->assertStringContainsString('admin/mail-test', $navAttached);

        $this->pluginService->disablePlugin('poll');
        $this->pluginService->disablePlugin('social_media');
        $this->pluginService->disablePlugin('announcement');
        $this->pluginService->disablePlugin('mail_tester');

        $navDetached = $builder->renderNavigation();
        $this->assertStringNotContainsString('admin/polls', $navDetached);
        $this->assertStringNotContainsString('admin/social', $navDetached);
        $this->assertStringNotContainsString('admin/announcements', $navDetached);
        $this->assertStringNotContainsString('admin/mail-test', $navDetached);

        $this->pluginService->enablePlugin('poll');
        $this->pluginService->enablePlugin('social_media');
        $this->pluginService->enablePlugin('announcement');
        $this->pluginService->enablePlugin('mail_tester');
    }

    public function testDetachedPluginsAreExcludedFromSpotlightSearch(): void
    {
        $this->pluginService->enablePlugin('announcement');

        $provider = new DefaultSpotlightSearchProvider($this->connection);
        $resultsAttached = $provider->search('');
        $announcementUrls = array_column($resultsAttached, 'url');
        $this->assertContains(route('admin.announcements'), $announcementUrls);

        $this->pluginService->disablePlugin('announcement');
        $resultsDetached = $provider->search('');
        $urlsDetached = array_column($resultsDetached, 'url');
        $this->assertNotContains(route('admin.announcements'), $urlsDetached);

        $this->pluginService->enablePlugin('announcement');
    }
}
