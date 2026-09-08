<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\WarningReason;
use App\Domain\Repositories\WarningReasonRepositoryInterface as LegacyWarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;

class DatabaseWarningReasonRepository implements WarningReasonRepositoryInterface, LegacyWarningReasonRepositoryInterface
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

    public function findAll(): array
    {
        $records = $this->entityStore->findBy(WarningReason::class, [], ['id' => 'ASC']);
        return array_map(static fn (WarningReason $r): array => (array)$r, $records);
    }

    public function findById(int $id): ?object
    {
        $record = $this->entityStore->find(WarningReason::class, $id);
        return $record !== null ? (object)(array)$record : null;
    }

    public function save(object $reason): void
    {
        $data = (array)$reason;
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        $record = $id !== null ? $this->entityStore->find(WarningReason::class, $id) : null;

        if (!($record instanceof WarningReason)) {
            $record = new WarningReason();
        }

        $record->title = (string)($data['title'] ?? '');
        $record->points = (int)($data['points'] ?? 10);
        $record->duration_days = (int)($data['duration_days'] ?? 30);
        $record->is_active = !empty($data['is_active']);
        if ($record->created_at === '') {
            $record->created_at = (string)($data['created_at'] ?? date('Y-m-d H:i:s'));
        }

        $this->entityStore->save($record);
        if ($reason instanceof WarningReason || $reason instanceof \stdClass) {
            $reason->id = $record->id;
        }
    }

    public function delete(object $reason): void
    {
        $this->entityStore->delete($reason);
        $this->entityStore->flush();
    }
}
