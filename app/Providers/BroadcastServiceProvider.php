<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\BroadcastPublisherInterface;
use App\Core\ServiceProvider;
use App\Realtime\BroadcastManager;
use App\Realtime\DisabledBroadcastPublisher;

class BroadcastServiceProvider extends ServiceProvider
{
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
        $this->container->singleton(BroadcastManager::class, function () {
            $driver = $this->container->has(BroadcastPublisherInterface::class)
                ? $this->container->get(BroadcastPublisherInterface::class)
                : new DisabledBroadcastPublisher();
            return new BroadcastManager($driver);
        });
    }
}
