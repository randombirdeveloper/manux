<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Modules\Forum\Domain\Repository\CategorySlugAliasRepositoryInterface;
use PDO;

class DatabaseCategorySlugAliasRepository implements CategorySlugAliasRepositoryInterface
{
    private Connection $connection;

    public function __construct(EntityStoreInterface|Connection|PDO|MemoryPdo|null $source = null)
    {
        if ($source instanceof Connection) {
            $this->connection = $source;
        } elseif ($source instanceof EntityManager) {
            $this->connection = $source->getConnection();
        } elseif ($source instanceof PDO || $source instanceof MemoryPdo) {
            $this->connection = new Connection($source);
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $store = app(EntityStoreInterface::class);
            $this->connection = method_exists($store, 'getConnection') ? $store->getConnection() : (Connection::getSharedInstance() ?? new Connection());
        } elseif (Connection::getSharedInstance() !== null) {
            $this->connection = Connection::getSharedInstance();
        } else {
            $this->connection = new Connection();
        }
    }

    public function findCategoryByAlias(string $slug): ?int
    {
        $row = (new QueryBuilder($this->connection))
            ->table('category_slug_aliases')
            ->select('category_id')
            ->where('slug', '=', $slug)
            ->first();

        return is_array($row) && isset($row['category_id']) ? (int)$row['category_id'] : null;
    }

    public function recordAlias(int $categoryId, string $oldSlug, ?string $locale = null): void
    {
        $trimmed = trim($oldSlug);
        if ($trimmed === '' || $categoryId <= 0) {
            return;
        }

        $row = (new QueryBuilder($this->connection))
            ->table('category_slug_aliases')
            ->select('id', 'category_id')
            ->where('slug', '=', $trimmed)
            ->first();

        if (is_array($row) && isset($row['id'])) {
            if ((int)$row['category_id'] !== $categoryId) {
                (new QueryBuilder($this->connection))
                    ->table('category_slug_aliases')
                    ->where('id', '=', (int)$row['id'])
                    ->update([
                        'category_id' => $categoryId,
                        'locale' => $locale,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
            }
            return;
        }

        (new QueryBuilder($this->connection))
            ->table('category_slug_aliases')
            ->insert([
                'category_id' => $categoryId,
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

        $categoriesQuery = (new QueryBuilder($this->connection))
            ->table('categories')
            ->where('slug', '=', $trimmed);

        if ($excludeCategoryId !== null && $excludeCategoryId > 0) {
            $categoriesQuery->where('id', '!=', $excludeCategoryId);
        }

        if ($categoriesQuery->count() > 0) {
            return true;
        }

        $aliasQuery = (new QueryBuilder($this->connection))
            ->table('category_slug_aliases')
            ->where('slug', '=', $trimmed);

        if ($excludeCategoryId !== null && $excludeCategoryId > 0) {
            $aliasQuery->where('category_id', '!=', $excludeCategoryId);
        }

        return $aliasQuery->count() > 0;
    }

    public function getAliasesForCategory(int $categoryId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('category_slug_aliases')
            ->select('slug', 'locale', 'created_at')
            ->where('category_id', '=', $categoryId)
            ->orderBy('id', 'desc')
            ->get();

        return is_array($rows) ? $rows : [];
    }
}
