<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\QueueWorkerHeartbeatInterface;
use App\Core\Config;
use App\Core\Path;
use App\Core\ServiceProvider;
use App\Infrastructure\Queue\FileQueueWorkerHeartbeat;
use App\Queue\drivers\FileQueueDriver;
use App\Queue\drivers\SyncQueueDriver;
use App\Queue\JobSerializerInterface;
use App\Queue\PhpJobSerializer;
use App\Queue\QueueInterface;

class QueueServiceProvider extends ServiceProvider
{
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
        $this->container->singleton(JobSerializerInterface::class, function () {
            $config = (array) Config::get('queue', []);
            return new PhpJobSerializer($config['allowed_jobs'] ?? []);
        });

        $this->container->singleton(QueueWorkerHeartbeatInterface::class, function () {
            return new FileQueueWorkerHeartbeat(Path::storage('queue/worker-heartbeat.json'));
        });

        $this->container->singleton(QueueInterface::class, function () {
            $config = (array) Config::get('queue', []);
            $driver = $config['default'] ?? 'file';

            if ($driver === 'sync') {
                return new SyncQueueDriver();
            }

            return new FileQueueDriver(null, $this->container->get(JobSerializerInterface::class));
        });
    }
}
