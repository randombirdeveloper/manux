<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Domain\Entities\FailedJob;

final class EntityFailedJobRepository implements FailedJobRepositoryInterface
{
    public function __construct(private EntityStoreInterface $store)
    {
    }

    public function findById(int $id): ?FailedJob
    {
        $failedJob = $this->store->find(FailedJob::class, $id);

        return $failedJob instanceof FailedJob ? $failedJob : null;
    }

    public function findRecent(int $limit): array
    {
        return $this->store->findBy(FailedJob::class, [], ['id' => 'DESC'], $limit);
    }

    public function count(): int
    {
        return $this->store->count(FailedJob::class);
    }

    public function all(): array
    {
        return $this->store->findAll(FailedJob::class);
    }

    public function save(FailedJob $failedJob): void
    {
        $this->store->save($failedJob);
    }

    public function delete(FailedJob $failedJob): void
    {
        $this->store->delete($failedJob);
    }

    public function purge(): int
    {
        return $this->store->transactional(function (): int {
            $failedJobs = $this->store->findAll(FailedJob::class);
            foreach ($failedJobs as $failedJob) {
                if ($failedJob instanceof FailedJob) {
                    $this->store->delete($failedJob);
                }
            }

            return count($failedJobs);
        });
    }
}
