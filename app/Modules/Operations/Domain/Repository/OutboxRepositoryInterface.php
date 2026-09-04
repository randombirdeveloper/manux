<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

interface OutboxRepositoryInterface
{
    public function append(string $eventType, array $payload, int $tenantId = 1): object;

    public function fetchPending(int $limit = 50): array;

    public function markProcessed(int $id): void;

    public function markFailed(int $id, string $error): void;

    public function find(int $id): ?object;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function save(object $message): void;

    public function delete(object $message): void;

    public function retry(int $id): bool;

    public function purgeProcessed(): int;

    public function exists(array $criteria = []): bool;
}
