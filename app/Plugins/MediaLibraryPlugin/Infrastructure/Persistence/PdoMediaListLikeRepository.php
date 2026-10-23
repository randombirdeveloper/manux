<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListLikeRepositoryInterface;
use PDO;

class PdoMediaListLikeRepository implements MediaListLikeRepositoryInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($connection !== null) {
            $this->connection = $connection;
        } elseif ($pdo !== null) {
            $this->connection = new Connection($pdo);
        } else {
            $this->connection = function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection();
        }
    }

    public function addLike(string $kind, int $id, int $userId, string $tenantId = 'default'): int
    {
        $now = date('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->upsert([
                'tenant_id' => $tenantId,
                'list_kind' => $kind,
                'list_id' => $id,
                'user_id' => $userId,
                'created_at' => $now,
            ], ['tenant_id', 'list_kind', 'list_id', 'user_id'], []);

        $likeCount = (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->count();

        (new QueryBuilder($this->connection))
            ->table('media_list_discovery_index')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->update([
                'like_count' => $likeCount,
            ]);

        return $likeCount;
    }

    public function removeLike(string $kind, int $id, int $userId, string $tenantId = 'default'): int
    {
        (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->where('user_id', '=', $userId)
            ->delete();

        $likeCount = (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->count();

        (new QueryBuilder($this->connection))
            ->table('media_list_discovery_index')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->update([
                'like_count' => $likeCount,
            ]);

        return $likeCount;
    }

    public function isLiked(string $kind, int $id, int $userId, string $tenantId = 'default'): bool
    {
        if ($userId <= 0) {
            return false;
        }

        return (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->where('user_id', '=', $userId)
            ->exists();
    }

    public function getLikeCount(string $kind, int $id, string $tenantId = 'default'): int
    {
        return (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->count();
    }
}

