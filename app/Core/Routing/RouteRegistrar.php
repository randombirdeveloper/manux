<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\ApiPermissionMiddleware;
use App\Http\Middlewares\RoutePermissionMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Router;
use App\Plugins\PluginManager;

final class RouteRegistrar
{
    private Router $router;
    private RouteCatalog $catalog;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        Router $router,
        ?RouteCatalog $catalog = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->router = $router;
        $this->catalog = $catalog ?? RouteCatalog::getDefaultInstance();
        $this->authorization = $authorization;
    }

    public function registerWebRoutes(): void
    {
        $webRoutes = $this->catalog->forScope(RouteScope::WEB);
        $pathResolver = $this->catalog->getPathResolver();

        foreach ($webRoutes as $route) {
            $plugin = $route->getPlugin();
            if ($plugin !== null && $plugin !== '' && !PluginManager::isPluginAttached($plugin)) {
                continue;
            }

            $middlewares = $route->getMiddlewares();
            $permission = $route->getPermission();
            if ($permission !== null && $permission !== '') {
                $middlewares = array_merge([new RoutePermissionMiddleware($permission)], $middlewares);
            }

            $paths = $pathResolver->resolveRegistrationPaths($route);
            $callback = $route->getCallback();
            $name = $route->getName();

            foreach ($route->getMethods() as $method) {
                $registrationMethod = strtolower((string)$method);
                if (method_exists($this->router, $registrationMethod)) {
                    foreach ($paths as $path) {
                        $this->router->{$registrationMethod}($path, $callback, $middlewares);
                    }
                }
            }
        }
    }

    public function registerApiRoutes(): void
    {
        $apiRoutes = $this->catalog->forScope(RouteScope::API);

        foreach ($apiRoutes as $route) {
            $plugin = $route->getPlugin();
            if ($plugin !== null && $plugin !== '' && !PluginManager::isPluginAttached($plugin)) {
                continue;
            }

            $middlewares = [];
            if ($route->isAuthenticated()) {
                $middlewares[] = ApiAuthMiddleware::class;
            }
            foreach ($route->getMiddlewares() as $middleware) {
                if (!in_array($middleware, $middlewares, true)) {
                    $middlewares[] = $middleware;
                }
            }
            $middlewares[] = TenantContextMiddleware::class;
            $permission = $route->getPermission();
            if ($permission !== null && $permission !== '') {
                $auth = $this->authorization;
                if ($auth === null && function_exists('app') && app()->has(PrincipalAuthorizationInterface::class)) {
                    $auth = app(PrincipalAuthorizationInterface::class);
                }
                if ($auth !== null) {
                    $middlewares[] = new ApiPermissionMiddleware($permission, $auth);
                } else {
                    $middlewares[] = ApiPermissionMiddleware::class;
                }
            }

            $path = $route->getPath() ?? '';
            if ($path === '') {
                continue;
            }

            $callback = $route->getCallback();

            foreach ($route->getMethods() as $method) {
                $registrationMethod = strtolower((string)$method);
                if (method_exists($this->router, $registrationMethod)) {
                    $this->router->{$registrationMethod}($path, $callback, $middlewares);
                }
            }
        }
    }
}
