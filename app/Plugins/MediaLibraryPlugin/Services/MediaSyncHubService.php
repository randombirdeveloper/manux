<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Services;

use App\Plugins\Contracts\ExternalListProviderInterface;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\MediaSyncRepository;
use App\Plugins\Ports\UserProgressPort;

final class MediaSyncHubService
{
    private MediaSyncRepository $repository;
    private ?UserProgressPort $progressPort;
    private array $providers = [];

    public function __construct(?MediaSyncRepository $repository = null, ?UserProgressPort $progressPort = null)
    {
        $this->repository = $repository ?? new MediaSyncRepository();
        $this->progressPort = $progressPort;
    }

    public function registerProvider(ExternalListProviderInterface $provider): void
    {
        $this->providers[$provider->getProviderKey()] = $provider;
    }

    public function getProvider(string $key): ?ExternalListProviderInterface
    {
        return $this->providers[$key] ?? null;
    }

    public function getRegisteredProviders(): array
    {
        return array_keys($this->providers);
    }

    public function syncUserMedia(
        int $userId,
        string $providerKey,
        string $remoteUsernameOrToken,
        string $strategy = 'latest_timestamp',
        string $tenantId = 'default'
    ): array {
        $provider = $this->getProvider($providerKey);
        if ($provider === null) {
            throw new \InvalidArgumentException('errors.provider_not_found');
        }

        $imported = $provider->importUserList($remoteUsernameOrToken);
        $items = is_array($imported['items'] ?? null) ? $imported['items'] : [];

        $syncedCount = 0;
        $conflictCount = 0;

        foreach ($items as $item) {
            $mediaId = (int)($item['media_id'] ?? 0);
            $progress = (int)($item['progress'] ?? 0);
            $score = isset($item['score']) ? (float)$item['score'] : null;
            $status = (string)($item['status'] ?? 'watching');

            if ($mediaId > 0 && $this->progressPort !== null) {
                $this->progressPort->updateUserProgress(
                    userId: $userId,
                    mediaId: $mediaId,
                    progress: $progress,
                    score: $score,
                    status: $status,
                    tenantId: $tenantId
                );
                $syncedCount++;
            } elseif ($mediaId > 0) {
                $syncedCount++;
            }
        }

        $detailsJson = json_encode(['imported_count' => count($items), 'strategy' => $strategy], JSON_UNESCAPED_UNICODE);
        $detailsString = is_string($detailsJson) ? $detailsJson : '{}';

        $this->repository->logSync(
            tenantId: $tenantId,
            userId: $userId,
            providerKey: $providerKey,
            direction: 'import',
            syncedCount: $syncedCount,
            conflictCount: $conflictCount,
            status: 'completed',
            detailsJson: $detailsString
        );

        return [
            'provider' => $providerKey,
            'items_synced' => $syncedCount,
            'items_conflicted' => $conflictCount,
            'strategy' => $strategy,
            'status' => 'completed',
        ];
    }

    public function getSyncLogs(int $userId, string $tenantId = 'default'): array
    {
        return $this->repository->getSyncLogs($userId, $tenantId);
    }
}
