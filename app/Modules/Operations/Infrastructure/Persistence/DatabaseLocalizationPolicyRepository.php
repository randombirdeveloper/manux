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
    private static ?\WeakMap $policyCache = null;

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
        self::$policyCache ??= new \WeakMap();
        $storeCache = self::$policyCache[$this->entityStore] ?? [];
        if (array_key_exists($tenantId, $storeCache)) {
            return $storeCache[$tenantId];
        }

        try {
            $result = $this->entityStore->findOneBy(LocalizationPolicy::class, ['tenant_id' => $tenantId]);
            $policy = $result instanceof LocalizationPolicy ? $result : null;
        } catch (Throwable) {
            $policy = null;
        }

        $storeCache[$tenantId] = $policy;
        self::$policyCache[$this->entityStore] = $storeCache;

        return $policy;
    }

    public function save(LocalizationPolicy $policy): void
    {
        $policy->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($policy);
        self::$policyCache = new \WeakMap();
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
        } catch (Throwable) {
            $aliases = [];
        }
        foreach ($aliases as $alias) {
            if ($alias instanceof RouteAlias && (empty($patterns) || in_array($alias->source_path_pattern, $patterns, true))) {
                $alias->is_active = 0;
                $this->entityStore->save($alias);
            }
        }
    }
}
