<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\LocalizationPolicy;
use App\Domain\Entities\RouteAlias;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use PDO;
use Throwable;

class DatabaseLocalizationPolicyRepository implements LocalizationPolicyRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private Connection $connection;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
            if ($entityStoreOrConnection instanceof EntityManager) {
                $this->connection = $entityStoreOrConnection->getConnection();
            } else {
                $this->connection = new Connection();
            }
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->connection = $entityStoreOrConnection;
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
            if ($this->entityStore instanceof EntityManager) {
                $this->connection = $this->entityStore->getConnection();
            } else {
                $this->connection = new Connection();
            }
        } else {
            $this->connection = new Connection();
            $this->entityStore = new EntityManager($this->connection);
        }
    }

    public function findByTenantId(string $tenantId): ?LocalizationPolicy
    {
        try {
            $result = $this->entityStore->findOneBy(LocalizationPolicy::class, ['tenant_id' => $tenantId]);
            return $result instanceof LocalizationPolicy ? $result : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function save(LocalizationPolicy $policy): void
    {
        $policy->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($policy);
    }

    public function findAliases(string $tenantId, bool $activeOnly = true): array
    {
        try {
            $criteria = ['tenant_id' => $tenantId];
            if ($activeOnly) {
                $criteria['is_active'] = 1;
            }
            $results = $this->entityStore->findBy(RouteAlias::class, $criteria, ['id' => 'ASC']);
            return array_filter($results, fn ($item) => $item instanceof RouteAlias);
        } catch (Throwable) {
            return [];
        }
    }

    public function saveAliases(array $aliases): void
    {
        foreach ($aliases as $alias) {
            if ($alias instanceof RouteAlias) {
                $this->entityStore->save($alias);
            }
        }
    }

    public function saveAlias(RouteAlias $alias): void
    {
        $this->saveAliases([$alias]);
    }

    public function deactivateAliases(string $tenantId, array $patterns = []): void
    {
        try {
            $aliases = $this->entityStore->findBy(RouteAlias::class, ['tenant_id' => $tenantId]);
            foreach ($aliases as $alias) {
                if ($alias instanceof RouteAlias) {
                    if (empty($patterns) || in_array($alias->source_path_pattern, $patterns, true)) {
                        $alias->is_active = 0;
                        $this->entityStore->save($alias);
                    }
                }
            }
        } catch (Throwable) {
            return;
        }
    }
}
