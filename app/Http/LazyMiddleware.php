<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class LazyMiddleware implements MiddlewareInterface
{
    private ?MiddlewareInterface $resolved = null;

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly string $serviceId
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->resolved === null) {
            $this->resolved = $this->resolve();
        }

        return $this->resolved->process($request, $handler);
    }

    public function getServiceId(): string
    {
        return $this->serviceId;
    }

    private function resolve(): MiddlewareInterface
    {
        if ($this->container->has($this->serviceId)) {
            $instance = $this->container->get($this->serviceId);
            if ($instance instanceof MiddlewareInterface) {
                return $instance;
            }
        }

        if (class_exists($this->serviceId)) {
            $instance = new ($this->serviceId)();
            if ($instance instanceof MiddlewareInterface) {
                return $instance;
            }
        }

        throw new RuntimeException("Cannot resolve middleware '{$this->serviceId}' to MiddlewareInterface.");
    }
}
