<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\OutboxMessage;

interface OutboxRepositoryInterface
{
    public function findPending(int $limit = 50): array;

    public function markAsPublished(int $id): void;

    public function markAsFailed(int $id, string $error): void;

    public function save(OutboxMessage $message): void;
}
