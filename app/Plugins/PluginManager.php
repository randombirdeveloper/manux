<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;
use App\Core\Features\FeatureAvailabilityInterface;
use App\Core\View\ViewRegistry;
use App\Database\Connection;
use App\Database\Migration;
use App\Http\Router;
use ReflectionClass;

class PluginManager implements FeatureAvailabilityInterface
{
    private static ?self $staticInstance = null;
    private Container $container;
    private Connection $connection;
    private PluginStateRegistry $stateRegistry;
    private PluginHookDispatcher $hookDispatcher;
    private array $loadedPlugins = [];
    private array $manifests = [];
    private CapabilityEnforcer $capabilityEnforcer;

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

    public function loadDisabledPlugins(): array { return $this->stateRegistry->loadDisabledPlugins(); }
    public function saveDisabledPlugins(array $disabled): void { $this->stateRegistry->saveDisabledPlugins($disabled); }
    public function getDisabledPlugins(): array { return $this->stateRegistry->getDisabledPlugins(); }
    public function isPluginDisabled(string $nameOrSlug): bool { return $this->stateRegistry->isPluginDisabled($nameOrSlug, $this->getPlugin($nameOrSlug)); }
    public function disablePlugin(string $nameOrSlug): bool { return $this->stateRegistry->disablePlugin($nameOrSlug, $this->getPlugin($nameOrSlug)); }
    public function enablePlugin(string $nameOrSlug): bool { return $this->stateRegistry->enablePlugin($nameOrSlug, $this->getPlugin($nameOrSlug)); }

    public function registerPlugin(PluginInterface $plugin): void
    {
        $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : $plugin->getName();
        $this->loadedPlugins[$slug] = $plugin;
        $plugin->register($this->container);
    }

    public function bootPlugins(): void
    {
        $this->stateRegistry->loadDisabledPlugins();
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface) {
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
                $name = $plugin->getName();
                if ($this->isPluginDisabled($slug) || $this->isPluginDisabled($name)) {
                    if (method_exists($plugin, 'detach')) {
                        $plugin->detach();
                    }
                    if ($slug !== '') {
                        ViewRegistry::getDefaultInstance()->unregisterPlugin($slug);
                    }
                } else {
                    $plugin->boot($this->container);
                }
            }
        }
    }

    public function getPlugins(): array { return $this->loadedPlugins; }
    public function getLoadedPlugins(): array { return $this->loadedPlugins; }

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

                if ($name === $nameOrSlug || $slug === $nameOrSlug || $key === $nameOrSlug
                    || $normalizedSlug === $normalizedSearch || $normalizedName === $normalizedSearch || $normalizedKey === $normalizedSearch) {
                    return $plugin;
                }
            }
        }
        return null;
    }

    public function attach(string $nameOrSlug): bool { return $this->enablePlugin($nameOrSlug); }
    public function attachPlugin(string $nameOrSlug): bool { return $this->attach($nameOrSlug); }
    public function detach(string $nameOrSlug): bool { return $this->disablePlugin($nameOrSlug); }
    public function detachPlugin(string $nameOrSlug): bool { return $this->detach($nameOrSlug); }

    public function uninstall(string $nameOrSlug, bool $purgeData = false): bool
    {
        $this->detach($nameOrSlug);
        $plugin = $this->getPlugin($nameOrSlug);
        if ($plugin instanceof PluginInterface) {
            if ($purgeData && method_exists($plugin, 'purge')) {
                $plugin->purge($this->container);
            } elseif (method_exists($plugin, 'uninstall')) {
                $plugin->uninstall($this->container);
            }
        }
        return true;
    }

    public function uninstallPlugin(string $nameOrSlug, bool $purgeData = false): bool
    {
        return $this->uninstall($nameOrSlug, $purgeData);
    }

    public function registerPluginRoutes(Router $router): void
    {
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface && method_exists($plugin, 'registerRoutes')) {
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
                $name = $plugin->getName();
                if ($this->isPluginDisabled($slug) || $this->isPluginDisabled($name)) {
                    continue;
                }
                $plugin->registerRoutes($router);
            }
        }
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
        if ($this->isAttached($nameOrSlug)) {
            $this->disablePlugin($nameOrSlug);
            return false;
        }

        $this->enablePlugin($nameOrSlug);
        return true;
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

    public function isFeatureActive(string $id): bool { return $this->isAttached($id); }
    public function isPluginActive(string $nameOrSlug): bool { return $this->isAttached($nameOrSlug); }

    public function isAttached(string $nameOrSlug): bool
    {
        if ($this->isPluginDisabled($nameOrSlug)) {
            return false;
        }

        $plugin = $this->getPlugin($nameOrSlug);
        if ($plugin === null) {
            return false;
        }

        $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
        $name = $plugin->getName();
        if ($this->isPluginDisabled($slug) || $this->isPluginDisabled($name)) {
            return false;
        }

        if (is_callable([$plugin, 'isAttached'])) {
            return (bool)$plugin->isAttached();
        }

        return true;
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
