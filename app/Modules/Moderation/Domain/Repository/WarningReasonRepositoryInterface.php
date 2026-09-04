<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Domain\Repository;

interface WarningReasonRepositoryInterface
{
    public function findAll(): array;

    public function findById(int $id): ?object;

    public function save(object $reason): void;

    public function delete(object $reason): void;
}
