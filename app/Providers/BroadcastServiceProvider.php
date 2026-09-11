<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Realtime\BroadcastManager;
use App\Realtime\MercureDriver;
use App\Realtime\DisabledBroadcastPublisher;
use App\Infrastructure\Http\CurlHttpClient;

class BroadcastServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(BroadcastManager::class, function () {
            $config = (array) \App\Core\Config::get('broadcasting', []);
            $driverName = $config['default'] ?? 'mercure';
            $driverConfig = $config['connections'][$driverName] ?? [];

            $driver = ($driverConfig['enabled'] ?? false) === true
                ? new MercureDriver($driverConfig, new CurlHttpClient())
                : new DisabledBroadcastPublisher();
            return new BroadcastManager($driver);
        });
    }
}
