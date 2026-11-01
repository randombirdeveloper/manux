<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Domain\Repository;

use App\Domain\Entities\Report;
use App\Domain\Repositories\RepositoryInterface;

interface ReportRepositoryInterface extends RepositoryInterface
{
    public function findById(int $id): ?Report;

    public function findPending(int $limit = 50, int $offset = 0): array;

    public function findByReportedUser(int $userId): array;

    public function countPending(): int;

    public function count(array $criteria = []): int;
}
