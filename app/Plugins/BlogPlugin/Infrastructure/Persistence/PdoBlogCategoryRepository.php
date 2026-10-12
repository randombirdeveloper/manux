<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogCategory;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use PDO;

class PdoBlogCategoryRepository implements BlogCategoryRepositoryInterface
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

    public function findById(int $id): ?BlogCategory
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_categories')
            ->where('id', $id)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn ($id) => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $rows = (new QueryBuilder($this->connection))
            ->table('blog_categories')
            ->whereIn('id', $cleanIds)
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $cat = $this->hydrate($row);
            $results[$cat->getId()] = $cat;
        }

        return $results;
    }

    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogCategory
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_categories')
            ->where('slug', $slug)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function all(string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('blog_categories', 'c')
            ->select('c.*')
            ->selectSub(function (QueryBuilder $sub): void {
                $sub->table('blog_posts', 'p')
                    ->join('blog_post_revisions', function (JoinClause $j): void {
                        $j->on('r.id', '=', 'COALESCE(p.published_revision_id, p.current_revision_id)');
                    }, 'r')
                    ->join('blog_revision_categories', function (JoinClause $j): void {
                        $j->on('rc.revision_id', '=', 'r.id')
                            ->whereColumn('rc.category_id', '=', 'c.id');
                    }, 'rc')
                    ->select(new Expression('COUNT(DISTINCT p.id)'))
                    ->where('p.status', 'published')
                    ->whereNull('p.deleted_at');
            }, 'post_count')
            ->where('c.tenant_id', $tenantId)
            ->orderBy('c.display_order', 'ASC')
            ->orderBy('c.name', 'ASC')
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $cat = $this->hydrate($row);
            $cat->setPostCount((int)($row['post_count'] ?? 0));
            $results[] = $cat;
        }

        return $results;
    }

    public function save(BlogCategory $category): int
    {
        $id = (new QueryBuilder($this->connection))
            ->table('blog_categories')
            ->insertGetId([
                'tenant_id' => $category->getTenantId(),
                'parent_id' => $category->getParentId(),
                'name' => $category->getRawName(),
                'slug' => $category->getSlug(),
                'description' => $category->getRawDescription(),
                'color' => $category->getColor(),
                'display_order' => $category->getDisplayOrder(),
                'created_at' => $category->getCreatedAt(),
                'updated_at' => $category->getUpdatedAt(),
            ]);

        $intId = (int)$id;
        $category->setId($intId);
        return $intId;
    }

    public function update(BlogCategory $category): bool
    {
        if ($category->getId() === null) {
            return false;
        }

        $affected = (new QueryBuilder($this->connection))
            ->table('blog_categories')
            ->where('id', $category->getId())
            ->update([
                'tenant_id' => $category->getTenantId(),
                'parent_id' => $category->getParentId(),
                'name' => $category->getRawName(),
                'slug' => $category->getSlug(),
                'description' => $category->getRawDescription(),
                'color' => $category->getColor(),
                'display_order' => $category->getDisplayOrder(),
                'updated_at' => $category->getUpdatedAt(),
            ]);

        return $affected >= 0;
    }

    public function delete(int $id): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('blog_categories')
            ->where('id', $id)
            ->delete();

        return $affected >= 0;
    }

    public function getTree(string $tenantId = 'default'): array
    {
        $categories = $this->all($tenantId);
        $indexed = [];
        foreach ($categories as $cat) {
            $indexed[$cat->getId()] = $cat;
        }

        $tree = [];
        foreach ($indexed as $cat) {
            $parentId = $cat->getParentId();
            if ($parentId !== null && isset($indexed[$parentId])) {
                $parent = $indexed[$parentId];
                $children = $parent->getChildren();
                $children[] = $cat;
                $parent->setChildren($children);
            } else {
                $tree[] = $cat;
            }
        }

        return $tree;
    }

    public function reassignPosts(int $fromCategoryId, int $toCategoryId): void
    {
        (new QueryBuilder($this->connection))
            ->table('blog_revision_categories')
            ->where('category_id', $fromCategoryId)
            ->update(['category_id' => $toCategoryId]);
    }

    private function hydrate(array $row): BlogCategory
    {
        return new BlogCategory(
            (int)$row['id'],
            (string)$row['tenant_id'],
            isset($row['parent_id']) && $row['parent_id'] !== null ? (int)$row['parent_id'] : null,
            (string)$row['name'],
            (string)$row['slug'],
            isset($row['description']) ? (string)$row['description'] : null,
            (string)($row['color'] ?? '#6366f1'),
            (int)($row['display_order'] ?? 0),
            (string)$row['created_at'],
            (string)$row['updated_at']
        );
    }
}
