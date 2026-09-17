<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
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
        $stmt = $this->pdo->prepare('SELECT * FROM media_provider_cache WHERE provider = :provider AND provider_item_id = :provider_item_id AND media_type = :media_type LIMIT 1');
        $stmt->execute([
            'provider' => $provider,
            'provider_item_id' => $providerItemId,
            'media_type' => $mediaType,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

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

        $stmtCheck = $this->pdo->prepare('SELECT id FROM media_provider_cache WHERE provider = :provider AND provider_item_id = :provider_item_id AND media_type = :media_type LIMIT 1');
        $stmtCheck->execute([
            'provider' => $provider,
            'provider_item_id' => $providerItemId,
            'media_type' => $mediaType,
        ]);
        $existingId = $stmtCheck->fetchColumn();

        if ($existingId !== false) {
            $stmtUpdate = $this->pdo->prepare('UPDATE media_provider_cache SET payload_json = :payload_json, expires_at = :expires_at, created_at = :created_at WHERE id = :id');
            $stmtUpdate->execute([
                'payload_json' => $payloadJson,
                'expires_at' => $expiresAt,
                'created_at' => $createdAt,
                'id' => (int)$existingId,
            ]);
        } else {
            $stmtInsert = $this->pdo->prepare('INSERT INTO media_provider_cache (
                provider, provider_item_id, media_type, payload_json, expires_at, created_at
            ) VALUES (
                :provider, :provider_item_id, :media_type, :payload_json, :expires_at, :created_at
            )');
            $stmtInsert->execute([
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
        $stmt = $this->pdo->prepare('DELETE FROM media_provider_cache WHERE provider = :provider AND provider_item_id = :provider_item_id AND media_type = :media_type');
        return $stmt->execute([
            'provider' => $provider,
            'provider_item_id' => $providerItemId,
            'media_type' => $mediaType,
        ]);
    }

    public function clearExpired(): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('DELETE FROM media_provider_cache WHERE expires_at < :now');
        $stmt->execute(['now' => $now]);

        return $stmt->rowCount();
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
