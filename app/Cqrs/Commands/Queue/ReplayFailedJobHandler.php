<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Queue;

use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Queue\QueueInterface;

final class ReplayFailedJobHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ?FailedJobRepositoryInterface $repository = null,
        private readonly ?QueueInterface $queueManager = null
    ) {
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof ReplayFailedJobCommand) {
            throw new \InvalidArgumentException(__('errors.invalid_command'));
        }

        $repo = $this->getRepository();
        if ($repo === null) {
            return false;
        }

        $failedJob = $repo->findById($command->failedJobId);
        if ($failedJob === null) {
            return false;
        }

        $queue = $failedJob->queue !== '' ? $failedJob->queue : 'default';
        $payload = $failedJob->payload;

        $queueMgr = $this->getQueueManager();
        if ($queueMgr !== null && $payload !== '') {
            $data = json_decode($payload, true);
            if (is_array($data) && isset($data['job'])) {
                $jobClass = (string)$data['job'];
                $jobData = (array)($data['data'] ?? []);
                if (class_exists($jobClass)) {
                    $jobInstance = new $jobClass(...$jobData);
                    if ($jobInstance instanceof \App\Queue\Job) {
                        $queueMgr->push($jobInstance, $queue);
                    }
                }
            }
        }

        $repo->delete($failedJob);

        return true;
    }

    private function getRepository(): ?FailedJobRepositoryInterface
    {
        if ($this->repository !== null) {
            return $this->repository;
        }

        if (function_exists('app') && app()->has(FailedJobRepositoryInterface::class)) {
            return app(FailedJobRepositoryInterface::class);
        }

        return null;
    }

    private function getQueueManager(): ?QueueInterface
    {
        if ($this->queueManager !== null) {
            return $this->queueManager;
        }

        if (function_exists('app') && app()->has(QueueInterface::class)) {
            return app(QueueInterface::class);
        }

        return null;
    }
}
