<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;
use App\Domain\Repositories\OutboxRepositoryInterface as LegacyOutboxRepositoryInterface;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use PDO;
use Throwable;

final class DatabaseOutboxRepository implements OutboxRepositoryInterface, LegacyOutboxRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private ?Connection $connection = null;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
            if ($entityStoreOrConnection instanceof EntityManager) {
                $this->connection = $entityStoreOrConnection->getConnection();
            }
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->connection = $entityStoreOrConnection;
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } else {
            $this->connection = Connection::getSharedInstance() ?? new Connection();
            $this->entityStore = new EntityManager($this->connection);
        }
    }

    private function getPdo(): PDO|MemoryPdo
    {
        return $this->connection !== null ? $this->connection->getPdo() : (new Connection())->getPdo();
    }

    public function append(string $eventType, array $payload, int|string $tenantId = 1): object
    {
        $message = new OutboxMessage();
        $message->event_name = $eventType;
        $message->setEventType($eventType);
        $message->payload = (string)json_encode($payload, JSON_UNESCAPED_UNICODE);
        $message->setStatus(OutboxStatus::PENDING);
        $message->tenant_id = $tenantId;
        $this->entityStore->persist($message);
        $this->entityStore->flush();
        return $message;
    }

    public function fetchPending(int $limit = 50): array
    {
        $pending = $this->entityStore->findBy(OutboxMessage::class, ['status' => OutboxStatus::PENDING->value], ['id' => 'ASC'], $limit);
        return !empty($pending) ? $pending : $this->entityStore->findBy(OutboxMessage::class, ['status' => 'pending'], ['id' => 'ASC'], $limit);
    }

    public function claimNext(
        int $batchSize = 50,
        int $leaseSeconds = 120,
        ?string $claimToken = null,
        int|string|null $tenantId = null,
        ?string $eventType = null
    ): array {
        $token = $claimToken ?? bin2hex(random_bytes(16));
        $now = date('Y-m-d H:i:s');
        $leaseExpiresAt = date('Y-m-d H:i:s', time() + $leaseSeconds);

        $claimedIds = OutboxPdoClaimHelper::claimNext($this->getPdo(), $batchSize, $leaseSeconds, $token, $tenantId, $eventType);
        if ($claimedIds === null) {
            $pending = $this->fetchPending($batchSize);
            $claimed = [];
            foreach ($pending as $msg) {
                if ($msg instanceof OutboxMessage && $msg->id !== null) {
                    if ($tenantId !== null && (string)$msg->tenant_id !== (string)$tenantId) {
                        continue;
                    }
                    if ($eventType !== null && $eventType !== '' && $msg->getEventType() !== $eventType) {
                        continue;
                    }
                    if ($msg->available_at !== null && $msg->available_at > $now) {
                        continue;
                    }
                    $msg->setStatus(OutboxStatus::PROCESSING);
                    $msg->claim_token = $token;
                    $msg->lease_expires_at = $leaseExpiresAt;
                    $msg->attempts = ((int)$msg->attempts) + 1;
                    $this->save($msg);
                    $claimed[] = $msg;
                }
            }
            return $claimed;
        }

        $claimed = [];
        foreach ($claimedIds as $id) {
            $this->clearIdentityMap();
            $msg = $this->find($id);
            if ($msg instanceof OutboxMessage) {
                $msg->setStatus(OutboxStatus::PROCESSING);
                $msg->claim_token = $token;
                $msg->lease_expires_at = $leaseExpiresAt;
                $claimed[] = $msg;
            }
        }
        return $claimed;
    }

    private function clearIdentityMap(): void
    {
        if ($this->entityStore instanceof EntityManager) {
            $this->entityStore->clear();
        }
    }

    private function getNativePdo(): ?PDO
    {
        $pdo = $this->getPdo();
        return $pdo instanceof PDO ? $pdo : null;
    }

    private function isValidClaim(OutboxMessage $message, string $claimToken): bool
    {
        return $message->claim_token === $claimToken
            && $message->getStatus() === OutboxStatus::PROCESSING;
    }

    public function renewLease(int $id, string $claimToken, int $leaseSeconds = 30): bool
    {
        if (($pdo = $this->getNativePdo()) !== null) {
            $updated = OutboxPdoClaimHelper::renewLease($pdo, $id, $claimToken, $leaseSeconds);
            if ($updated) {
                $this->clearIdentityMap();
            }
            return $updated;
        }
        $msg = $this->find($id);
        if ($msg instanceof OutboxMessage && $this->isValidClaim($msg, $claimToken)) {
            $msg->lease_expires_at = date('Y-m-d H:i:s', time() + $leaseSeconds);
            $this->save($msg);
            return true;
        }
        return false;
    }

    public function complete(int $id, string $claimToken): bool
    {
        if (($pdo = $this->getNativePdo()) !== null) {
            $updated = OutboxPdoClaimHelper::complete($pdo, $id, $claimToken);
            if ($updated) {
                $this->clearIdentityMap();
            }
            return $updated;
        }
        $msg = $this->find($id);
        if ($msg instanceof OutboxMessage && $this->isValidClaim($msg, $claimToken)) {
            $msg->setStatus(OutboxStatus::PROCESSED);
            $msg->processed_at = date('Y-m-d H:i:s');
            $msg->claim_token = null;
            $msg->lease_expires_at = null;
            $this->save($msg);
            return true;
        }
        return false;
    }

    public function fail(int $id, string $claimToken, Throwable|string $error, bool $isDeadLetter = false, int $retryDelaySeconds = 5): bool
    {
        $msgStr = $error instanceof Throwable ? $error->getMessage() : (string)$error;
        $errCls = $error instanceof Throwable ? get_class($error) : 'Exception';
        $status = $isDeadLetter ? OutboxStatus::DEAD_LETTER->value : OutboxStatus::PENDING->value;
        $avail = $isDeadLetter ? null : date('Y-m-d H:i:s', time() + $retryDelaySeconds);

        if (($pdo = $this->getNativePdo()) !== null) {
            $updated = OutboxPdoClaimHelper::fail($pdo, $id, $claimToken, $msgStr, $errCls, $status, $avail);
            if ($updated) {
                $this->clearIdentityMap();
            }
            return $updated;
        }
        $msg = $this->find($id);
        if ($msg instanceof OutboxMessage && $this->isValidClaim($msg, $claimToken)) {
            $msg->setStatus($isDeadLetter ? OutboxStatus::DEAD_LETTER : OutboxStatus::PENDING);
            $msg->error = $msgStr;
            $msg->error_class = $errCls;
            $msg->available_at = $avail;
            $msg->claim_token = null;
            $msg->lease_expires_at = null;
            $this->save($msg);
            return true;
        }
        return false;
    }

    public function recordConsumerAck(int|string $tenantId, string $eventId, string $consumerKey): bool
    {
        return OutboxPdoClaimHelper::recordConsumerAck($this->getPdo(), $tenantId, $eventId, $consumerKey);
    }

    public function isConsumerAcked(int|string $tenantId, string $eventId, string $consumerKey): bool
    {
        return OutboxPdoClaimHelper::isConsumerAcked($this->getPdo(), $tenantId, $eventId, $consumerKey);
    }

    public function markProcessed(int $id): void
    {
        $msg = $this->entityStore->find(OutboxMessage::class, $id);
        if ($msg instanceof OutboxMessage) {
            $msg->setStatus(OutboxStatus::PROCESSED);
            $msg->processed_at = date('Y-m-d H:i:s');
            $msg->claim_token = null;
            $msg->lease_expires_at = null;
            $this->entityStore->persist($msg);
            $this->entityStore->flush();
        }
    }

    public function markFailed(int $id, string $error): void
    {
        $msg = $this->entityStore->find(OutboxMessage::class, $id);
        if ($msg instanceof OutboxMessage) {
            $msg->setStatus(OutboxStatus::FAILED);
            $msg->error = $error;
            $msg->claim_token = null;
            $msg->lease_expires_at = null;
            $this->entityStore->persist($msg);
            $this->entityStore->flush();
        }
    }

    public function find(int $id): ?object
    {
        return $this->entityStore->find(OutboxMessage::class, $id);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->entityStore->findBy(OutboxMessage::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function save(object $message): void
    {
        $this->entityStore->persist($message);
        $this->entityStore->flush();
    }

    public function delete(object $message): void
    {
        $this->entityStore->remove($message);
        $this->entityStore->flush();
    }

    public function retry(int $id): bool
    {
        $msg = $this->find($id);
        if (!$msg instanceof OutboxMessage) {
            return false;
        }

        $msg->processed_at = null;
        $msg->error = null;
        $msg->error_class = null;
        $msg->attempts = 0;
        $msg->claim_token = null;
        $msg->lease_expires_at = null;
        $msg->available_at = null;
        $msg->setStatus(OutboxStatus::PENDING);
        $this->save($msg);
        return true;
    }

    public function purgeProcessed(int $batchSize = 100): int
    {
        $all = $this->findBy([], ['id' => 'ASC'], $batchSize);
        $count = 0;
        foreach ($all as $msg) {
            if ($msg instanceof OutboxMessage && (!empty($msg->processed_at) || $msg->getStatus() === OutboxStatus::PROCESSED || $msg->status === 'processed' || $msg->status === 1)) {
                $this->entityStore->remove($msg);
                $count++;
            }
        }
        if ($count > 0) {
            $this->entityStore->flush();
        }
        return $count;
    }

    public function exists(array $criteria = []): bool
    {
        return $this->entityStore->exists(OutboxMessage::class, $criteria);
    }
}
