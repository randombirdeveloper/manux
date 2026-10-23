<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Features\FeatureAvailabilityInterface;
use App\Core\Features\FeatureRegistry;
use InvalidArgumentException;

final class RouteCatalog
{
    private static ?self $defaultInstance = null;

    private array $routes = [];

    private array $aliases = [
        'admin.path' => 'admin.dashboard',
        'admin.home' => 'admin.dashboard',
        'admin' => 'admin.dashboard',
        'home' => 'forum.index',
        'login.path' => 'login',
    ];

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

        $cachePath = self::getCachePath();
        if (file_exists($cachePath)) {
            $data = \App\Core\ConfigLoader::loadFile($cachePath);
            if (is_array($data)) {
                foreach ($data as $name => $routeData) {
                    if (is_array($routeData)) {
                        $this->routes[$name] = RouteDefinition::fromArray($routeData);
                    }
                }
                return;
            }
        }

        $this->loadFromFeatures();
    }

    public static function getCachePath(): string
    {
        return \App\Core\Path::storage('framework/cache/routes.cache.php');
    }

    public function compileCache(?string $cachePath = null): int
    {
        $this->ensureLoaded();
        $path = $cachePath ?? self::getCachePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $data = $this->toArray();
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($path, $content, LOCK_EX);

        return count($data);
    }

    public static function clearCache(?string $cachePath = null): bool
    {
        $path = $cachePath ?? self::getCachePath();
        if (file_exists($path)) {
            return unlink($path);
        }

        return false;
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

    public function registerAlias(string $alias, string $targetRouteName): void
    {
        $this->aliases[$alias] = $targetRouteName;
    }

    public function resolveAlias(string $name): string
    {
        return $this->aliases[$name] ?? $name;
    }

    public function has(string $name): bool
    {
        $this->ensureLoaded();
        $target = $this->resolveAlias($name);
        return isset($this->routes[$target]);
    }

    public function get(string $name): ?RouteDefinition
    {
        $this->ensureLoaded();
        $target = $this->resolveAlias($name);
        return $this->routes[$target] ?? null;
    }

    public function all(): array
    {
        $this->ensureLoaded();
        return $this->routes;
    }

    public function forScope(RouteScope $scope): array
    {
        $this->ensureLoaded();
        return array_filter($this->routes, static fn (RouteDefinition $r): bool => $r->getScope() === $scope);
    }

    public function isPluginActive(string $plugin): bool
    {
        $container = \App\Core\Container::getInstance();
        if ($container !== null && $container->has(FeatureAvailabilityInterface::class)) {
            return $container->get(FeatureAvailabilityInterface::class)->isFeatureActive($plugin);
        }

        return true;
    }

    public function getActiveRoutes(): array
    {
        $this->ensureLoaded();
        return array_filter($this->routes, function (RouteDefinition $route): bool {
            $plugin = $route->getPlugin();
            if ($plugin !== null && $plugin !== '') {
                return $this->isPluginActive($plugin);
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

    public function setPathResolver(LocalizedPathResolver $pathResolver): void
    {
        $this->pathResolver = $pathResolver;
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
        $this->aliases = [
            'admin.path' => 'admin.dashboard',
            'admin.home' => 'admin.dashboard',
            'admin' => 'admin.dashboard',
            'home' => 'forum.index',
            'login.path' => 'login',
        ];
        $this->loaded = false;
        $this->pathResolver = new LocalizedPathResolver();
    }

    private function loadFromFeatures(): void
    {
        $registry = FeatureRegistry::getDefaultInstance();
        $manifests = $registry->getManifests();

        foreach ($manifests as $manifest) {
            $provider = $registry->getProvider($manifest->getId());
            if ($provider instanceof \Framework\Contracts\Extension\RouteContributorInterface || method_exists($provider, 'routes')) {
                foreach ($provider->routes() as $route) {
                    if ($route instanceof RouteDefinition) {
                        $this->register($route);
                    } elseif (is_array($route)) {
                        $this->register(RouteDefinition::fromArray($route));
                    }
                }
            }
        }
    }
}
