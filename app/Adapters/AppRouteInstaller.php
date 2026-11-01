<?php

declare(strict_types=1);

namespace App\Adapters;

use App\Adapters\Routing\LocalizedRouteExpander;
use App\Adapters\Routing\RouteCollisionDetector;
use App\Adapters\Routing\RouteContributionMapper;
use App\Adapters\Routing\RoutePolicyCompiler;
use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\RouterInterface;

final class AppRouteInstaller implements ContributionInstallerInterface
{
    private RouterInterface $router;
    private RouteContributionMapper $mapper;
    private LocalizedRouteExpander $expander;
    private RouteCollisionDetector $collisionDetector;
    private RoutePolicyCompiler $policyCompiler;
    private array $installedRoutes = [];

    public function __construct(
        RouterInterface $router,
        ?RouteContributionMapper $mapper = null,
        ?LocalizedRouteExpander $expander = null,
        ?RouteCollisionDetector $collisionDetector = null,
        ?RoutePolicyCompiler $policyCompiler = null
    ) {
        $this->router = $router;
        $this->mapper = $mapper ?? new RouteContributionMapper();
        $this->expander = $expander ?? new LocalizedRouteExpander();
        $this->collisionDetector = $collisionDetector ?? new RouteCollisionDetector();
        $this->policyCompiler = $policyCompiler ?? new RoutePolicyCompiler();
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $item) {
            if (!is_object($item)) {
                continue;
            }

            $mapped = $this->mapper->map($item, $extensionId);
            if (empty($mapped)) {
                continue;
            }

            $expandedList = $this->expander->expand($mapped);
            foreach ($expandedList as $route) {
                $owner = (string)($route['owner'] ?? $extensionId);
                $path = (string)($route['path'] ?? '');
                $handler = $route['handler'] ?? null;
                $name = isset($route['name']) ? (string)$route['name'] : null;
                $explicitMiddlewares = (array)($route['explicitMiddlewares'] ?? []);
                $metadata = (array)($route['metadata'] ?? []);
                $methods = (array)($route['methods'] ?? ['GET']);

                $compiledMiddlewares = $this->policyCompiler->compile($metadata, $explicitMiddlewares);

                foreach ($methods as $m) {
                    $method = strtoupper((string)$m);
                    $this->collisionDetector->assertNoCollision($owner, $name, $method, $path);
                    $this->router->addRoute($method, $path, $handler, $compiledMiddlewares, $name, $metadata);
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
        $routes = $this->installedRoutes[$extensionId] ?? [];
        $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
        foreach ($routes as $route) {
            $method = (string)($route['method'] ?? '');
            $path = (string)($route['path'] ?? '');
            $name = isset($route['name']) ? (string)$route['name'] : '';
            if ($method !== '' && $path !== '') {
                $this->router->removeRoute($method, $path);
            }
            if ($name !== '') {
                $catalog->unregisterExtensionRoute($name);
            }
        }
        $this->collisionDetector->removeByOwner($extensionId);
        unset($this->installedRoutes[$extensionId]);
    }

    public function getInstalledRoutes(): array
    {
        return $this->installedRoutes;
    }
}
