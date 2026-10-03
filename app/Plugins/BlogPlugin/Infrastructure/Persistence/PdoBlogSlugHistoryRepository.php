<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogSlugHistory;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;
use PDO;

class PdoBlogSlugHistoryRepository implements BlogSlugHistoryRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->connection = $pdo;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = new Connection();
        }
    }

    public function record(string $tenantId, ?int $postId, string $oldSlug, string $newSlug, string $entityType = 'post'): void
    {
        if ($oldSlug === $newSlug || trim($oldSlug) === '' || trim($newSlug) === '') {
            return;
        }

        (new QueryBuilder($this->connection))
            ->table('blog_slug_history')
            ->insert([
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
        $row = (new QueryBuilder($this->connection))
            ->table('blog_slug_history')
            ->where('tenant_id', $tenantId)
            ->where('entity_type', $entityType)
            ->where('old_slug', $slug)
            ->orderBy('created_at', 'DESC')
            ->first();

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
