<?php

declare(strict_types=1);

namespace App\Cqrs;

use App\Core\Container;

class QueryBus
{
    private Container $container;
    /** @var array<string, string|callable|object> */
    private array $handlers = [];

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    public function register(string $queryClass, string|callable|object $handler): void
    {
        $this->handlers[$queryClass] = $handler;
    }

    public function ask(object $query): mixed
    {
        $queryClass = get_class($query);
        if (!isset($this->handlers[$queryClass])) {
            $handlerClass = str_replace('Query', 'Handler', $queryClass);
            if (class_exists($handlerClass)) {
                $this->handlers[$queryClass] = $handlerClass;
            } else {
                throw new \InvalidArgumentException("No QueryHandler registered for {$queryClass}");
            }
        }

        $handler = $this->handlers[$queryClass];

        if (is_object($handler) && method_exists($handler, 'handle')) {
            return $handler->handle($query);
        }

        if (is_callable($handler)) {
            return call_user_func($handler, $query);
        }

        /** @var QueryHandlerInterface $handlerInstance */
        $handlerInstance = $this->container->get((string)$handler);
        return $handlerInstance->handle($query);
    }
}
