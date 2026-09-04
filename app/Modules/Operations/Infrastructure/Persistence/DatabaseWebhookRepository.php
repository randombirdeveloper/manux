<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Webhook;
use App\Domain\Repositories\WebhookRepositoryInterface as DomainWebhookRepositoryInterface;
use App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface;

class DatabaseWebhookRepository implements WebhookRepositoryInterface, DomainWebhookRepositoryInterface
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

    public function find(int $id): ?object
    {
        return $this->entityStore->find(Webhook::class, $id);
    }

    public function findByEvent(string $eventType): array
    {
        $all = $this->findAll();
        $filtered = [];
        foreach ($all as $webhook) {
            if ($webhook instanceof Webhook) {
                $events = array_filter(array_map('trim', explode(',', (string)$webhook->event)));
                if (in_array($eventType, $events, true) || in_array('*', $events, true)) {
                    $filtered[] = $webhook;
                }
            }
        }
        return $filtered;
    }

    public function findAll(): array
    {
        return $this->entityStore->findBy(Webhook::class, [], ['id' => 'DESC']);
    }

    public function save(object $webhook): void
    {
        $this->entityStore->save($webhook);
    }

    public function delete(object $webhook): void
    {
        $this->entityStore->delete($webhook);
    }
}
