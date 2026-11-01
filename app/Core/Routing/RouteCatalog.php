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

    private bool $hasExtensionSources = false;

    private bool $featuresLoaded = false;

    public function __construct(?LocalizedPathResolver $pathResolver = null)
    {
        $this->pathResolver = $pathResolver ?? new LocalizedPathResolver();
    }

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
        }

        return self::$defaultInstance;
    }

    public static function setDefaultInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public static function fromRegistry(array $registry = []): self
    {
        if ($registry === []) {
            return self::getDefaultInstance();
        }

        $catalog = new self();
        $catalog->loaded = true;
        $catalog->featuresLoaded = true;
        foreach ($registry as $name => $routeData) {
            if (is_array($routeData)) {
                $routeData['name'] ??= (string)$name;
                $catalog->register(RouteDefinition::fromArray($routeData));
            }
        }

        return $catalog;
    }

    public function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        if ($this->hasExtensionSources && isset($this->routes['forum.index'])) {
            return;
        }

        $cachePath = self::getCachePath();
        if (file_exists($cachePath)) {
            $data = \App\Core\ConfigLoader::loadFile($cachePath);
            if (is_array($data)) {
                foreach ($data as $name => $routeData) {
                    if (is_array($routeData)) {
                        $this->routes[$name] = RouteDefinition::fromArray($routeData);
                    }
                }
                $this->featuresLoaded = true;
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

    public function registerExtensionRoute(RouteDefinition $route): void
    {
        $this->hasExtensionSources = true;
        $name = $route->getName();
        if ($name !== '') {
            $this->routes[$name] = $route;
        }
    }

    public function unregisterExtensionRoute(string $name): void
    {
        if ($name !== '') {
            unset($this->routes[$name]);
        }
    }

    public function registerAlias(string $alias, string $targetRouteName): void
    {
        $this->aliases[$alias] = $targetRouteName;
    }

    public function resolveAlias(string $name): string
    {
        return $this->aliases[$name] ?? $name;
    }

    public function markExtensionManaged(): void
    {
        $this->hasExtensionSources = true;
    }

    private function ensureAllLoaded(): void
    {
        $this->ensureLoaded();
        if (!$this->hasExtensionSources && !$this->featuresLoaded) {
            $this->loadFromFeatures();
        }
    }

    public function has(string $name): bool
    {
        return $this->get($name) !== null;
    }

    public function get(string $name): ?RouteDefinition
    {
        $this->ensureLoaded();
        $target = $this->resolveAlias($name);
        if (!isset($this->routes[$target]) && !$this->hasExtensionSources && !$this->featuresLoaded) {
            $this->loadFromFeatures();
        }
        return $this->routes[$target] ?? null;
    }

    public function all(): array
    {
        $this->ensureAllLoaded();
        return $this->routes;
    }

    public function forScope(RouteScope $scope): array
    {
        $this->ensureAllLoaded();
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
        $this->ensureAllLoaded();
        return array_filter($this->routes, function (RouteDefinition $route): bool {
            $plugin = $route->getPlugin();
            return ($plugin === null || $plugin === '') || $this->isPluginActive($plugin);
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
        $this->ensureAllLoaded();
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
        $this->hasExtensionSources = false;
        $this->featuresLoaded = false;
        $this->pathResolver = new LocalizedPathResolver();
    }

    public function loadFromFeatures(string $onlyExtension = ''): void
    {
        if ($onlyExtension === '') {
            $this->featuresLoaded = true;
        }
        $registry = FeatureRegistry::getDefaultInstance();
        $ids = $onlyExtension !== '' ? ($registry->hasManifest($onlyExtension) ? [$onlyExtension] : []) : array_map(static fn ($m) => $m->getId(), $registry->getManifests());

        foreach ($ids as $id) {
            $provider = $registry->getProvider($id);
            if ($provider instanceof \Framework\Contracts\Extension\RouteContributorInterface || method_exists($provider, 'routes')) {
                foreach ($provider->routes() as $route) {
                    $def = $route instanceof RouteDefinition ? $route : (is_array($route) ? RouteDefinition::fromArray($route) : null);
                    if ($def !== null && !isset($this->routes[$def->getName()])) {
                        $this->register($def);
                    }
                }
            }
        }
    }
}
