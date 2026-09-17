<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Entities\BlogCategory;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use PDO;

class PdoBlogCategoryRepository implements BlogCategoryRepositoryInterface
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

    public function findById(int $id): ?BlogCategory
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM blog_categories WHERE id IN ({$placeholders})");
        $stmt->execute($cleanIds);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $cat = $this->hydrate($row);
            $results[$cat->getId()] = $cat;
        }

        return $results;
    }

    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogCategory
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_categories WHERE slug = :slug AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['slug' => $slug, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function all(string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare('SELECT c.*,
            (SELECT COUNT(DISTINCT p.id) FROM blog_posts p
             INNER JOIN blog_post_revisions r ON r.id = COALESCE(p.published_revision_id, p.current_revision_id)
             INNER JOIN blog_revision_categories rc ON rc.revision_id = r.id
             WHERE rc.category_id = c.id AND p.status = "published" AND p.deleted_at IS NULL) as post_count
            FROM blog_categories c
            WHERE c.tenant_id = :tenant_id
            ORDER BY c.display_order ASC, c.name ASC');
        $stmt->execute(['tenant_id' => $tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        $stmt = $this->pdo->prepare('INSERT INTO blog_categories (
            tenant_id, parent_id, name, slug, description, color, display_order, created_at, updated_at
        ) VALUES (
            :tenant_id, :parent_id, :name, :slug, :description, :color, :display_order, :created_at, :updated_at
        )');

        $stmt->execute([
            'tenant_id' => $category->getTenantId(),
            'parent_id' => $category->getParentId(),
            'name' => $category->getName(),
            'slug' => $category->getSlug(),
            'description' => $category->getDescription(),
            'color' => $category->getColor(),
            'display_order' => $category->getDisplayOrder(),
            'created_at' => $category->getCreatedAt(),
            'updated_at' => $category->getUpdatedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $category->setId($id);
        return $id;
    }

    public function update(BlogCategory $category): bool
    {
        if ($category->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE blog_categories SET
            tenant_id = :tenant_id,
            parent_id = :parent_id,
            name = :name,
            slug = :slug,
            description = :description,
            color = :color,
            display_order = :display_order,
            updated_at = :updated_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $category->getId(),
            'tenant_id' => $category->getTenantId(),
            'parent_id' => $category->getParentId(),
            'name' => $category->getName(),
            'slug' => $category->getSlug(),
            'description' => $category->getDescription(),
            'color' => $category->getColor(),
            'display_order' => $category->getDisplayOrder(),
            'updated_at' => $category->getUpdatedAt(),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM blog_categories WHERE id = :id');
        return $stmt->execute(['id' => $id]);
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
        $stmt = $this->pdo->prepare('UPDATE blog_revision_categories SET category_id = :to_id WHERE category_id = :from_id');
        $stmt->execute([
            'to_id' => $toCategoryId,
            'from_id' => $fromCategoryId,
        ]);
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
