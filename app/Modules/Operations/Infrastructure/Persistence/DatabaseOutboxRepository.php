<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;
use App\Domain\Repositories\OutboxRepositoryInterface as LegacyOutboxRepositoryInterface;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;

final class DatabaseOutboxRepository implements OutboxRepositoryInterface, LegacyOutboxRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function append(string $eventType, array $payload, int $tenantId = 1): object
    {
        $message = new OutboxMessage();
        $message->event_name = $eventType;
        $message->payload = (string)json_encode($payload, JSON_UNESCAPED_UNICODE);
        $message->setStatus(OutboxStatus::PENDING);
        $message->tenant_id = $tenantId;
        $this->entityStore->persist($message);
        $this->entityStore->flush();
        return $message;
    }

    public function fetchPending(int $limit = 50): array
    {
        return $this->entityStore->findBy(OutboxMessage::class, ['status' => OutboxStatus::PENDING->value], ['id' => 'ASC'], $limit);
    }

    public function markProcessed(int $id): void
    {
        $msg = $this->entityStore->find(OutboxMessage::class, $id);
        if ($msg instanceof OutboxMessage) {
            $msg->setStatus(OutboxStatus::PROCESSED);
            $msg->processed_at = date('Y-m-d H:i:s');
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
        $msg->setStatus(OutboxStatus::PENDING);
        $this->save($msg);
        return true;
    }

    public function purgeProcessed(): int
    {
        $all = $this->findBy([]);
        $count = 0;
        foreach ($all as $msg) {
            if ($msg instanceof OutboxMessage && !empty($msg->processed_at)) {
                $this->delete($msg);
                $count++;
            }
        }
        return $count;
    }

    public function exists(array $criteria = []): bool
    {
        return $this->entityStore->exists(OutboxMessage::class, $criteria);
    }
}
