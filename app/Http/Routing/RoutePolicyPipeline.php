<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RbacEngine;
use App\Core\Container;
use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\ApiPermissionMiddleware;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\ModerationAuthMiddleware;
use App\Http\Middlewares\PermissionMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Middlewares\WebAuthMiddleware;
use App\Http\Middlewares\WebPermissionEnforcerMiddleware;
use App\Http\Pipeline;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class RoutePolicyPipeline
{
    private const ALIASES = [
        'csrf' => CsrfMiddleware::class,
        'api.auth' => ApiAuthMiddleware::class,
        'auth' => WebAuthMiddleware::class,
        'AuthMiddleware' => WebAuthMiddleware::class,
        'App\\Http\\Middlewares\\AuthMiddleware' => WebAuthMiddleware::class,
        'guest' => WebAuthMiddleware::class,
        'admin' => AdminAuthMiddleware::class,
        'moderator' => ModerationAuthMiddleware::class,
        'rate_limit' => RateLimiterMiddleware::class,
        'rate_limit.auth' => RateLimiterMiddleware::class,
        'rate_limit.api' => RateLimiterMiddleware::class,
        'rate_limit.search' => RateLimiterMiddleware::class,
        'tenant.require' => TenantContextMiddleware::class,
        'permission' => PermissionMiddleware::class,
        'web.permission' => WebPermissionEnforcerMiddleware::class,
        'api.permission' => ApiPermissionMiddleware::class,
    ];

    private Container $container;
    private RouteHandlerInvoker $handlerInvoker;

    public function __construct(Container $container, RouteHandlerInvoker $handlerInvoker)
    {
        $this->container = $container;
        $this->handlerInvoker = $handlerInvoker;
    }

    public function dispatch(array $route, ServerRequestInterface $request): ResponseInterface
    {
        $middlewares = (array)($route['middlewares'] ?? []);
        $handler = $route['handler'];

        if (empty($middlewares)) {
            return $this->handlerInvoker->invoke($handler, $request);
        }

        $pipeline = new Pipeline();
        foreach ($middlewares as $mw) {
            $instance = $this->resolveMiddleware($mw);
            if (!$instance instanceof MiddlewareInterface) {
                $mwName = is_string($mw) ? $mw : (is_object($mw) ? get_class($mw) : gettype($mw));
                throw new RuntimeException("Cannot resolve route middleware: '{$mwName}'. Security fail-closed enforcement halted execution.");
            }
            $pipeline->pipe($instance);
        }

        $pipeline->setFallbackHandler(new class ($this->handlerInvoker, $handler) implements RequestHandlerInterface {
            public function __construct(
                private readonly RouteHandlerInvoker $invoker,
                private readonly mixed $handler
            ) {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->invoker->invoke($this->handler, $request);
            }
        });

        return $pipeline->handle($request);
    }

    public function resolveMiddleware(mixed $mw): ?MiddlewareInterface
    {
        if ($mw instanceof MiddlewareInterface) {
            return $mw;
        }

        if (!is_string($mw) || trim($mw) === '') {
            return null;
        }

        $trimmed = trim($mw);

        if (str_starts_with($trimmed, 'permission:')) {
            $slug = substr($trimmed, 11);
            return $this->createPermissionMiddleware($slug);
        }

        if (str_contains($trimmed, ':')) {
            [$prefix, $param] = explode(':', $trimmed, 2);
            if ($prefix === 'permission') {
                return $this->createPermissionMiddleware($param);
            }
            if ($prefix === 'web.permission' || $prefix === WebPermissionEnforcerMiddleware::class) {
                return $this->createInstanceWithParam(WebPermissionEnforcerMiddleware::class, $param);
            }
            if ($prefix === 'api.permission' || $prefix === ApiPermissionMiddleware::class) {
                return $this->createInstanceWithParam(ApiPermissionMiddleware::class, $param);
            }
            $targetClass = self::ALIASES[$prefix] ?? $prefix;
            if (class_exists($targetClass)) {
                $inst = $this->createInstanceWithParam($targetClass, $param);
                if ($inst instanceof MiddlewareInterface) {
                    return $inst;
                }
            }
        }

        $target = self::ALIASES[$trimmed] ?? $trimmed;

        if ($this->container->has($target)) {
            $obj = $this->container->get($target);
            if ($obj instanceof MiddlewareInterface) {
                return $obj;
            }
        }

        if ($this->container->has($trimmed)) {
            $obj = $this->container->get($trimmed);
            if ($obj instanceof MiddlewareInterface) {
                return $obj;
            }
        }

        if (class_exists($target)) {
            try {
                $ref = new \ReflectionClass($target);
                $constructor = $ref->getConstructor();
                if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
                    $obj = new $target();
                    if ($obj instanceof MiddlewareInterface) {
                        return $obj;
                    }
                } else {

                    $args = [];
                    foreach ($constructor->getParameters() as $param) {
                        $type = $param->getType();
                        if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                            $paramClass = $type->getName();
                            if ($this->container->has($paramClass)) {
                                $args[] = $this->container->get($paramClass);
                                continue;
                            }
                        }
                        if ($param->isDefaultValueAvailable()) {
                            $args[] = $param->getDefaultValue();
                        } elseif ($param->allowsNull()) {
                            $args[] = null;
                        } else {
                            return null;
                        }
                    }
                    $obj = $ref->newInstanceArgs($args);
                    if ($obj instanceof MiddlewareInterface) {
                        return $obj;
                    }
                }
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private function createPermissionMiddleware(string $slug): PermissionMiddleware
    {
        $auth = $this->container->has(PrincipalAuthorizationInterface::class)
            ? $this->container->get(PrincipalAuthorizationInterface::class)
            : null;
        $rbac = $this->container->has(RbacEngine::class)
            ? $this->container->get(RbacEngine::class)
            : null;

        return new PermissionMiddleware($slug, $auth, $rbac);
    }

    private function createInstanceWithParam(string $class, string $param): ?MiddlewareInterface
    {
        if (!class_exists($class)) {
            return null;
        }

        try {

            $ref = new \ReflectionClass($class);
            $constructor = $ref->getConstructor();
            if ($constructor === null) {
                $inst = new $class();
                return $inst instanceof MiddlewareInterface ? $inst : null;
            }

            $args = [];
            foreach ($constructor->getParameters() as $index => $p) {
                $type = $p->getType();
                if ($index === 0 && ($type === null || ($type instanceof \ReflectionNamedType && $type->getName() === 'string'))) {
                    $args[] = $param;
                    continue;
                }
                if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                    $paramClass = $type->getName();
                    if ($this->container->has($paramClass)) {
                        $args[] = $this->container->get($paramClass);
                        continue;
                    }
                }
                if ($p->isDefaultValueAvailable()) {
                    $args[] = $p->getDefaultValue();
                } elseif ($p->allowsNull()) {
                    $args[] = null;
                } else {
                    return null;
                }
            }

            $inst = $ref->newInstanceArgs($args);
            return $inst instanceof MiddlewareInterface ? $inst : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
