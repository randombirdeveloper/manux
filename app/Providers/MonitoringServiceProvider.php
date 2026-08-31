<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Core\ServiceProvider;
use App\Infrastructure\Monitoring\SystemReadinessProbe;

final class MonitoringServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(ReadinessProbeInterface::class, SystemReadinessProbe::class);
    }

    public function boot(): void
    {
    }
}
