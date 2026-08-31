<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Domain\Entities\FailedJob;

interface FailedJobRepositoryInterface
{
    public function findById(int $id): ?FailedJob;

    public function findRecent(int $limit): array;

    public function count(): int;

    public function save(FailedJob $failedJob): void;

    public function delete(FailedJob $failedJob): void;

    public function purge(): int;
}
