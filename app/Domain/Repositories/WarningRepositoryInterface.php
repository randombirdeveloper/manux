<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface WarningRepositoryInterface
{
    public function findByUser(int $userId): array;

    public function activePoints(int $userId): int;

    public function save(object $warning): void;
}
