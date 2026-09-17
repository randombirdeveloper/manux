<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Repositories\WarningRepositoryInterface as LegacyWarningRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Plugins\WarningSystemPlugin\Entities\UserWarning;

class DatabaseWarningRepository implements WarningRepositoryInterface, LegacyWarningRepositoryInterface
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

    public function findByUser(int $userId): array
    {
        return $this->entityStore->findBy(UserWarning::class, ['user_id' => $userId]);
    }

    public function activePoints(int $userId): int
    {
        $now = date('Y-m-d H:i:s');
        $warnings = $this->entityStore->findBy(UserWarning::class, [
            'user_id' => $userId,
        ]);

        $total = 0;
        foreach ($warnings as $w) {
            $status = is_object($w) ? ($w->status ?? null) : null;
            if ($status !== 1 && $status !== '1' && $status !== 'active') {
                continue;
            }
            if ($w instanceof UserWarning) {
                if ($w->expires_at === null || $w->expires_at === '' || $w->expires_at > $now) {
                    $total += (int)$w->points;
                }
            } elseif (is_object($w)) {
                $expiresAt = $w->expires_at ?? null;
                if ($expiresAt === null || $expiresAt === '' || $expiresAt > $now) {
                    $total += (int)($w->points ?? 0);
                }
            }
        }
        return $total;
    }

    public function save(object $warning): void
    {
        $this->entityStore->save($warning);
    }

    public function findById(int $id): ?object
    {
        return $this->entityStore->find(UserWarning::class, $id);
    }

    public function all(): array
    {
        return $this->entityStore->findBy(UserWarning::class, [], ['id' => 'DESC']);
    }
}
