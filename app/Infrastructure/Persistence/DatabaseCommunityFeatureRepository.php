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

    public function __construct(object|null $entityStoreOrConnection = null)
    {
        $this->entityStore = self::resolveEntityStore($entityStoreOrConnection);
    }

    public static function resolveEntityStore(object|null $entityStoreOrConnection = null): EntityStoreInterface
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            return $entityStoreOrConnection;
        }
        if ($entityStoreOrConnection instanceof Connection) {
            return new EntityManager($entityStoreOrConnection);
        }
        if (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            return app(EntityStoreInterface::class);
        }
        return new EntityManager();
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
