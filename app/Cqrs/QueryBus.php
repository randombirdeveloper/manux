<?php

declare(strict_types=1);

namespace App\Cqrs;

use App\Core\Container;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Bus\QueryInterface;
use InvalidArgumentException;

class QueryBus implements QueryBusInterface
{
    private ?Container $container;
    private array $handlers = [];

    public function __construct(?Container $container = null)
    {
        $this->container = $container;
    }

    public function register(string $queryClass, string|callable|object $handler): void
    {
        $this->handlers[$queryClass] = $handler;
    }

    public function hasHandler(string $queryClass): bool
    {
        return isset($this->handlers[$queryClass]);
    }

    public function ask(object $query): mixed
    {
        $queryClass = get_class($query);
        if (!isset($this->handlers[$queryClass])) {
            $handlerClass = str_replace('Query', 'Handler', $queryClass);
            if (class_exists($handlerClass)) {
                $this->handlers[$queryClass] = $handlerClass;
            } else {
                throw new InvalidArgumentException("No QueryHandler registered for {$queryClass}");
            }
        }

        $handler = $this->handlers[$queryClass];

        if (is_object($handler) && method_exists($handler, 'handle')) {
            return $handler->handle($query);
        }

        if (is_callable($handler)) {
            return call_user_func($handler, $query);
        }

        if (is_string($handler) && $this->container !== null) {
            $handlerInstance = $this->container->get($handler);
            if (is_object($handlerInstance) && method_exists($handlerInstance, 'handle')) {
                return $handlerInstance->handle($query);
            }
        }

        throw new InvalidArgumentException("Invalid QueryHandler for {$queryClass}");
    }
}
