<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\CommunityFeature;
use App\Domain\Repositories\CommunityFeatureRepositoryInterface;

final class DatabaseCommunityFeatureRepository implements CommunityFeatureRepositoryInterface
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

    public function isEnabled(string $featureKey, string $tenantId = 'default'): bool
    {
        $feature = $this->entityStore->findOneBy(CommunityFeature::class, [
            'tenant_id' => $tenantId,
            'feature_key' => $featureKey,
        ]);

        return $feature instanceof CommunityFeature && (int)$feature->is_enabled === 1;
    }

    public function setFeature(string $featureKey, bool $enabled, string $tenantId = 'default'): void
    {
        $feature = $this->entityStore->findOneBy(CommunityFeature::class, [
            'tenant_id' => $tenantId,
            'feature_key' => $featureKey,
        ]);

        if (!$feature instanceof CommunityFeature) {
            $feature = new CommunityFeature();
            $feature->tenant_id = $tenantId;
            $feature->feature_key = $featureKey;
        }

        $feature->is_enabled = $enabled ? 1 : 0;
        $feature->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($feature);
    }
}
