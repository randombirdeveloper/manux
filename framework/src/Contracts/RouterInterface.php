<?php

declare(strict_types=1);

namespace Framework\Contracts;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

interface RouterInterface extends RequestHandlerInterface
{
    public function addRoute(string $method, string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void;

    public function get(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void;

    public function post(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void;

    public function put(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void;

    public function patch(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void;

    public function delete(string $path, mixed $handler, array $middlewares = [], ?string $name = null, array $metadata = []): void;

    public function removeRoute(string $method, string $path): void;

    public function handle(ServerRequestInterface $request): ResponseInterface;
}
