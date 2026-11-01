<?php

declare(strict_types=1);

namespace Tests\Integration\Queue;

use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Cqrs\Commands\Queue\ReplayFailedJobCommand;
use App\Cqrs\Commands\Queue\ReplayFailedJobHandler;
use App\Domain\Entities\FailedJob;
use App\Queue\QueueInterface;
use PHPUnit\Framework\TestCase;

final class ReplayFailedJobHandlerIntegrationTest extends TestCase
{
    public function testReplaysAndDeletesFailedJob(): void
    {
        $failedJob = new FailedJob();
        $failedJob->id = 1;
        $failedJob->queue = 'default';
        $failedJob->payload = '{"job":"App\\\\Queue\\\\Jobs\\\\GenerateSitemapJob","data":[]}';

        $repo = $this->createMock(FailedJobRepositoryInterface::class);
        $repo->method('findById')->with(1)->willReturn($failedJob);
        $repo->expects($this->once())->method('delete')->with($failedJob);

        $queueManager = $this->createMock(QueueInterface::class);
        $queueManager->expects($this->once())->method('push');

        $handler = new ReplayFailedJobHandler($repo, $queueManager);
        $command = new ReplayFailedJobCommand(1);
        $result = $handler->handle($command);

        $this->assertTrue($result);
    }

    public function testReturnsFalseWhenJobNotFound(): void
    {
        $repo = $this->createMock(FailedJobRepositoryInterface::class);
        $repo->method('findById')->with(999)->willReturn(null);

        $handler = new ReplayFailedJobHandler($repo);
        $command = new ReplayFailedJobCommand(999);
        $result = $handler->handle($command);

        $this->assertFalse($result);
    }
}
