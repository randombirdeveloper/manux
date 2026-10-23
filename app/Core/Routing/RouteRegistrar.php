<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Features\FeatureAvailabilityInterface;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\ApiPermissionMiddleware;
use App\Http\Middlewares\RoutePermissionMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Router;

final class RouteRegistrar
{
    private Router $router;
    private RouteCatalog $catalog;
    private ?PrincipalAuthorizationInterface $authorization;
    private ?FeatureAvailabilityInterface $featureAvailability;

    public function __construct(
        Router $router,
        ?RouteCatalog $catalog = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?FeatureAvailabilityInterface $featureAvailability = null
    ) {
        $this->router = $router;
        $this->catalog = $catalog ?? RouteCatalog::getDefaultInstance();
        $this->authorization = $authorization;
        $this->featureAvailability = $featureAvailability;
    }

    public function registerWebRoutes(): void
    {
        $webRoutes = $this->catalog->forScope(RouteScope::WEB);
        $pathResolver = $this->catalog->getPathResolver();

        foreach ($webRoutes as $route) {
            $plugin = $route->getPlugin();
            if ($plugin !== null && $plugin !== '' && !$this->isFeatureActive($plugin)) {
                continue;
            }

            $middlewares = $this->resolveWebMiddlewares($route->getMiddlewares());
            $permission = $route->getPermission();
            if ($permission !== null && $permission !== '') {
                $middlewares = array_merge(
                    [new RoutePermissionMiddleware($permission)],
                    $middlewares,
                    [new \App\Http\Middlewares\WebPermissionEnforcerMiddleware()]
                );
            }

            $paths = $pathResolver->resolveRegistrationPaths($route);
            $callback = $route->getCallback();
            $name = $route->getName();
            $metadata = ['navigation' => $route->getNavigation()];

            foreach ($route->getMethods() as $method) {
                $registrationMethod = strtolower((string)$method);
                if (method_exists($this->router, $registrationMethod)) {
                    foreach ($paths as $path) {
                        $this->router->{$registrationMethod}($path, $callback, $middlewares, $name, $metadata);
                    }
                }
            }
        }
    }

    private function resolveWebMiddlewares(array $middlewares): array
    {
        $resolved = [];
        foreach ($middlewares as $middleware) {
            if (is_string($middleware) && str_contains($middleware, ':')) {
                [$className, $parameter] = explode(':', $middleware, 2);
                if (class_exists($className)) {
                    $resolved[] = new $className($parameter);
                    continue;
                }
            }
            if (is_string($middleware) && class_exists($middleware)) {
                $ref = new \ReflectionClass($middleware);
                $constructor = $ref->getConstructor();
                if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
                    $resolved[] = new $middleware();
                    continue;
                }
                $container = \App\Core\Container::getInstance();
                $auth = $this->authorization ?? ($container !== null && $container->has(PrincipalAuthorizationInterface::class) ? $container->get(PrincipalAuthorizationInterface::class) : null);
                if ($auth !== null && $constructor->getNumberOfRequiredParameters() === 1) {
                    $firstParam = $constructor->getParameters()[0];
                    $type = $firstParam->getType();
                    if ($type instanceof \ReflectionNamedType && is_a($auth, $type->getName())) {
                        $resolved[] = new $middleware($auth);
                        continue;
                    }
                }
            }
            $resolved[] = $middleware;
        }
        return $resolved;
    }

    private function isFeatureActive(string $feature): bool
    {
        if ($this->featureAvailability !== null) {
            return $this->featureAvailability->isFeatureActive($feature);
        }

        $container = \App\Core\Container::getInstance();
        if ($container !== null && $container->has(FeatureAvailabilityInterface::class)) {
            return $container->get(FeatureAvailabilityInterface::class)->isFeatureActive($feature);
        }

        return true;
    }

    public function registerApiRoutes(): void
    {
        $apiRoutes = $this->catalog->forScope(RouteScope::API);

        foreach ($apiRoutes as $route) {
            $plugin = $route->getPlugin();
            if ($plugin !== null && $plugin !== '' && !$this->isFeatureActive($plugin)) {
                continue;
            }

            $middlewares = [];
            $publicMutations = [
                '/api/v1/auth/register',
                '/api/v1/auth/login',
                '/api/v1/auth/forgot-password',
                '/api/v1/auth/reset-password',
                '/api/v1/auth/guest-nickname',
                '/api/v1/telemetry/web-vitals',
                '/api/v1/feed/events',
                '/api/v1/newsletter/subscribe',
                '/api/v1/newsletter/unsubscribe',
            ];
            $path = $route->getPath() ?? '';
            $isMutation = false;
            foreach ($route->getMethods() as $m) {
                if (in_array(strtoupper((string)$m), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    $isMutation = true;
                    break;
                }
            }
            $isPublicMutation = $isMutation && in_array($path, $publicMutations, true);

            if ($route->isAuthenticated() || ($isMutation && !$isPublicMutation)) {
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
                $container = \App\Core\Container::getInstance();
                if ($auth === null && $container !== null && $container->has(PrincipalAuthorizationInterface::class)) {
                    $auth = $container->get(PrincipalAuthorizationInterface::class);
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
            $name = $route->getName();
            $metadata = ['navigation' => $route->getNavigation()];

            foreach ($route->getMethods() as $method) {
                $registrationMethod = strtolower((string)$method);
                if (method_exists($this->router, $registrationMethod)) {
                    $this->router->{$registrationMethod}($path, $callback, $middlewares, $name, $metadata);
                }
            }
        }
    }
}
