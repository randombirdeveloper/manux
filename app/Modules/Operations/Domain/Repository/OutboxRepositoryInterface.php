<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

interface OutboxRepositoryInterface
{
    public function append(string $eventType, array $payload, int $tenantId = 1): object;

    public function fetchPending(int $limit = 50): array;

    public function markProcessed(int $id): void;

    public function markFailed(int $id, string $error): void;
}
