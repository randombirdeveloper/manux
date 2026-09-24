<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use PDO;

class PdoBlogPostRepository implements BlogPostRepositoryInterface
{
    private PDO|MemoryPdo $pdo;
    private BlogPostHydrator $hydrator;
    private BlogPostFilterQueryBuilder $queryBuilder;

    public function __construct(
        ?Connection $connection = null,
        PDO|MemoryPdo|null $pdo = null,
        ?BlogPostHydrator $hydrator = null,
        ?BlogPostFilterQueryBuilder $queryBuilder = null
    ) {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }

        $this->hydrator = $hydrator ?? new BlogPostHydrator();
        $this->queryBuilder = $queryBuilder ?? new BlogPostFilterQueryBuilder();
    }

    public function findById(int $id, bool $withTrashed = false): ?BlogPost
    {
        $sql = 'SELECT * FROM blog_posts WHERE id = :id' . ($withTrashed ? '' : ' AND deleted_at IS NULL') . ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrator->hydrate($row, $this->pdo);
    }

    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogPost
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_posts WHERE slug = :slug AND tenant_id = :tenant_id AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(['slug' => $slug, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrator->hydrate($row, $this->pdo);
    }

    public function save(BlogPost $post): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO blog_posts (
            tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id,
            slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at, deleted_at
        ) VALUES (
            :tenant_id, :author_id, :current_revision_id, :published_revision_id, :live_revision_id,
            :slug, :status, :reading_time, :comment_status, :view_count, :created_at, :updated_at, :published_at, :deleted_at
        )');

        $stmt->execute([
            'tenant_id' => $post->getTenantId(),
            'author_id' => $post->getAuthorId(),
            'current_revision_id' => $post->getCurrentRevisionId(),
            'published_revision_id' => $post->getPublishedRevisionId(),
            'live_revision_id' => $post->getLiveRevisionId(),
            'slug' => $post->getSlug(),
            'status' => $post->getStatus()->value,
            'reading_time' => $post->getReadingTime(),
            'comment_status' => $post->getCommentStatus(),
            'view_count' => $post->getViewCount(),
            'created_at' => $post->getCreatedAt(),
            'updated_at' => $post->getUpdatedAt(),
            'published_at' => $post->getPublishedAt(),
            'deleted_at' => $post->getDeletedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $post->setId($id);
        return $id;
    }

    public function update(BlogPost $post): bool
    {
        if ($post->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE blog_posts SET
            tenant_id = :tenant_id,
            author_id = :author_id,
            current_revision_id = :current_revision_id,
            published_revision_id = :published_revision_id,
            live_revision_id = :live_revision_id,
            slug = :slug,
            status = :status,
            reading_time = :reading_time,
            comment_status = :comment_status,
            view_count = :view_count,
            updated_at = :updated_at,
            published_at = :published_at,
            deleted_at = :deleted_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $post->getId(),
            'tenant_id' => $post->getTenantId(),
            'author_id' => $post->getAuthorId(),
            'current_revision_id' => $post->getCurrentRevisionId(),
            'published_revision_id' => $post->getPublishedRevisionId(),
            'live_revision_id' => $post->getLiveRevisionId(),
            'slug' => $post->getSlug(),
            'status' => $post->getStatus()->value,
            'reading_time' => $post->getReadingTime(),
            'comment_status' => $post->getCommentStatus(),
            'view_count' => $post->getViewCount(),
            'updated_at' => $post->getUpdatedAt(),
            'published_at' => $post->getPublishedAt(),
            'deleted_at' => $post->getDeletedAt(),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE blog_posts SET deleted_at = :deleted_at WHERE id = :id');
        return $stmt->execute([
            'id' => $id,
            'deleted_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 10, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        [$join, $whereSql, $params, $orderSql] = $this->queryBuilder->build($tenantId, $filters);

        $sql = "SELECT DISTINCT p.* FROM blog_posts p {$join} WHERE {$whereSql} {$orderSql} LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrator->hydrate($row, $this->pdo);
        }

        return $results;
    }

    public function count(string $tenantId = 'default', array $filters = []): int
    {
        [$join, $whereSql, $params] = $this->queryBuilder->build($tenantId, $filters);

        $sql = "SELECT COUNT(DISTINCT p.id) FROM blog_posts p {$join} WHERE {$whereSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    public function getPopular(string $tenantId = 'default', int $limit = 5, int $days = 30): array
    {
        $limit = max(1, min(50, $limit));

        if ($days > 0) {
            $ts = strtotime("-{$days} days");
            $sinceDate = date('Y-m-d', $ts !== false ? $ts : time() - ($days * 86400));
            $sql = "SELECT p.*, COALESCE(SUM(s.views_count), 0) as period_views
                    FROM blog_posts p
                    LEFT JOIN blog_post_daily_stats s ON s.post_id = p.id AND s.stat_date >= :since_date
                    WHERE p.tenant_id = :tenant_id AND p.status = 'published' AND p.deleted_at IS NULL
                      AND (p.live_revision_id IS NOT NULL OR p.published_revision_id IS NOT NULL OR p.current_revision_id IS NOT NULL)
                    GROUP BY p.id
                    ORDER BY period_views DESC, p.published_at DESC, p.id DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'since_date' => $sinceDate,
                'tenant_id' => $tenantId,
            ]);
        } else {
            $sql = "SELECT p.*, p.view_count as period_views
                    FROM blog_posts p
                    WHERE p.tenant_id = :tenant_id AND p.status = 'published' AND p.deleted_at IS NULL
                      AND (p.live_revision_id IS NOT NULL OR p.published_revision_id IS NOT NULL OR p.current_revision_id IS NOT NULL)
                    ORDER BY period_views DESC, p.published_at DESC, p.id DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'tenant_id' => $tenantId,
            ]);
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $post = $this->hydrator->hydrate($row, $this->pdo);
            if (isset($row['period_views'])) {
                $post->setPeriodViews((int)$row['period_views']);
            }
            $results[] = $post;
        }

        return $results;
    }

    public function incrementViewCount(int $postId): void
    {
        $stmt = $this->pdo->prepare('UPDATE blog_posts SET view_count = view_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $postId]);
    }
}
