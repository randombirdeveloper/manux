<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListLikeRepositoryInterface;
use PDO;

class PdoMediaListLikeRepository implements MediaListLikeRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function addLike(string $kind, int $id, int $userId, string $tenantId = 'default'): int
    {
        $now = date('Y-m-d H:i:s');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT OR IGNORE INTO media_list_likes (tenant_id, list_kind, list_id, user_id, created_at)
                VALUES (:tenant_id, :kind, :id, :user_id, :created_at)
            ");
        } else {
            $stmt = $this->pdo->prepare("
                INSERT IGNORE INTO media_list_likes (tenant_id, list_kind, list_id, user_id, created_at)
                VALUES (:tenant_id, :kind, :id, :user_id, :created_at)
            ");
        }

        $stmt->execute([
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
            'user_id' => $userId,
            'created_at' => $now,
        ]);

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM media_list_likes
            WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id
        ");
        $countStmt->execute(['tenant_id' => $tenantId, 'kind' => $kind, 'id' => $id]);
        $likeCount = (int)$countStmt->fetchColumn();

        $updateStmt = $this->pdo->prepare("
            UPDATE media_list_discovery_index
            SET like_count = :like_count
            WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id
        ");
        $updateStmt->execute([
            'like_count' => $likeCount,
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
        ]);

        return $likeCount;
    }

    public function removeLike(string $kind, int $id, int $userId, string $tenantId = 'default'): int
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM media_list_likes
            WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id AND user_id = :user_id
        ");
        $stmt->execute([
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
            'user_id' => $userId,
        ]);

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM media_list_likes
            WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id
        ");
        $countStmt->execute(['tenant_id' => $tenantId, 'kind' => $kind, 'id' => $id]);
        $likeCount = (int)$countStmt->fetchColumn();

        $updateStmt = $this->pdo->prepare("
            UPDATE media_list_discovery_index
            SET like_count = :like_count
            WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id
        ");
        $updateStmt->execute([
            'like_count' => $likeCount,
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
        ]);

        return $likeCount;
    }

    public function isLiked(string $kind, int $id, int $userId, string $tenantId = 'default'): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM media_list_likes
            WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id AND user_id = :user_id
        ");
        $stmt->execute([
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
            'user_id' => $userId,
        ]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function getLikeCount(string $kind, int $id, string $tenantId = 'default'): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM media_list_likes
            WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id
        ");
        $stmt->execute([
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
        ]);

        return (int)$stmt->fetchColumn();
    }

    private function isSqlite(): bool
    {
        if ($this->pdo instanceof MemoryPdo) {
            return true;
        }

        if (method_exists($this->pdo, 'getAttribute')) {
            return (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        }

        return true;
    }
}
