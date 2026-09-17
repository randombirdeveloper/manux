<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Queue\drivers\SyncQueueDriver;
use App\Queue\Worker;
use PHPUnit\Framework\TestCase;

final class QueueWorkerGracefulShutdownTest extends TestCase
{
    public function testWorkerCanBeGracefullyStopped(): void
    {
        $queue = new SyncQueueDriver();
        $worker = new Worker($queue);

        self::assertFalse($worker->shouldQuit());
        $worker->stop();
        self::assertTrue($worker->shouldQuit());
    }

    public function testWorkerDetectsMemoryExceeded(): void
    {
        $queue = new SyncQueueDriver();
        $worker = new Worker($queue);

        self::assertFalse($worker->memoryExceeded(10240));
        self::assertTrue($worker->memoryExceeded(1));
    }
}

