<?php

declare(strict_types=1);

namespace Framework\Contracts;

use Closure;

interface ServiceBinderInterface
{
    public function bind(string $abstract, mixed $concrete = null): void;

    public function singleton(string $abstract, mixed $concrete = null): void;

    public function scoped(string $abstract, mixed $concrete = null): void;

    public function instance(string $abstract, mixed $instance): void;
}
