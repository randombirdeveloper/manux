<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Entities\BlogSlugHistory;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;
use PDO;

class PdoBlogSlugHistoryRepository implements BlogSlugHistoryRepositoryInterface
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

    public function record(string $tenantId, ?int $postId, string $oldSlug, string $newSlug, string $entityType = 'post'): void
    {
        if ($oldSlug === $newSlug || trim($oldSlug) === '' || trim($newSlug) === '') {
            return;
        }

        $stmt = $this->pdo->prepare('INSERT INTO blog_slug_history (
            tenant_id, post_id, old_slug, new_slug, entity_type, created_at
        ) VALUES (
            :tenant_id, :post_id, :old_slug, :new_slug, :entity_type, :created_at
        )');

        $stmt->execute([
            'tenant_id' => $tenantId,
            'post_id' => $postId,
            'old_slug' => $oldSlug,
            'new_slug' => $newSlug,
            'entity_type' => $entityType,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function findRedirect(string $tenantId, string $slug, string $entityType = 'post'): ?BlogSlugHistory
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_slug_history
            WHERE tenant_id = :tenant_id AND entity_type = :entity_type AND old_slug = :old_slug
            ORDER BY created_at DESC LIMIT 1');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'entity_type' => $entityType,
            'old_slug' => $slug,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new BlogSlugHistory(
            (int)$row['id'],
            (string)$row['tenant_id'],
            isset($row['post_id']) && $row['post_id'] !== null ? (int)$row['post_id'] : null,
            (string)$row['old_slug'],
            (string)$row['new_slug'],
            (string)$row['entity_type'],
            (string)$row['created_at']
        );
    }
}
