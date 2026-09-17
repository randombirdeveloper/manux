<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\ModerationAction;
use App\Domain\Repositories\ModerationActionRepositoryInterface;

class DatabaseModerationActionRepository implements ModerationActionRepositoryInterface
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

    public function findByReport(int $reportId, string|int $tenantId = 'default'): array
    {
        $actions = $this->entityStore->findBy(
            ModerationAction::class,
            [
                'report_id' => $reportId,
                'tenant_id' => (string)$tenantId,
            ],
            ['id' => 'ASC']
        );
        return $actions;
    }

    public function save(ModerationAction $action): ModerationAction
    {
        $this->entityStore->save($action);
        return $action;
    }
}
