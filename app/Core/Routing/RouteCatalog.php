<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Features\FeatureRegistry;
use App\Plugins\PluginManager;
use InvalidArgumentException;

final class RouteCatalog
{
    private static ?self $defaultInstance = null;

    private array $routes = [];

    private LocalizedPathResolver $pathResolver;

    private bool $loaded = false;

    public function __construct(?LocalizedPathResolver $pathResolver = null)
    {
        $this->pathResolver = $pathResolver ?? new LocalizedPathResolver();
    }

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
            self::$defaultInstance->ensureLoaded();
        }

        return self::$defaultInstance;
    }

    public static function setDefaultInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        $this->loadFromFeatures();
    }

    public function register(RouteDefinition $route): void
    {
        $name = $route->getName();
        if ($name === '') {
            throw new InvalidArgumentException("Route must have a non-empty name.");
        }

        if (isset($this->routes[$name])) {
            throw new InvalidArgumentException("Route with name '{$name}' is already registered.");
        }

        $this->routes[$name] = $route;
    }

    public function has(string $name): bool
    {
        $this->ensureLoaded();
        return isset($this->routes[$name]);
    }

    public function get(string $name): ?RouteDefinition
    {
        $this->ensureLoaded();
        return $this->routes[$name] ?? null;
    }

    public function all(): array
    {
        $this->ensureLoaded();
        return $this->routes;
    }

    public function forScope(RouteScope $scope): array
    {
        $this->ensureLoaded();
        return array_filter($this->routes, static fn(RouteDefinition $r): bool => $r->getScope() === $scope);
    }

    public function getActiveRoutes(): array
    {
        $this->ensureLoaded();
        return array_filter($this->routes, function (RouteDefinition $route): bool {
            $plugin = $route->getPlugin();
            if ($plugin !== null && $plugin !== '') {
                return PluginManager::isPluginAttached($plugin);
            }
            return true;
        });
    }

    public function resolveUrl(string $name, array $params = [], ?string $locale = null): string
    {
        $route = $this->get($name);
        if ($route === null) {
            $msg = function_exists('__') ? __('errors.route_not_found', ['name' => $name]) : "Route '{$name}' not found.";
            throw new \InvalidArgumentException($msg);
        }

        return $this->pathResolver->resolveUrl($route, $params, $locale);
    }

    public function getPathResolver(): LocalizedPathResolver
    {
        return $this->pathResolver;
    }

    public function toArray(): array
    {
        $this->ensureLoaded();
        $arr = [];
        foreach ($this->routes as $name => $def) {
            $arr[$name] = $def->toArray();
        }

        return $arr;
    }

    public function reset(): void
    {
        $this->routes = [];
        $this->loaded = false;
    }

    private function loadFromFeatures(): void
    {
        $registry = FeatureRegistry::getDefaultInstance();
        $manifests = $registry->getManifests();

        if (empty($manifests)) {
            $this->loadBootstrapManifests();
            $manifests = $registry->getManifests();
        }

        foreach ($manifests as $manifest) {
            $provider = $registry->getProvider($manifest->getId());
            foreach ($provider->routes() as $route) {
                if ($route instanceof RouteDefinition) {
                    $this->register($route);
                } elseif (is_array($route)) {
                    $this->register(RouteDefinition::fromArray($route));
                }
            }
        }
    }

    private function loadBootstrapManifests(): void
    {
        $registry = FeatureRegistry::getDefaultInstance();
        $modulesConfigFile = dirname(__DIR__, 3) . '/config/modules.php';
        if (file_exists($modulesConfigFile)) {
            $providers = require $modulesConfigFile;
            if (is_array($providers)) {
                foreach ($providers as $providerClass) {
                    if (is_string($providerClass) && class_exists($providerClass) && method_exists($providerClass, 'manifest')) {
                        $manifest = $providerClass::manifest();
                        if ($manifest instanceof \App\Core\Features\FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                            $registry->registerManifest($manifest);
                        }
                    }
                }
            }
        }

        $pluginManifests = glob(dirname(__DIR__, 3) . '/app/Plugins/*/manifest.php') ?: [];
        foreach ($pluginManifests as $manifestFile) {
            $manifest = require $manifestFile;
            if ($manifest instanceof \App\Core\Features\FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                $registry->registerManifest($manifest);
            }
        }
    }
}
