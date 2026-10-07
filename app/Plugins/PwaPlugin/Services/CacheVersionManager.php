<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin\Services;

use App\Plugins\PwaPlugin\Infrastructure\Persistence\PwaOfflineSyncRepository;

final class CacheVersionManager
{
    private PwaOfflineSyncRepository $repository;
    private string $cacheVersion;

    public function __construct(?PwaOfflineSyncRepository $repository = null, string $cacheVersion = 'v2.1.0')
    {
        $this->repository = $repository ?? new PwaOfflineSyncRepository();
        $this->cacheVersion = $cacheVersion;
    }

    public function getCacheManifest(): array
    {
        return [
            'version' => $this->cacheVersion,
            'revision' => date('YmdHis'),
            'precache_urls' => [
                '/',
                '/manifest.json',
                endpoint_resolve('api.v1.pwa.cache_manifest'),
            ],
            'strategies' => [
                [
                    'pattern' => '^/api/v1/',
                    'strategy' => 'network_first',
                    'max_age_seconds' => 300,
                ],
                [
                    'pattern' => '^/assets/',
                    'strategy' => 'cache_first',
                    'max_age_seconds' => 86400 * 30,
                ],
                [
                    'pattern' => '^/',
                    'strategy' => 'stale_while_revalidate',
                    'max_age_seconds' => 3600,
                ],
            ],
        ];
    }

    public function getStorageStats(int $userId, string $tenantId = 'default'): array
    {
        $counts = $this->repository->getStorageCounts($userId, $tenantId);
        $pendingCount = $counts['pending'];
        $syncedCount = $counts['synced'];

        return [
            'cache_version' => $this->cacheVersion,
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'pending_actions_count' => $pendingCount,
            'synced_actions_count' => $syncedCount,
            'status' => $pendingCount > 50 ? 'warning' : 'healthy',
            'recommended_quota_mb' => 50,
        ];
    }
}
