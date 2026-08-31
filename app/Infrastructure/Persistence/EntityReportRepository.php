<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\ReportRepositoryInterface;
use App\Domain\Entities\Report;

final class EntityReportRepository implements ReportRepositoryInterface
{
    public function __construct(private EntityStoreInterface $store)
    {
    }

    public function save(Report $report): void
    {
        $this->store->save($report);
    }

    public function findById(int $id): ?Report
    {
        $report = $this->store->find(Report::class, $id);

        return $report instanceof Report ? $report : null;
    }

    public function findPending(): array
    {
        return $this->store->findBy(Report::class, ['status' => 'pending'], ['id' => 'DESC']);
    }
}
