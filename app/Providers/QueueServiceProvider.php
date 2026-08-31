<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Application\Contracts\QueueWorkerHeartbeatInterface;
use App\Infrastructure\Queue\FileQueueWorkerHeartbeat;
use App\Queue\drivers\FileQueueDriver;
use App\Queue\drivers\RedisQueueDriver;
use App\Queue\drivers\SyncQueueDriver;
use App\Queue\JobSerializerInterface;
use App\Queue\PhpJobSerializer;
use App\Queue\QueueInterface;

class QueueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(JobSerializerInterface::class, function () {
            $config = require __DIR__ . '/../../config/queue.php';
            return new PhpJobSerializer($config['allowed_jobs'] ?? []);
        });

        $this->container->singleton(QueueWorkerHeartbeatInterface::class, function () {
            return new FileQueueWorkerHeartbeat(__DIR__ . '/../../storage/queue/worker-heartbeat.json');
        });

        $this->container->singleton(QueueInterface::class, function () {
            $config = require __DIR__ . '/../../config/queue.php';
            $driver = $config['default'] ?? 'sync';

            if ($driver === 'redis' && extension_loaded('redis')) {
                return new RedisQueueDriver($config['connections']['redis'] ?? [], $this->container->get(JobSerializerInterface::class));
            }

            if ($driver === 'file') {
                return new FileQueueDriver(null, $this->container->get(JobSerializerInterface::class));
            }

            return new SyncQueueDriver();
        });
    }
}
