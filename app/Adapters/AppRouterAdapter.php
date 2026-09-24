<?php

declare(strict_types=1);

namespace App\Adapters;

use App\Http\Router;
use Framework\Contracts\RouterInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AppRouterAdapter implements RouterInterface
{
    private Router $router;

    public function __construct(Router $router)
    {
        $this->router = $router;
    }

    public function getRouter(): Router
    {
        return $this->router;
    }

    public function addRoute(string $method, string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->router->addRoute($method, $path, $handler, $middlewares, $name, $metadata);
    }

    public function get(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->router->get($path, $handler, $middlewares, $name, $metadata);
    }

    public function post(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->router->post($path, $handler, $middlewares, $name, $metadata);
    }

    public function put(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->router->put($path, $handler, $middlewares, $name, $metadata);
    }

    public function patch(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->router->patch($path, $handler, $middlewares, $name, $metadata);
    }

    public function delete(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void
    {
        $this->router->delete($path, $handler, $middlewares, $name, $metadata);
    }

    public function removeRoute(string $method, string $path): void
    {
        $this->router->removeRoute($method, $path);
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->router->handle($request);
    }
}
