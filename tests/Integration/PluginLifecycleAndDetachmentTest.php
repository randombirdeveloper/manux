<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Router;
use App\Plugins\HoneypotAuthPlugin\HoneypotAuthPlugin;
use App\Plugins\PluginManager;
use App\Plugins\SiteSeoPlugin\SiteSeoPlugin;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Plugins\ThreadSeoPlugin\ThreadSeoPlugin;
use App\Plugins\TwoFactorAuthPlugin\TwoFactorAuthPlugin;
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

        $this->container = Container::getInstance();
        $this->pluginManager = new PluginManager($this->container, $this->connection);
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
}
