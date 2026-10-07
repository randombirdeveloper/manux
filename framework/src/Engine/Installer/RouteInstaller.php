<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\RouteContribution;
use Framework\Contracts\RouterInterface;
use InvalidArgumentException;

final class RouteInstaller implements ContributionInstallerInterface
{
    private RouterInterface $router;
    private array $installedRoutes = [];
    private array $registeredEndpoints = [];
    private array $registeredNames = [];

    public function __construct(RouterInterface $router)
    {
        $this->router = $router;
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $route) {
            if ($route instanceof RouteContribution) {
                $path = $route->getPath();
                $handler = $route->getHandler();
                $middlewares = $route->getMiddlewares();
                $name = $route->getName();
                $metadata = array_merge($route->getLocalizedMetadata(), [
                    'owner' => $route->getOwner() !== '' ? $route->getOwner() : $extensionId,
                    'scope' => $route->getScope(),
                    'authentication' => $route->getAuthentication(),
                    'permission' => $route->getPermission(),
                    'tenant' => $route->getTenant(),
                    'csrf' => $route->getCsrf(),
                    'rateLimitProfile' => $route->getRateLimitProfile(),
                    'cacheProfile' => $route->getCacheProfile(),
                    'seoProfile' => $route->getSeoProfile(),
                    'assetHandles' => $route->getAssetHandles(),
                    'navigation' => $route->getNavigation(),
                ]);

                if ($name !== null && $name !== '') {
                    if (isset($this->registeredNames[$name]) && $this->registeredNames[$name] !== $extensionId) {
                        throw new InvalidArgumentException("Route name collision detected: '{$name}' is already registered by '{$this->registeredNames[$name]}'");
                    }
                    $this->registeredNames[$name] = $extensionId;
                }

                foreach ($route->getMethods() as $m) {
                    $method = strtoupper((string)$m);
                    $endpointKey = "{$method}:{$path}";
                    if (isset($this->registeredEndpoints[$endpointKey]) && $this->registeredEndpoints[$endpointKey] !== $extensionId) {
                        throw new InvalidArgumentException("Route endpoint collision detected: '{$endpointKey}' is already registered by '{$this->registeredEndpoints[$endpointKey]}'");
                    }
                    $this->registeredEndpoints[$endpointKey] = $extensionId;

                    $this->router->addRoute($method, $path, $handler, $middlewares, $name, $metadata);
                    $this->installedRoutes[$extensionId][] = [
                        'method' => $method,
                        'path' => $path,
                        'name' => $name,
                    ];
                }
            } elseif (is_object($route) && method_exists($route, 'getMethods')) {
                $path = method_exists($route, 'getPath') ? (string)$route->getPath() : (method_exists($route, 'getHref') ? (string)$route->getHref() : '');
                $handler = method_exists($route, 'getCallback') ? $route->getCallback() : (method_exists($route, 'getHandler') ? $route->getHandler() : null);
                $methods = (array)$route->getMethods();
                $middlewares = method_exists($route, 'getMiddlewares') ? (array)$route->getMiddlewares() : [];
                $name = method_exists($route, 'getName') ? (string)$route->getName() : null;
                $metadata = method_exists($route, 'getNavigation') ? ['navigation' => $route->getNavigation()] : [];

                if ($name !== null && $name !== '') {
                    $this->registeredNames[$name] = $extensionId;
                }

                foreach ($methods as $m) {
                    $method = strtoupper((string)$m);
                    $endpointKey = "{$method}:{$path}";
                    $this->registeredEndpoints[$endpointKey] = $extensionId;

                    $this->router->addRoute($method, $path, $handler, $middlewares, $name, $metadata);
                    $this->installedRoutes[$extensionId][] = [
                        'method' => $method,
                        'path' => $path,
                        'name' => $name,
                    ];
                }
            } elseif (is_array($route) && isset($route['path'], $route['handler'])) {
                $path = (string)$route['path'];
                $handler = $route['handler'];
                $methods = isset($route['methods']) ? (array)$route['methods'] : [strtoupper((string)($route['method'] ?? 'GET'))];
                $middlewares = (array)($route['middlewares'] ?? []);
                $name = isset($route['name']) ? (string)$route['name'] : null;
                $metadata = (array)($route['metadata'] ?? []);

                if ($name !== null && $name !== '') {
                    $this->registeredNames[$name] = $extensionId;
                }

                foreach ($methods as $m) {
                    $method = strtoupper((string)$m);
                    $endpointKey = "{$method}:{$path}";
                    $this->registeredEndpoints[$endpointKey] = $extensionId;

                    $this->router->addRoute($method, $path, $handler, $middlewares, $name, $metadata);
                    $this->installedRoutes[$extensionId][] = [
                        'method' => $method,
                        'path' => $path,
                        'name' => $name,
                    ];
                }
            }
        }
    }

    public function uninstall(string $extensionId): void
    {
        if (isset($this->installedRoutes[$extensionId])) {
            foreach ($this->installedRoutes[$extensionId] as $installed) {
                $this->router->removeRoute($installed['method'], $installed['path']);
                unset($this->registeredEndpoints["{$installed['method']}:{$installed['path']}"]);
                if (!empty($installed['name'])) {
                    unset($this->registeredNames[$installed['name']]);
                }
            }
            unset($this->installedRoutes[$extensionId]);
        }
    }

    public function getInstalledRoutes(): array
    {
        return $this->installedRoutes;
    }
}
