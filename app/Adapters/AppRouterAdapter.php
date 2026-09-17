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

    public function addRoute(string $method, string $path, mixed $handler): void
    {
        $this->router->addRoute($method, $path, $handler);
    }

    public function get(string $path, mixed $handler): void
    {
        $this->router->get($path, $handler);
    }

    public function post(string $path, mixed $handler): void
    {
        $this->router->post($path, $handler);
    }

    public function put(string $path, mixed $handler): void
    {
        $this->router->put($path, $handler);
    }

    public function patch(string $path, mixed $handler): void
    {
        $this->router->patch($path, $handler);
    }

    public function delete(string $path, mixed $handler): void
    {
        $this->router->delete($path, $handler);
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
