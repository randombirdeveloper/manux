<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

use Throwable;

interface OutboxRepositoryInterface
{
    public function append(string $eventType, array $payload, int|string $tenantId = 1): object;

    public function fetchPending(int $limit = 50): array;

    public function claimNext(
        int $batchSize = 50,
        int $leaseSeconds = 120,
        ?string $claimToken = null,
        int|string|null $tenantId = null,
        ?string $eventType = null
    ): array;

    public function renewLease(int $id, string $claimToken, int $leaseSeconds = 30): bool;

    public function complete(int $id, string $claimToken): bool;

    public function completeBatch(array $claims): int;

    public function fail(
        int $id,
        string $claimToken,
        Throwable|string $error,
        bool $isDeadLetter = false,
        int $retryDelaySeconds = 5
    ): bool;

    public function recordConsumerAck(int|string $tenantId, string $eventId, string $consumerKey): bool;

    public function isConsumerAcked(int|string $tenantId, string $eventId, string $consumerKey): bool;

    public function getAckedConsumersForEvents(int|string $tenantId, array $eventIds): array;

    public function markProcessed(int $id): void;

    public function markFailed(int $id, string $error): void;

    public function find(int $id): ?object;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function save(object $message): void;

    public function delete(object $message): void;

    public function retry(int $id): bool;

    public function purgeProcessed(int $batchSize = 100): int;

    public function exists(array $criteria = []): bool;
}
