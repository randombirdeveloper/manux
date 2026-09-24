<?php

declare(strict_types=1);

namespace Framework\Adapter\Http;

use Framework\Constants\CoreConstant;
use Framework\Constants\HttpStatus;
use Framework\Contracts\RouterInterface;
use Framework\Http\Response;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class StandardRouter implements RouterInterface
{
    private const METHOD_GET = 'GET';
    private const METHOD_POST = 'POST';
    private const METHOD_PUT = 'PUT';
    private const METHOD_PATCH = 'PATCH';
    private const METHOD_DELETE = 'DELETE';

    private ?ContainerInterface $container;
    private array $routes = [];

    public function __construct(?ContainerInterface $container = null)
    {
        $this->container = $container;
    }

    public function addRoute(string $method, string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->routes[strtoupper($method)][$path] = [
            'handler' => $handler,
            'middlewares' => $middlewares,
            'name' => $name,
            'metadata' => $metadata,
        ];
    }

    public function get(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute(self::METHOD_GET, $path, $handler, $middlewares, $name, $metadata);
    }

    public function post(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute(self::METHOD_POST, $path, $handler, $middlewares, $name, $metadata);
    }

    public function put(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute(self::METHOD_PUT, $path, $handler, $middlewares, $name, $metadata);
    }

    public function patch(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute(self::METHOD_PATCH, $path, $handler, $middlewares, $name, $metadata);
    }

    public function delete(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->addRoute(self::METHOD_DELETE, $path, $handler, $middlewares, $name, $metadata);
    }

    public function removeRoute(string $method, string $path): void
    {
        $upper = strtoupper($method);
        if (isset($this->routes[$upper][$path])) {
            unset($this->routes[$upper][$path]);
        }
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        $method = strtoupper($request->getMethod());

        if ($path === CoreConstant::ROUTE_HEALTH && $method === self::METHOD_GET) {
            return new Response(
                HttpStatus::OK->value,
                [CoreConstant::HEADER_CONTENT_TYPE => CoreConstant::CONTENT_TYPE_JSON],
                CoreConstant::HEALTH_OK_PAYLOAD
            );
        }

        if (isset($this->routes[$method][$path])) {
            $entry = $this->routes[$method][$path];
            $handler = is_array($entry) && array_key_exists('handler', $entry) ? $entry['handler'] : $entry;
            return $this->invokeHandler($handler, $request);
        }

        return new Response(HttpStatus::NOT_FOUND->value);
    }

    private function invokeHandler(mixed $handler, ServerRequestInterface $request): ResponseInterface
    {
        if (is_callable($handler)) {
            $response = $handler($request);
            if ($response instanceof ResponseInterface) {
                return $response;
            }
            return new Response(HttpStatus::OK->value, [], (string)$response);
        }

        if (is_array($handler) && count($handler) === 2) {
            [$target, $method] = $handler;
            $instance = is_string($target) && $this->container !== null && $this->container->has($target)
                ? $this->container->get($target)
                : (is_string($target) ? new $target() : $target);

            $response = $instance->{$method}($request);
            if ($response instanceof ResponseInterface) {
                return $response;
            }
            return new Response(HttpStatus::OK->value, [], (string)$response);
        }

        return new Response(HttpStatus::NOT_FOUND->value);
    }
}
