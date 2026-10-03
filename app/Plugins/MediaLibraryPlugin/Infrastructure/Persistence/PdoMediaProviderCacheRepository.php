<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaProviderCache;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaProviderCacheRepositoryInterface;
use PDO;

class PdoMediaProviderCacheRepository implements MediaProviderCacheRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function get(string $provider, string $providerItemId, string $mediaType): ?MediaProviderCache
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_provider_cache')
            ->where('provider', '=', $provider)
            ->where('provider_item_id', '=', $providerItemId)
            ->where('media_type', '=', $mediaType)
            ->first();

        if (!$row) {
            return null;
        }

        $cache = $this->hydrate($row);
        if ($cache->isExpired()) {
            $this->delete($provider, $providerItemId, $mediaType);
            return null;
        }

        return $cache;
    }

    public function set(string $provider, string $providerItemId, string $mediaType, array $payload, int $ttlSeconds = 86400): void
    {
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);
        $createdAt = date('Y-m-d H:i:s');
        $payloadJson = json_encode($payload);

        $existingId = (new QueryBuilder($this->pdo))
            ->table('media_provider_cache')
            ->where('provider', '=', $provider)
            ->where('provider_item_id', '=', $providerItemId)
            ->where('media_type', '=', $mediaType)
            ->value('id');

        if ($existingId !== null) {
            (new QueryBuilder($this->pdo))
                ->table('media_provider_cache')
                ->where('id', '=', (int)$existingId)
                ->update([
                    'payload_json' => $payloadJson,
                    'expires_at' => $expiresAt,
                    'created_at' => $createdAt,
                ]);
        } else {
            (new QueryBuilder($this->pdo))
                ->table('media_provider_cache')
                ->insert([
                    'provider' => $provider,
                    'provider_item_id' => $providerItemId,
                    'media_type' => $mediaType,
                    'payload_json' => $payloadJson,
                    'expires_at' => $expiresAt,
                    'created_at' => $createdAt,
                ]);
        }
    }

    public function delete(string $provider, string $providerItemId, string $mediaType): bool
    {
        (new QueryBuilder($this->pdo))
            ->table('media_provider_cache')
            ->where('provider', '=', $provider)
            ->where('provider_item_id', '=', $providerItemId)
            ->where('media_type', '=', $mediaType)
            ->delete();

        return true;
    }

    public function clearExpired(): int
    {
        $now = date('Y-m-d H:i:s');
        return (new QueryBuilder($this->pdo))
            ->table('media_provider_cache')
            ->where('expires_at', '<', $now)
            ->delete();
    }

    private function hydrate(array $row): MediaProviderCache
    {
        return new MediaProviderCache(
            (int)$row['id'],
            (string)$row['provider'],
            (string)$row['provider_item_id'],
            (string)$row['media_type'],
            !empty($row['payload_json']) ? json_decode((string)$row['payload_json'], true) : [],
            (string)$row['expires_at'],
            (string)$row['created_at']
        );
    }
}
