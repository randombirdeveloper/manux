<?php

declare(strict_types=1);

namespace App\Plugins\EpisodeDiscussionPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\EpisodeDiscussionPlugin\Repositories\EpisodeReleaseRepositoryInterface;
use PDO;

final class DatabaseEpisodeReleaseRepository implements EpisodeReleaseRepositoryInterface
{
    private Connection $connection;

    public function __construct(Connection|PDO|MemoryPdo|null $source = null)
    {
        if ($source instanceof Connection) {
            $this->connection = $source;
        } elseif ($source instanceof PDO || $source instanceof MemoryPdo) {
            $this->connection = new Connection($source);
        } else {
            $this->connection = Connection::getSharedInstance() ?? new Connection();
        }
    }

    public function getPendingReleases(int $beforeTimestamp, string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('episode_releases')
            ->where('tenant_id', '=', $tenantId)
            ->where('status', '=', 'pending')
            ->where('airing_at', '<=', $beforeTimestamp)
            ->orderBy('airing_at', 'asc')
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function isReleaseTracked(string $sourceKey, string $releaseId, string $tenantId = 'default'): bool
    {
        $count = (new QueryBuilder($this->connection))
            ->table('episode_releases')
            ->where('tenant_id', '=', $tenantId)
            ->where('source_key', '=', $sourceKey)
            ->where('release_id', '=', $releaseId)
            ->count();

        return $count > 0;
    }

    public function isThreadCreated(int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool
    {
        $count = (new QueryBuilder($this->connection))
            ->table('episode_releases')
            ->where('tenant_id', '=', $tenantId)
            ->where('media_id', '=', $mediaId)
            ->where('episode_number', '=', $episodeNumber)
            ->whereNotNull('thread_id')
            ->count();

        return $count > 0;
    }

    public function saveRelease(array $releaseData): bool
    {
        $now = date('Y-m-d H:i:s');
        return (new QueryBuilder($this->connection))
            ->table('episode_releases')
            ->insert([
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
        return (new QueryBuilder($this->connection))
            ->table('episode_releases')
            ->where('id', '=', $id)
            ->update([
                'status' => 'published',
                'thread_id' => $threadId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]) >= 0;
    }

    public function markSkipped(int $id, string $reason): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('episode_releases')
            ->where('id', '=', $id)
            ->update([
                'status' => 'skipped',
                'error_message' => $reason,
                'updated_at' => date('Y-m-d H:i:s'),
            ]) >= 0;
    }

    public function markFailed(int $id, string $errorMessage): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('episode_releases')
            ->where('id', '=', $id)
            ->update([
                'status' => 'failed',
                'error_message' => $errorMessage,
                'updated_at' => date('Y-m-d H:i:s'),
            ]) >= 0;
    }
}
