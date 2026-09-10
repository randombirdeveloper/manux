<?php

declare(strict_types=1);

namespace App\Http;

use App\Core\Container;
use App\Exceptions\RouteBindingException;
use BackedEnum;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;

class Router implements RequestHandlerInterface
{
    private array $routes = [];
    private string $groupPrefix = '';
    private array $groupMiddlewares = [];
    private Container $container;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    public function get(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    public function delete(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    public function patch(string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $this->addRoute('PATCH', $path, $handler, $middlewares);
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

    private function addRoute(string $method, string $path, callable|string|array $handler, array $middlewares = []): void
    {
        $fullPath = rtrim($this->groupPrefix . '/' . trim($path, '/'), '/');
        if ($fullPath === '') {
            $fullPath = '/';
        }

        $allMiddlewares = array_merge($this->groupMiddlewares, $middlewares);

        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $fullPath,
            'handler' => $handler,
            'middlewares' => $allMiddlewares,
        ];
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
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
        $sortedRoutes = $this->routes;
        usort($sortedRoutes, function (array $a, array $b): int {
            $aHasParam = str_contains($a['path'], '{');
            $bHasParam = str_contains($b['path'], '{');
            if ($aHasParam !== $bHasParam) {
                return $aHasParam ? 1 : -1;
            }
            return 0;
        });

        foreach ($sortedRoutes as $route) {
            $pattern = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::([^}]+))?\}/', function ($matches) {
                $param = $matches[1];
                $regex = $matches[2] ?? '[^/]+';
                return '(?P<' . $param . '>' . $regex . ')';
            }, $route['path']);

            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                if ($route['method'] === $method) {
                    foreach ($matches as $key => $value) {
                        if (is_string($key)) {
                            $request = $request->withAttribute($key, $value);
                        }
                    }

                    try {
                        if (!empty($route['middlewares'])) {
                            $pipeline = new Pipeline();
                            foreach ($route['middlewares'] as $mw) {
                                $instance = is_string($mw) ? $this->container->get($mw) : $mw;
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
                $matchedMethods[] = $route['method'];
            }
        }

        if (!empty($matchedMethods)) {
            $allowed = implode(', ', array_unique($matchedMethods));
            return $this->problemResponse(405, __('errors.method_not_allowed'), __('errors.method_not_allowed'), $uri, [
                'Allow' => $allowed,
            ]);
        }

        $view = new \App\View\TemplateEngine();
        $adminBasePath = '/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $isAdminRequest = $uri === $adminBasePath || str_starts_with($uri, $adminBasePath . '/');
        $acceptsJson = str_starts_with($uri, '/api/') || str_contains($request->getHeaderLine('Accept'), 'application/json');
        if ($acceptsJson) {
            return $this->problemResponse(404, __('errors.not_found'), __('errors.not_found'), $uri);
        }

        if ($isAdminRequest) {
            $pageHtml = $view->render('admin/errors/404', [
                'pageTitle' => __('admin.login.not_found_title'),
            ], null);
        } else {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
            $customTitle = (string)$settingsManager->getSetting('custom_404_title', __('messages.not_found_404'));
            $customContent = (string)$settingsManager->getSetting('custom_404_content', __('messages.not_found'));
            $pageHtml = $view->render('errors/404', [
                'pageTitle' => $customTitle,
                'pageContent' => $customContent,
            ], null);
        }

        $response = new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8']);
        $response->getBody()->write($pageHtml);
        return $response;
    }

    public function dispatchHandler(callable|string|array $handler, ServerRequestInterface $request): ResponseInterface
    {
        $callable = null;
        $reflection = null;

        if (is_callable($handler)) {
            $callable = $handler;
            if (is_array($handler)) {
                $reflection = new ReflectionMethod($handler[0], $handler[1]);
            } elseif ($handler instanceof \Closure || is_string($handler)) {
                $reflection = new ReflectionFunction($handler);
            } elseif (is_object($handler)) {
                $reflection = new ReflectionMethod($handler, '__invoke');
            } else {
                throw new \InvalidArgumentException(__('errors.invalid_route_handler'));
            }
        } elseif (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = $this->container->get($class);
            $callable = [$controller, $method];
            $reflection = new ReflectionMethod($controller, $method);
        } elseif (str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            $controller = $this->container->get($class);
            $callable = [$controller, $method];
            $reflection = new ReflectionMethod($controller, $method);
        } else {
            throw new \InvalidArgumentException(__('errors.invalid_route_handler'));
        }

        if (!is_callable($callable)) {
            throw new \InvalidArgumentException(__('errors.invalid_route_handler'));
        }
        $arguments = $this->resolveArguments($reflection, $request);
        $result = call_user_func_array($callable, $arguments);

        if ($result instanceof ResponseInterface) {
            return $result;
        }

        $response = new Psr7Response();
        if (is_array($result)) {
            $response = $response->withHeader('Content-Type', 'application/json');
            $response->getBody()->write((string)json_encode($result, JSON_UNESCAPED_UNICODE));
        } else {
            $response->getBody()->write((string)$result);
        }

        return $response;
    }

    private function resolveArguments(ReflectionFunctionAbstract $reflection, ServerRequestInterface $request): array
    {
        $arguments = [];
        $attributes = $request->getAttributes();

        foreach ($reflection->getParameters() as $param) {
            $type = $param->getType();
            $typeName = '';
            $allowsNull = $param->allowsNull();

            if ($type instanceof ReflectionNamedType) {
                $typeName = $type->getName();
            }

            if ($typeName !== '' && is_a($typeName, ServerRequestInterface::class, true)) {
                $arguments[] = $request;
                continue;
            }

            $paramName = $param->getName();
            if ($typeName === '' && ($paramName === 'request' || $paramName === 'req')) {
                $arguments[] = $request;
                continue;
            }
            $val = $attributes[$paramName] ?? null;

            if ($val === null) {
                if ($paramName === 'id' && isset($attributes['threadId'])) {
                    $val = $attributes['threadId'];
                } elseif ($paramName === 'threadId' && isset($attributes['id'])) {
                    $val = $attributes['id'];
                } elseif ($paramName === 'conversationId' && isset($attributes['id'])) {
                    $val = $attributes['id'];
                } elseif ($paramName === 'id' && isset($attributes['conversationId'])) {
                    $val = $attributes['conversationId'];
                } elseif ($paramName === 'username' && isset($attributes['id'])) {
                    $val = $attributes['id'];
                } elseif ($paramName === 'id' && isset($attributes['username'])) {
                    $val = $attributes['username'];
                }
            }

            if ($val !== null) {
                $arguments[] = $this->convertArgument($val, $typeName, $paramName);
            } elseif ($param->isDefaultValueAvailable()) {
                $arguments[] = $param->getDefaultValue();
            } elseif ($allowsNull) {
                $arguments[] = null;
            } elseif ($typeName !== '' && !($type instanceof \ReflectionNamedType && $type->isBuiltin())) {
                $arguments[] = $this->container->get($typeName);
            } else {
                throw new RouteBindingException(__('errors.route_parameter_missing', ['parameter' => $paramName]));
            }
        }

        return $arguments;
    }

    private function convertArgument(mixed $value, string $typeName, string $parameter): mixed
    {
        if ($typeName === '' || $typeName === 'mixed') {
            return $value;
        }

        if ($typeName === 'string') {
            return (string)$value;
        }

        if ($typeName === 'int' && preg_match('/^-?\d+$/', (string)$value) === 1) {
            return (int)$value;
        }

        if ($typeName === 'float' && is_numeric($value)) {
            return (float)$value;
        }

        if ($typeName === 'bool' && in_array(strtolower((string)$value), ['1', '0', 'true', 'false'], true)) {
            return in_array(strtolower((string)$value), ['1', 'true'], true);
        }

        if (enum_exists($typeName) && is_subclass_of($typeName, BackedEnum::class)) {
            $cases = $typeName::cases();
            $integerBacked = isset($cases[0]) && is_int($cases[0]->value);
            $backingValue = $integerBacked && preg_match('/^-?\d+$/', (string)$value) === 1 ? (int)$value : (string)$value;
            $resolved = $typeName::tryFrom($backingValue);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        if (!$this->isBuiltinType($typeName)) {
            return $this->container->get($typeName);
        }

        throw new RouteBindingException(__('errors.route_parameter_invalid', ['parameter' => $parameter]));
    }

    private function isBuiltinType(string $typeName): bool
    {
        return in_array($typeName, ['array', 'bool', 'callable', 'float', 'int', 'iterable', 'mixed', 'null', 'object', 'resource', 'string'], true);
    }

    private function problemResponse(int $status, string $title, string $detail, string $instance, array $headers = []): Psr7Response
    {
        $payload = json_encode([
            'type' => 'https://www.rfc-editor.org/rfc/rfc9110.html#status.' . $status,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => $instance,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $headers['Content-Type'] = 'application/problem+json; charset=UTF-8';
        return new Psr7Response($status, $headers, $payload);
    }
}
