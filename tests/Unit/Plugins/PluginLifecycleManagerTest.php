<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\Installation\PluginInstaller;
use App\Plugins\Lifecycle\PluginBootManager;
use App\Plugins\Lifecycle\PluginLifecycleManager;
use App\Plugins\PluginInterface;
use App\Plugins\PluginStateRegistry;
use App\Plugins\Routing\PluginRouteRegistrar;
use PHPUnit\Framework\TestCase;

final class TestStubPlugin implements PluginInterface
{
    public bool $booted = false;
    public bool $routesRegistered = false;
    public bool $uninstalled = false;
    public bool $purged = false;

    public function getName(): string
    {
        return 'test-stub';
    }

    public function getSlug(): string
    {
        return 'test-stub';
    }

    public function register(Container $container): void
    {
    }

    public function boot(Container $container): void
    {
        $this->booted = true;
    }

    public function getMigrations(): array
    {
        return [];
    }

    public function registerRoutes(Router $router): void
    {
        $this->routesRegistered = true;
    }

    public function uninstall(Container $container): void
    {
        $this->uninstalled = true;
    }

    public function purge(Container $container): void
    {
        $this->purged = true;
    }
}

final class PluginLifecycleManagerTest extends TestCase
{
    private Container $container;
    private PluginStateRegistry $stateRegistry;
    private PluginLifecycleManager $lifecycleManager;
    private PluginBootManager $bootManager;
    private PluginRouteRegistrar $routeRegistrar;
    private PluginInstaller $installer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->container = new Container();
        $this->stateRegistry = new PluginStateRegistry($this->container);
        $this->stateRegistry->reset();
        $this->lifecycleManager = new PluginLifecycleManager($this->stateRegistry);
        $this->bootManager = new PluginBootManager();
        $this->routeRegistrar = new PluginRouteRegistrar();
        $this->installer = new PluginInstaller($this->container, $this->lifecycleManager);
    }

    protected function tearDown(): void
    {
        $this->stateRegistry->reset();
        parent::tearDown();
    }

    public function testActivePluginBootsAndRegistersRoutes(): void
    {
        $plugin = new TestStubPlugin();
        $plugins = ['test-stub' => $plugin];

        $router = new Router($this->container);

        $this->bootManager->bootPlugins($plugins, $this->container, $this->stateRegistry);
        self::assertTrue($plugin->booted);

        $this->routeRegistrar->registerRoutes($router, $plugins, $this->stateRegistry);
        self::assertTrue($plugin->routesRegistered);
    }

    public function testDisabledPluginDoesNotBootAndDoesNotRegisterRoutes(): void
    {
        $plugin = new TestStubPlugin();
        $plugins = ['test-stub' => $plugin];

        $this->lifecycleManager->disablePlugin('test-stub', $plugin);
        self::assertTrue($this->lifecycleManager->isPluginDisabled('test-stub', $plugin));

        $router = new Router($this->container);

        $this->bootManager->bootPlugins($plugins, $this->container, $this->stateRegistry);
        self::assertFalse($plugin->booted);

        $this->routeRegistrar->registerRoutes($router, $plugins, $this->stateRegistry);
        self::assertFalse($plugin->routesRegistered);
    }

    public function testTogglePluginState(): void
    {
        $plugin = new TestStubPlugin();

        self::assertTrue($this->lifecycleManager->isAttached('test-stub', $plugin));

        $newState = $this->lifecycleManager->toggle('test-stub', $plugin);
        self::assertFalse($newState);
        self::assertFalse($this->lifecycleManager->isAttached('test-stub', $plugin));

        $newState = $this->lifecycleManager->toggle('test-stub', $plugin);
        self::assertTrue($newState);
        self::assertTrue($this->lifecycleManager->isAttached('test-stub', $plugin));
    }

    public function testUninstallPluginTriggersHooks(): void
    {
        $plugin = new TestStubPlugin();

        $this->installer->uninstall('test-stub', $plugin, false);
        self::assertTrue($plugin->uninstalled);
        self::assertFalse($plugin->purged);

        $plugin2 = new TestStubPlugin();
        $this->installer->uninstall('test-stub', $plugin2, true);
        self::assertTrue($plugin2->purged);
    }
}
