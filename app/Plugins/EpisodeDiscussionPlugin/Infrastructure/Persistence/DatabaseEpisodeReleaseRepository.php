<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\EpisodeDiscussionPlugin\Repositories\EpisodeReleaseRepositoryInterface;
use PDO;

final class DatabaseEpisodeReleaseRepository implements EpisodeReleaseRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(PDO|MemoryPdo|null $pdo = null)
    {
        $this->pdo = $pdo ?? (Connection::getSharedInstance() ?? new Connection())->getPdo();
    }

    public function getPendingReleases(int $beforeTimestamp, string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM episode_releases 
            WHERE tenant_id = :tenant_id AND status = :status AND airing_at <= :before_time
            ORDER BY airing_at ASC
        ');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'status' => 'pending',
            'before_time' => $beforeTimestamp,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function isReleaseTracked(string $sourceKey, string $releaseId, string $tenantId = 'default'): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1 FROM episode_releases 
            WHERE tenant_id = :tenant_id AND source_key = :source_key AND release_id = :release_id
            LIMIT 1
        ');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'source_key' => $sourceKey,
            'release_id' => $releaseId,
        ]);

        return (bool)$stmt->fetchColumn();
    }

    public function isThreadCreated(int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1 FROM episode_releases 
            WHERE tenant_id = :tenant_id AND media_id = :media_id AND episode_number = :ep_num AND thread_id IS NOT NULL
            LIMIT 1
        ');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'media_id' => $mediaId,
            'ep_num' => $episodeNumber,
        ]);

        return (bool)$stmt->fetchColumn();
    }

    public function saveRelease(array $releaseData): bool
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO episode_releases (
                tenant_id, source_key, release_id, media_id, media_title,
                episode_number, airing_at, thread_id, status, error_message,
                created_at, updated_at
            ) VALUES (
                :tenant_id, :source_key, :release_id, :media_id, :media_title,
                :episode_number, :airing_at, :thread_id, :status, :error_message,
                :created_at, :updated_at
            )
        ');

        return $stmt->execute([
            'tenant_id' => $releaseData['tenant_id'] ?? 'default',
            'source_key' => (string)($releaseData['source_key'] ?? 'unknown'),
            'release_id' => (string)($releaseData['release_id'] ?? ''),
            'media_id' => (int)($releaseData['media_id'] ?? 0),
            'media_title' => (string)($releaseData['media_title'] ?? ''),
            'episode_number' => (float)($releaseData['episode_number'] ?? 1.0),
            'airing_at' => (int)($releaseData['airing_at'] ?? time()),
            'thread_id' => isset($releaseData['thread_id']) ? (int)$releaseData['thread_id'] : null,
            'status' => (string)($releaseData['status'] ?? 'pending'),
            'error_message' => isset($releaseData['error_message']) ? (string)$releaseData['error_message'] : null,
            'created_at' => $releaseData['created_at'] ?? $now,
            'updated_at' => $releaseData['updated_at'] ?? $now,
        ]);
    }

    public function markPublished(int $id, int $threadId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE episode_releases 
            SET status = :status, thread_id = :thread_id, updated_at = :updated_at 
            WHERE id = :id
        ');

        return $stmt->execute([
            'status' => 'published',
            'thread_id' => $threadId,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function markSkipped(int $id, string $reason): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE episode_releases 
            SET status = :status, error_message = :error_message, updated_at = :updated_at 
            WHERE id = :id
        ');

        return $stmt->execute([
            'status' => 'skipped',
            'error_message' => $reason,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function markFailed(int $id, string $errorMessage): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE episode_releases 
            SET status = :status, error_message = :error_message, updated_at = :updated_at 
            WHERE id = :id
        ');

        return $stmt->execute([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }
}
