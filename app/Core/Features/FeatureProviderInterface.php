<?php

declare(strict_types=1);

namespace App\Core\Features;

use App\Core\Container;

interface FeatureProviderInterface
{
    public function register(Container $container): void;

    public function routes(): iterable;

    public function translations(): iterable;

    public function middlewares(): iterable;

    public function views(): iterable;
}
