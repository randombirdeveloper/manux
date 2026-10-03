<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use PDO;

class PdoBlogPostRepository implements BlogPostRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;
    private BlogPostHydrator $hydrator;
    private BlogPostFilterQueryBuilder $queryBuilder;

    public function __construct(
        ?Connection $connection = null,
        PDO|MemoryPdo|null $pdo = null,
        ?BlogPostHydrator $hydrator = null,
        ?BlogPostFilterQueryBuilder $queryBuilder = null
    ) {
        if ($pdo !== null) {
            $this->connection = $pdo;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = new Connection();
        }

        $this->hydrator = $hydrator ?? new BlogPostHydrator();
        $this->queryBuilder = $queryBuilder ?? new BlogPostFilterQueryBuilder();
    }

    public function findById(int $id, bool $withTrashed = false): ?BlogPost
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->where('id', $id);

        if (!$withTrashed) {
            $qb->whereNull('deleted_at');
        }

        $row = $qb->first();

        if (!$row) {
            return null;
        }

        return $this->hydrator->hydrate($row, $this->getPdo());
    }

    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogPost
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->where('slug', $slug)
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrator->hydrate($row, $this->getPdo());
    }

    public function save(BlogPost $post): int
    {
        $id = (new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->insertGetId([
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

        $intId = (int)$id;
        $post->setId($intId);
        return $intId;
    }

    public function update(BlogPost $post): bool
    {
        if ($post->getId() === null) {
            return false;
        }

        $affected = (new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->where('id', $post->getId())
            ->update([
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

        return $affected >= 0;
    }

    public function delete(int $id): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->where('id', $id)
            ->update(['deleted_at' => date('Y-m-d H:i:s')]);

        return $affected >= 0;
    }

    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 10, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $qb = $this->queryBuilder->buildQuery($this->connection, $tenantId, $filters);
        $qb->distinct()->select('p.*')->limit($perPage)->offset($offset);

        $rows = $qb->get();

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrator->hydrate($row, $this->getPdo());
        }

        return $results;
    }

    public function count(string $tenantId = 'default', array $filters = []): int
    {
        $qb = $this->queryBuilder->buildQuery($this->connection, $tenantId, $filters);
        return $qb->countDistinct('p.id');
    }

    public function getPopular(string $tenantId = 'default', int $limit = 5, int $days = 30): array
    {
        $limit = max(1, min(50, $limit));

        $builder = (new QueryBuilder($this->connection))
            ->table('blog_posts', 'p')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'published')
            ->whereNull('p.deleted_at')
            ->where(function (QueryBuilder $w): void {
                $w->whereNotNull('p.live_revision_id')
                    ->orWhereNotNull('p.published_revision_id')
                    ->orWhereNotNull('p.current_revision_id');
            })
            ->limit($limit);

        if ($days > 0) {
            $ts = strtotime("-{$days} days");
            $sinceDate = date('Y-m-d', $ts !== false ? $ts : time() - ($days * 86400));

            $builder->leftJoin('blog_post_daily_stats', function (JoinClause $j) use ($sinceDate): void {
                $j->on('s.post_id', '=', 'p.id')
                    ->where('s.stat_date', '>=', $sinceDate);
            }, 's')
            ->select('p.*', new Expression('COALESCE(SUM(s.views_count), 0) AS period_views'))
            ->groupBy('p.id')
            ->orderBy('period_views', 'DESC')
            ->orderBy('p.published_at', 'DESC')
            ->orderBy('p.id', 'DESC');
        } else {
            $builder->select('p.*', new Expression('p.view_count AS period_views'))
                ->orderBy('period_views', 'DESC')
                ->orderBy('p.published_at', 'DESC')
                ->orderBy('p.id', 'DESC');
        }

        try {
            $rows = $builder->get();

            $results = [];
            foreach ($rows as $row) {
                $post = $this->hydrator->hydrate($row, $this->getPdo());
                if (isset($row['period_views'])) {
                    $post->setPeriodViews((int)$row['period_views']);
                }
                $results[] = $post;
            }

            return $results;
        } catch (\Throwable) {
            return [];
        }
    }

    public function incrementViewCount(int $postId): void
    {
        (new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->where('id', $postId)
            ->increment('view_count', 1);
    }

    private function getPdo(): PDO|MemoryPdo
    {
        return $this->connection instanceof Connection ? $this->connection->getPdo() : $this->connection;
    }
}
