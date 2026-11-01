<?php

declare(strict_types=1);

namespace App\Application\Admin\Queue;

use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Domain\Entities\FailedJob;
use App\Queue\Worker;

final class QueueAdminService
{
    public function __construct(
        private readonly FailedJobRepositoryInterface $failedJobs,
        private readonly ?Worker $worker = null
    ) {
    }

    public function getRecentFailedJobs(int $limit = 50): array
    {
        return $this->failedJobs->findRecent($limit);
    }

    public function getFailedJob(int $id): ?FailedJob
    {
        return $this->failedJobs->findById($id);
    }

    public function getStats(): array
    {
        $failedJobsCount = $this->failedJobs->count();

        return [
            'queue' => 'default',
            'failed_jobs_count' => (int)$failedJobsCount,
            'status' => 'active',
            'pending_jobs_count' => 0,
            'queue_driver' => 'DATABASE',
            'threshold_exceeded' => $failedJobsCount >= 10,
        ];
    }

    public function retry(int $id): bool
    {
        if ($this->worker !== null) {
            $this->worker->retryFailedJob($id);
            return true;
        }

        return false;
    }

    public function delete(int $id): bool
    {
        $failedJob = $this->failedJobs->findById($id);
        if ($failedJob instanceof FailedJob) {
            $this->failedJobs->delete($failedJob);
            return true;
        }

        return false;
    }

    public function purge(): void
    {
        if ($this->worker !== null) {
            $this->worker->purgeFailedJobs();
        } else {
            $this->failedJobs->purge();
        }
    }

    public function bulk(string $action, array $ids): int
    {
        $processed = 0;
        foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
            if ($id < 1) {
                continue;
            }
            $success = $action === 'retry' ? $this->retry($id) : ($action === 'delete' ? $this->delete($id) : false);
            if ($success) {
                $processed++;
            }
        }
        return $processed;
    }
}
