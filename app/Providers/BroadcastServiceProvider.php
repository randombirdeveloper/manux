<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Realtime\BroadcastManager;
use App\Realtime\MercureDriver;

class BroadcastServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(BroadcastManager::class, function () {
            $config = require __DIR__ . '/../../config/broadcasting.php';
            $driverName = $config['default'] ?? 'mercure';
            $driverConfig = $config['connections'][$driverName] ?? [];

            $driver = new MercureDriver(
                $driverConfig['url'] ?? 'http://mercure/.well-known/mercure',
                $driverConfig['secret'] ?? ''
            );
            return new BroadcastManager($driver);
        });
    }
}

