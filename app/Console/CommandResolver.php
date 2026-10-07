<?php

declare(strict_types=1);

namespace App\Console;

use App\Core\Container;
use RuntimeException;

final class CommandResolver
{
    private Container $container;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    public function resolve(string $serviceOrClass): CommandInterface
    {
        if ($this->container->has($serviceOrClass)) {
            $instance = $this->container->get($serviceOrClass);
            if ($instance instanceof CommandInterface) {
                return $instance;
            }
        }

        if (class_exists($serviceOrClass)) {
            $instance = $this->container->make($serviceOrClass);
            if ($instance instanceof CommandInterface) {
                return $instance;
            }
            if ($instance instanceof \Closure) {
                $resolved = $instance();
                if ($resolved instanceof CommandInterface) {
                    return $resolved;
                }
            }
        }

        throw new RuntimeException("Unable to resolve command service: {$serviceOrClass}");
    }
}
