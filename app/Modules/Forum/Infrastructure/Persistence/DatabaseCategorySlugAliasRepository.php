<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Modules\Forum\Domain\Repository\CategorySlugAliasRepositoryInterface;
use PDO;

class DatabaseCategorySlugAliasRepository implements CategorySlugAliasRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(EntityStoreInterface|Connection|PDO|MemoryPdo|null $source = null)
    {
        if ($source instanceof PDO || $source instanceof MemoryPdo) {
            $this->pdo = $source;
        } elseif ($source instanceof Connection) {
            $this->pdo = $source->getPdo();
        } elseif ($source instanceof EntityManager) {
            $this->pdo = $source->getConnection()->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $store = app(EntityStoreInterface::class);
            $this->pdo = method_exists($store, 'getConnection') ? $store->getConnection()->getPdo() : Connection::getSharedInstance()->getPdo();
        } elseif (Connection::getSharedInstance() !== null) {
            $this->pdo = Connection::getSharedInstance()->getPdo();
        } else {
            $conn = new Connection();
            $this->pdo = $conn->getPdo();
        }
    }

    public function findCategoryByAlias(string $slug): ?int
    {
        $stmt = $this->pdo->prepare('SELECT category_id FROM category_slug_aliases WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (int)$val : null;
    }

    public function recordAlias(int $categoryId, string $oldSlug, ?string $locale = null): void
    {
        $trimmed = trim($oldSlug);
        if ($trimmed === '' || $categoryId <= 0) {
            return;
        }

        $stmt = $this->pdo->prepare('SELECT id, category_id FROM category_slug_aliases WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $trimmed]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row !== false) {
            if ((int)$row['category_id'] !== $categoryId) {
                $upd = $this->pdo->prepare('UPDATE category_slug_aliases SET category_id = :cat_id, locale = :locale, created_at = :created_at WHERE id = :id');
                $upd->execute([
                    'cat_id' => $categoryId,
                    'locale' => $locale,
                    'created_at' => date('Y-m-d H:i:s'),
                    'id' => $row['id'],
                ]);
            }
            return;
        }

        $ins = $this->pdo->prepare('INSERT INTO category_slug_aliases (category_id, slug, locale, created_at) VALUES (:cat_id, :slug, :locale, :created_at)');
        $ins->execute([
            'cat_id' => $categoryId,
            'slug' => $trimmed,
            'locale' => $locale,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function isSlugTaken(string $slug, ?int $excludeCategoryId = null): bool
    {
        $trimmed = trim($slug);
        if ($trimmed === '') {
            return true;
        }

        if ($excludeCategoryId !== null && $excludeCategoryId > 0) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE slug = :slug AND id != :exc LIMIT 1');
            $stmt->execute(['slug' => $trimmed, 'exc' => $excludeCategoryId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE slug = :slug LIMIT 1');
            $stmt->execute(['slug' => $trimmed]);
        }

        if ($stmt->fetchColumn() !== false) {
            return true;
        }

        if ($excludeCategoryId !== null && $excludeCategoryId > 0) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM category_slug_aliases WHERE slug = :slug AND category_id != :exc LIMIT 1');
            $stmt->execute(['slug' => $trimmed, 'exc' => $excludeCategoryId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM category_slug_aliases WHERE slug = :slug LIMIT 1');
            $stmt->execute(['slug' => $trimmed]);
        }

        return $stmt->fetchColumn() !== false;
    }

    public function getAliasesForCategory(int $categoryId): array
    {
        $stmt = $this->pdo->prepare('SELECT slug, locale, created_at FROM category_slug_aliases WHERE category_id = :cat_id ORDER BY id DESC');
        $stmt->execute(['cat_id' => $categoryId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }
}
