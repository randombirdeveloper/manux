<?php

declare(strict_types=1);

namespace App\Core;

interface DeferredServiceProviderInterface
{
    public function provides(): array;
    public function register(Container $container): void;
}
