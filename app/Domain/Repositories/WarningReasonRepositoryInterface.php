<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface WarningReasonRepositoryInterface
{
    public function findAll(): array;

    public function findById(int $id): ?object;

    public function save(object $reason): void;
}
