<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Queue\drivers\FileQueueDriver;
use App\Queue\drivers\RedisQueueDriver;
use App\Queue\drivers\SyncQueueDriver;
use App\Queue\QueueInterface;

class QueueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(QueueInterface::class, function () {
            $config = require __DIR__ . '/../../config/queue.php';
            $driver = $config['default'] ?? 'sync';

            if ($driver === 'redis' && extension_loaded('redis')) {
                return new RedisQueueDriver($config['connections']['redis'] ?? []);
            }

            if ($driver === 'file') {
                return new FileQueueDriver();
            }

            return new SyncQueueDriver();
        });
    }
}
