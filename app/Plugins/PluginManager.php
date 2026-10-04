<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;
use App\Core\Features\FeatureAvailabilityInterface;
use App\Database\Connection;
use App\Http\Router;
use App\Plugins\Installation\PluginInstaller;
use App\Plugins\Lifecycle\PluginBootManager;
use App\Plugins\Lifecycle\PluginLifecycleManager;
use App\Plugins\Routing\PluginRouteRegistrar;
use ReflectionClass;

class PluginManager implements FeatureAvailabilityInterface
{
    private static ?self $staticInstance = null;
    private Container $container;
    private Connection $connection;
    private PluginStateRegistry $stateRegistry;
    private PluginHookDispatcher $hookDispatcher;
    private CapabilityEnforcer $capabilityEnforcer;
    private PluginLifecycleManager $lifecycleManager;
    private PluginBootManager $bootManager;
    private PluginRouteRegistrar $routeRegistrar;
    private PluginInstaller $installer;
    private array $loadedPlugins = [];
    private array $manifests = [];

    public static function getStaticInstance(): ?self
    {
        return self::$staticInstance;
    }

    public static function setStaticInstance(?self $instance): void
    {
        self::$staticInstance = $instance;
    }

    public function __construct(?Container $container = null, ?Connection $connection = null)
    {
        $this->container = $container ?? (function_exists('app') ? app() : new Container());
        $this->connection = $connection ?? ($this->container->has(Connection::class) ? $this->container->get(Connection::class) : new Connection());
        $this->stateRegistry = new PluginStateRegistry($this->container);
        $this->hookDispatcher = new PluginHookDispatcher();
        $this->capabilityEnforcer = new CapabilityEnforcer();
        $this->lifecycleManager = new PluginLifecycleManager($this->stateRegistry);
        $this->bootManager = new PluginBootManager();
        $this->routeRegistrar = new PluginRouteRegistrar();
        $this->installer = new PluginInstaller($this->container, $this->lifecycleManager);
        self::$staticInstance = $this;
    }

    public function getCapabilityEnforcer(): CapabilityEnforcer
    {
        return $this->capabilityEnforcer;
    }

    public function registerManifest(PluginManifest $manifest): void
    {
        $this->manifests[$manifest->getId()] = $manifest;
    }

    public function getManifest(string $nameOrSlug): ?PluginManifest
    {
        if (isset($this->manifests[$nameOrSlug])) {
            return $this->manifests[$nameOrSlug];
        }

        $plugin = $this->getPlugin($nameOrSlug);
        if ($plugin !== null) {
            $ref = new ReflectionClass($plugin);
            $dir = dirname((string)$ref->getFileName());
            $manifestPath = $dir . '/extension.json';
            if (file_exists($manifestPath)) {
                $manifest = PluginManifest::fromFile($manifestPath);
                $this->manifests[$nameOrSlug] = $manifest;
                $this->manifests[$manifest->getId()] = $manifest;
                return $manifest;
            }
        }

        return null;
    }

    public function loadDisabledPlugins(): array
    {
        return $this->stateRegistry->loadDisabledPlugins();
    }

    public function saveDisabledPlugins(array $disabled): void
    {
        $this->stateRegistry->saveDisabledPlugins($disabled);
    }

    public function getDisabledPlugins(): array
    {
        return $this->stateRegistry->getDisabledPlugins();
    }

    public function isPluginDisabled(string $nameOrSlug): bool
    {
        return $this->lifecycleManager->isPluginDisabled($nameOrSlug, $this->getPlugin($nameOrSlug));
    }

    public function disablePlugin(string $nameOrSlug): bool
    {
        return $this->lifecycleManager->disablePlugin($nameOrSlug, $this->getPlugin($nameOrSlug));
    }

    public function enablePlugin(string $nameOrSlug): bool
    {
        return $this->lifecycleManager->enablePlugin($nameOrSlug, $this->getPlugin($nameOrSlug));
    }

    public function registerPlugin(PluginInterface $plugin): void
    {
        $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : $plugin->getName();
        $this->loadedPlugins[$slug] = $plugin;
        $plugin->register($this->container);
    }

    public function bootPlugins(): void
    {
        $this->bootManager->bootPlugins($this->loadedPlugins, $this->container, $this->stateRegistry);
    }

    public function getPlugins(): array
    {
        return $this->loadedPlugins;
    }

    public function getLoadedPlugins(): array
    {
        return $this->loadedPlugins;
    }

    public function getPlugin(string $nameOrSlug): ?PluginInterface
    {
        $normalizedSearch = str_replace(['_', '-'], '', strtolower($nameOrSlug));
        foreach ($this->loadedPlugins as $key => $plugin) {
            if ($plugin instanceof PluginInterface) {
                $name = $plugin->getName();
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
                $normalizedSlug = str_replace(['_', '-'], '', strtolower($slug));
                $normalizedName = str_replace(['_', '-'], '', strtolower($name));
                $normalizedKey = str_replace(['_', '-'], '', strtolower((string)$key));

                if (
                    $name === $nameOrSlug || $slug === $nameOrSlug || $key === $nameOrSlug
                    || $normalizedSlug === $normalizedSearch || $normalizedName === $normalizedSearch || $normalizedKey === $normalizedSearch
                ) {
                    return $plugin;
                }
            }
        }
        return null;
    }

    public function attach(string $nameOrSlug): bool
    {
        return $this->enablePlugin($nameOrSlug);
    }

    public function attachPlugin(string $nameOrSlug): bool
    {
        return $this->attach($nameOrSlug);
    }

    public function detach(string $nameOrSlug): bool
    {
        return $this->disablePlugin($nameOrSlug);
    }

    public function detachPlugin(string $nameOrSlug): bool
    {
        return $this->detach($nameOrSlug);
    }

    public function uninstall(string $nameOrSlug, bool $purgeData = false): bool
    {
        return $this->installer->uninstall($nameOrSlug, $this->getPlugin($nameOrSlug), $purgeData);
    }

    public function uninstallPlugin(string $nameOrSlug, bool $purgeData = false): bool
    {
        return $this->uninstall($nameOrSlug, $purgeData);
    }

    public function registerPluginRoutes(Router $router): void
    {
        $this->routeRegistrar->registerRoutes($router, $this->loadedPlugins, $this->stateRegistry);
    }

    public function reset(): void
    {
        $this->stateRegistry->reset();
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface && method_exists($plugin, 'attach')) {
                $plugin->attach();
            }
        }
        $this->loadPlugins();
        $this->bootPlugins();
    }

    public function toggle(string $nameOrSlug): bool
    {
        return $this->lifecycleManager->toggle($nameOrSlug, $this->getPlugin($nameOrSlug));
    }

    public function init(): void
    {
        $this->loadPlugins();
        $this->bootPlugins();
    }

    public function loadPlugins(): void
    {
        if (empty($this->loadedPlugins)) {
            $classes = PluginDiscoverer::getInstance()->discoverPluginClasses();
            foreach ($classes as $class) {
                if (class_exists($class) && is_subclass_of($class, PluginInterface::class)) {
                    $ref = new ReflectionClass($class);
                    if ($ref->isInstantiable()) {
                        $this->registerPlugin(new $class());
                    }
                }
            }
        }
    }

    public function isFeatureActive(string $id): bool
    {
        return $this->isAttached($id);
    }

    public function isPluginActive(string $nameOrSlug): bool
    {
        return $this->isAttached($nameOrSlug);
    }

    public function isAttached(string $nameOrSlug): bool
    {
        return $this->lifecycleManager->isAttached($nameOrSlug, $this->getPlugin($nameOrSlug));
    }

    public static function isPluginAttached(string $nameOrSlug): bool
    {
        if (function_exists('app') && app()->has(self::class)) {
            return app(self::class)->isAttached($nameOrSlug);
        }

        if (self::$staticInstance !== null) {
            return self::$staticInstance->isAttached($nameOrSlug);
        }

        return false;
    }

    public function addAction(string $tag, callable $callback, int $priority = 10): void
    {
        $this->hookDispatcher->addAction($tag, $callback, $priority);
    }

    public function doAction(string $tag, mixed ...$args): void
    {
        $this->hookDispatcher->doAction($tag, ...$args);
    }

    public function addFilter(string $tag, callable $callback, int $priority = 10): void
    {
        $this->hookDispatcher->addFilter($tag, $callback, $priority);
    }

    public function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        return $this->hookDispatcher->applyFilters($tag, $value, ...$args);
    }
}
