<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\ReportRepositoryInterface as ContractReportRepositoryInterface;
use App\Domain\Entities\Report;
use App\Domain\Repositories\ReportRepositoryInterface as LegacyReportRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;

final class EntityReportRepository implements ReportRepositoryInterface, LegacyReportRepositoryInterface, ContractReportRepositoryInterface
{
    public function __construct(private EntityStoreInterface $store)
    {
    }

    public function find(int $id): ?Report
    {
        return $this->findById($id);
    }

    public function findById(int $id): ?Report
    {
        $report = $this->store->find(Report::class, $id);

        return $report instanceof Report ? $report : null;
    }

    public function findAll(): array
    {
        return $this->store->findAll(Report::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->store->findBy(Report::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Report
    {
        $res = $this->findBy($criteria, null, 1);
        return $res[0] ?? null;
    }

    public function save(object $report): void
    {
        $this->store->save($report);
    }

    public function delete(object $report): void
    {
        $this->store->delete($report);
    }

    public function findPending(int $limit = 50, int $offset = 0): array
    {
        return $this->store->findBy(Report::class, ['status' => \App\Domain\Enums\ReportStatus::PENDING->value], ['id' => 'DESC'], $limit, $offset);
    }

    public function findByReportedUser(int $userId): array
    {
        return $this->store->findBy(Report::class, ['reported_user_id' => $userId], ['id' => 'DESC']);
    }

    public function countPending(): int
    {
        return $this->count(['status' => \App\Domain\Enums\ReportStatus::PENDING->value]);
    }

    public function count(array $criteria = []): int
    {
        return $this->store->count(Report::class, $criteria);
    }
}
