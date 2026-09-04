<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

use App\Domain\Entities\FailedJob;

interface FailedJobRepositoryInterface
{
    public function findById(int $id): ?FailedJob;

    public function findRecent(int $limit): array;

    public function count(): int;

    public function all(): array;

    public function save(FailedJob $failedJob): void;

    public function delete(FailedJob $failedJob): void;

    public function purge(): int;
}
