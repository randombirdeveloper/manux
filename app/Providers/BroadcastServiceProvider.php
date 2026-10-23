<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\BroadcastPublisherInterface;
use App\Core\ServiceProvider;
use App\Realtime\BroadcastManager;
use App\Realtime\DisabledBroadcastPublisher;
use App\Realtime\LocalRingBufferBroadcastPublisher;

class BroadcastServiceProvider extends ServiceProvider
{
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
        $this->container->singleton(LocalRingBufferBroadcastPublisher::class, function () {
            $config = (array)\App\Core\Config::get('broadcasting.connections.local', []);
            $maxEvents = isset($config['max_events']) ? (int)$config['max_events'] : 150;
            $ttlSeconds = isset($config['ttl_seconds']) ? (int)$config['ttl_seconds'] : 300;
            return new LocalRingBufferBroadcastPublisher(null, $maxEvents, $ttlSeconds);
        });

        if (!$this->container->hasBindingOrInstance(BroadcastPublisherInterface::class)) {
            $this->container->singleton(BroadcastPublisherInterface::class, function () {
                $driverRaw = (string)(\App\Core\Config::get('broadcasting.default', $_ENV['BROADCAST_DRIVER'] ?? 'disabled'));
                $driver = \App\Enums\BroadcastDriver::fromConfig($driverRaw);
                if ($driver === \App\Enums\BroadcastDriver::Local) {
                    return $this->container->get(LocalRingBufferBroadcastPublisher::class);
                }
                return new DisabledBroadcastPublisher();
            });
        }

        $this->container->singleton(BroadcastManager::class, function () {
            $driver = $this->container->has(BroadcastPublisherInterface::class)
                ? $this->container->get(BroadcastPublisherInterface::class)
                : new DisabledBroadcastPublisher();
            return new BroadcastManager($driver);
        });
    }
}
