<?php

declare(strict_types=1);

namespace App\Core\Container;

use App\Core\Container;
use App\Core\ContainerAutowirer;
use Closure;

final class ContainerResolver
{
    private ContainerAutowirer $autowirer;

    public function __construct(?ContainerAutowirer $autowirer = null)
    {
        $this->autowirer = $autowirer ?? new ContainerAutowirer();
    }

    public function resolve(mixed $concrete, Container $container): mixed
    {
        if ($concrete instanceof Closure) {
            return $concrete($container);
        }
        return $this->autowirer->build((string)$concrete, $container);
    }

    public function canBuild(string $class, Container $container): bool
    {
        return $this->autowirer->canBuild($class, $container);
    }

    public function build(string $concrete, Container $container): object
    {
        return $this->autowirer->build($concrete, $container);
    }
}
