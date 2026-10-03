<?php

declare(strict_types=1);

namespace App\Http;

use App\Core\Container;
use App\Exceptions\RouteBindingException;
use App\Http\Routing\RouteHandlerInvoker;
use App\Http\Routing\RouteNotFoundHandler;
use App\Http\Routing\RouteParameterBinder;
use App\Http\Routing\RoutePathCompiler;
use Framework\Contracts\RouterInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class Router implements RequestHandlerInterface, RouterInterface
{
    private array $routes = [];
    private array $staticRoutes = [];
    private array $dynamicRoutes = [];
    private string $groupPrefix = '';
    private array $groupMiddlewares = [];
    private Container $container;
    private RouteParameterBinder $parameterBinder;
    private RouteNotFoundHandler $notFoundHandler;
    private RouteHandlerInvoker $handlerInvoker;

    public static function clearReflectionCache(): void
    {
        RouteHandlerInvoker::clearCache();
        RouteParameterBinder::clearCache();
    }

    public static function getReflectionCacheSize(): int
    {
        return RouteHandlerInvoker::getCacheSize();
    }

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
        $this->parameterBinder = new RouteParameterBinder($this->container);
        $this->notFoundHandler = new RouteNotFoundHandler($this->container);
        $this->handlerInvoker = new RouteHandlerInvoker($this->container, $this->parameterBinder);
    }

    public function get(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares, $name, $metadata);
    }

    public function post(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares, $name, $metadata);
    }

    public function put(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middlewares, $name, $metadata);
    }

    public function delete(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares, $name, $metadata);
    }

    public function patch(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute('PATCH', $path, $handler, $middlewares, $name, $metadata);
    }

    public function registeredRoutes(): array
    {
        return $this->routes;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function group(string $prefix, callable $callback, array $middlewares = []): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddlewares = $this->groupMiddlewares;

        $normalizedPrefix = trim($prefix, '/');
        $this->groupPrefix = $normalizedPrefix === ''
            ? $previousPrefix
            : rtrim($previousPrefix, '/') . '/' . $normalizedPrefix;
        $this->groupMiddlewares = array_merge($previousMiddlewares, $middlewares);

        $callback($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddlewares = $previousMiddlewares;
    }

    public function addRoute(string $method, string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $fullPath = RoutePathCompiler::compileFullPath($this->groupPrefix, $path);
        $allMiddlewares = array_merge($this->groupMiddlewares, $middlewares);
        $upperMethod = strtoupper($method);

        $navigation = $this->normalizeNavigation((array)($metadata['navigation'] ?? []));

        $route = [
            'name' => $name,
            'method' => $upperMethod,
            'path' => $fullPath,
            'handler' => $handler,
            'middlewares' => $allMiddlewares,
            'metadata' => $metadata,
            'navigation' => $navigation,
        ];

        $this->routes[] = $route;

        $pattern = RoutePathCompiler::compilePattern($fullPath);
        if ($pattern !== null) {
            $route['pattern'] = $pattern;
            $this->dynamicRoutes[] = $route;
        } else {
            $this->staticRoutes[$fullPath][$upperMethod] = $route;
        }
    }

    public function hasRoute(string $method, string $path): bool
    {
        $upperMethod = strtoupper($method);
        $fullPath = RoutePathCompiler::compileFullPath($this->groupPrefix, $path);

        if (isset($this->staticRoutes[$fullPath][$upperMethod])) {
            return true;
        }

        foreach ($this->dynamicRoutes as $route) {
            if ($route['method'] === $upperMethod && $route['path'] === $fullPath) {
                return true;
            }
        }

        return false;
    }

    public function removeRoute(string $method, string $path): void
    {
        $upperMethod = strtoupper($method);
        $fullPath = RoutePathCompiler::compileFullPath($this->groupPrefix, $path);

        if (isset($this->staticRoutes[$fullPath][$upperMethod])) {
            unset($this->staticRoutes[$fullPath][$upperMethod]);
            if (empty($this->staticRoutes[$fullPath])) {
                unset($this->staticRoutes[$fullPath]);
            }
        }

        $this->dynamicRoutes = array_values(array_filter($this->dynamicRoutes, function ($r) use ($upperMethod, $fullPath) {
            return !($r['method'] === $upperMethod && $r['path'] === $fullPath);
        }));

        $this->routes = array_values(array_filter($this->routes, function ($r) use ($upperMethod, $fullPath) {
            return !($r['method'] === $upperMethod && $r['path'] === $fullPath);
        }));
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        \App\View\TemplateEngine::clearShared();

        $uri = $request->getUri()->getPath();
        if (empty($uri) || $uri === '/') {
            $uri = $request->getServerParams()['REQUEST_URI'] ?? '/';
        }
        $pos = strpos($uri, '?');
        if ($pos !== false) {
            $uri = substr($uri, 0, $pos);
        }
        $uri = rtrim($uri, '/');
        if ($uri === '') {
            $uri = '/';
        }

        $method = strtoupper($request->getMethod());
        if ($method === 'POST') {
            $parsedBody = $request->getParsedBody();
            $override = strtoupper(trim($request->getHeaderLine('X-HTTP-Method-Override')));
            if ($override === '' && is_array($parsedBody)) {
                $override = strtoupper(trim((string)($parsedBody['_method'] ?? '')));
            }
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $override;
            }
        }
        $matchedMethods = [];

        if (isset($this->staticRoutes[$uri])) {
            if (isset($this->staticRoutes[$uri][$method])) {
                return $this->dispatchRoute($this->staticRoutes[$uri][$method], $request, $uri);
            }
            foreach ($this->staticRoutes[$uri] as $m => $route) {
                $matchedMethods[] = $m;
            }
        }

        foreach ($this->dynamicRoutes as $route) {
            if (preg_match($route['pattern'], $uri, $matches)) {
                if ($route['method'] === $method) {
                    foreach ($matches as $key => $value) {
                        if (is_string($key)) {
                            $request = $request->withAttribute($key, $value);
                        }
                    }
                    return $this->dispatchRoute($route, $request, $uri);
                }
                $matchedMethods[] = $route['method'];
            }
        }

        if (!empty($matchedMethods)) {
            \App\View\TemplateEngine::share([
                'currentRouteName' => null,
                'routeMetadata' => [],
                'navigation' => $this->normalizeNavigation(),
            ]);

            $allowed = implode(', ', array_unique($matchedMethods));
            return $this->problemResponse(405, __('errors.method_not_allowed'), __('errors.method_not_allowed'), $uri, ['Allow' => $allowed]);
        }

        return $this->notFoundHandler->handleNotFound($request, $uri);
    }

    private function dispatchRoute(array $route, ServerRequestInterface $request, string $uri): ResponseInterface
    {
        try {
            $routeName = $route['name'] ?? null;
            $metadata = (array)($route['metadata'] ?? []);
            $navigation = $this->normalizeNavigation((array)($route['navigation'] ?? ($metadata['navigation'] ?? [])));

            $request = $request->withAttribute('route_name', $routeName)->withAttribute('route_metadata', $metadata)->withAttribute('navigation', $navigation);
            \App\View\TemplateEngine::share(['currentRouteName' => $routeName, 'routeMetadata' => $metadata, 'navigation' => $navigation]);

            if (!empty($route['middlewares'])) {
                $pipeline = new Pipeline();
                foreach ($route['middlewares'] as $mw) {
                    if (is_string($mw)) {
                        if (str_contains($mw, ':')) {
                            [$className, $param] = explode(':', $mw, 2);
                            $instance = class_exists($className) ? new $className($param) : $this->container->get($mw);
                        } else {
                            $instance = $this->container->get($mw);
                        }
                    } else {
                        $instance = $mw;
                    }
                    $pipeline->pipe($instance);
                }
                $pipeline->setFallbackHandler(new class($this, $route['handler']) implements RequestHandlerInterface {
                    public function __construct(private Router $router, private mixed $handler) {}
                    public function handle(ServerRequestInterface $request): ResponseInterface {
                        return $this->router->dispatchHandler($this->handler, $request);
                    }
                });
                return $pipeline->handle($request);
            }

            return $this->dispatchHandler($route['handler'], $request);
        } catch (RouteBindingException $exception) {
            return $this->problemResponse(400, __('errors.route_binding_failed'), $exception->getMessage(), $uri);
        }
    }

    public function dispatchHandler(callable|string|array $handler, ServerRequestInterface $request): ResponseInterface
    {
        return $this->handlerInvoker->invoke($handler, $request);
    }

    private function problemResponse(int $status, string $title, string $detail, string $instance, array $headers = []): Psr7Response
    {
        return $this->notFoundHandler->problemResponse($status, $title, $detail, $instance, $headers);
    }

    private function normalizeNavigation(array $incoming = []): array
    {
        $default = ['home' => false, 'search' => false, 'create' => false, 'notifications' => false, 'profile' => false, 'thread' => false];
        $merged = array_merge($default, $incoming);
        foreach ($merged as $k => $v) {
            $merged[$k] = (bool)$v;
        }
        return $merged;
    }
}
