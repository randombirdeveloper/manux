<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EndpointOverrideRepositoryInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ServiceEndpointOverride;

class DatabaseEndpointOverrideRepository implements EndpointOverrideRepositoryInterface
{
    private ?EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function findOverride(string $serviceKey, string $endpointKey, ?int $tenantId = null): ?ServiceEndpointOverride
    {
        if ($this->entityStore === null) {
            return null;
        }

        if ($tenantId !== null && $tenantId > 0) {
            $tenantResults = $this->entityStore->findBy(ServiceEndpointOverride::class, [
                'tenant_id' => $tenantId,
                'service_key' => $serviceKey,
                'endpoint_key' => $endpointKey,
                'is_enabled' => true,
            ], [], 1);

            if (!empty($tenantResults[0])) {
                return $tenantResults[0];
            }
        }

        $globalResults = $this->entityStore->findBy(ServiceEndpointOverride::class, [
            'tenant_id' => null,
            'service_key' => $serviceKey,
            'endpoint_key' => $endpointKey,
            'is_enabled' => true,
        ], [], 1);

        return $globalResults[0] ?? null;
    }

    public function findByService(string $serviceKey, ?int $tenantId = null): array
    {
        if ($this->entityStore === null) {
            return [];
        }

        $criteria = ['service_key' => $serviceKey];
        if ($tenantId !== null) {
            $criteria['tenant_id'] = $tenantId;
        }

        return $this->entityStore->findBy(ServiceEndpointOverride::class, $criteria);
    }

    public function save(ServiceEndpointOverride $override): void
    {
        $this->entityStore?->save($override);
    }

    public function delete(int $id): bool
    {
        if ($this->entityStore === null) {
            return false;
        }

        $this->entityStore->deleteWhere(ServiceEndpointOverride::class, ['id' => $id]);
        return true;
    }

    public function getRevision(?int $tenantId = null): int
    {
        if ($this->entityStore === null) {
            return 1;
        }

        $criteria = [];
        if ($tenantId !== null) {
            $criteria['tenant_id'] = $tenantId;
        }

        $items = $this->entityStore->findBy(ServiceEndpointOverride::class, $criteria);
        $maxVersion = 1;
        foreach ($items as $item) {
            if ($item instanceof ServiceEndpointOverride && $item->version > $maxVersion) {
                $maxVersion = $item->version;
            }
        }

        return $maxVersion;
    }
}
