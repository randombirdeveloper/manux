<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;

interface PluginInterface
{
    public function getName(): string;
    public function register(Container $container): void;
    public function boot(Container $container): void;
    public function getMigrations(): array;
}

