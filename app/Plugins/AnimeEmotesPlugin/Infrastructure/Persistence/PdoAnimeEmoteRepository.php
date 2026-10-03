<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmote;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteCategory;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface;
use PDO;

final class PdoAnimeEmoteRepository implements AnimeEmoteRepositoryInterface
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

    public function findActiveByTenant(string $tenantId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->orderBy('order_num', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        return array_map([$this, 'hydrateEmote'], $rows);
    }

    public function findById(int $id, string $tenantId = 'default'): ?AnimeEmote
    {
        $row = (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        return $row ? $this->hydrateEmote($row) : null;
    }

    public function findByCode(string $tenantId, string $code): ?AnimeEmote
    {
        $row = (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $row ? $this->hydrateEmote($row) : null;
    }

    public function findByCategory(string $tenantId, int $categoryId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('tenant_id', $tenantId)
            ->where('category_id', $categoryId)
            ->where('is_active', 1)
            ->orderBy('order_num', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        return array_map([$this, 'hydrateEmote'], $rows);
    }

    public function findAll(string $tenantId = 'default', int $limit = 100, int $offset = 0): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('tenant_id', $tenantId)
            ->orderBy('order_num', 'ASC')
            ->orderBy('id', 'DESC')
            ->limit(max(1, $limit))
            ->offset(max(0, $offset))
            ->get();

        return array_map([$this, 'hydrateEmote'], $rows);
    }

    public function countAll(string $tenantId = 'default'): int
    {
        return (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('tenant_id', $tenantId)
            ->count();
    }

    public function save(AnimeEmote $emote): AnimeEmote
    {
        $now = date('Y-m-d H:i:s');
        if ($emote->id === null) {
            $id = (new QueryBuilder($this->connection))
                ->table('anime_emotes')
                ->insertGetId([
                    'tenant_id' => $emote->tenantId,
                    'category_id' => $emote->categoryId,
                    'code' => $emote->code,
                    'name' => $emote->name,
                    'type' => $emote->type,
                    'url' => $emote->url,
                    'thumbnail_url' => $emote->thumbnailUrl,
                    'width' => $emote->width,
                    'height' => $emote->height,
                    'is_animated' => $emote->isAnimated ? 1 : 0,
                    'is_active' => $emote->isActive ? 1 : 0,
                    'order_num' => $emote->orderNum,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            $emote->id = (int)$id;
            $emote->createdAt = $now;
            $emote->updatedAt = $now;
            return $emote;
        }

        (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('id', $emote->id)
            ->where('tenant_id', $emote->tenantId)
            ->update([
                'category_id' => $emote->categoryId,
                'code' => $emote->code,
                'name' => $emote->name,
                'type' => $emote->type,
                'url' => $emote->url,
                'thumbnail_url' => $emote->thumbnailUrl,
                'width' => $emote->width,
                'height' => $emote->height,
                'is_animated' => $emote->isAnimated ? 1 : 0,
                'is_active' => $emote->isActive ? 1 : 0,
                'order_num' => $emote->orderNum,
                'updated_at' => $now,
            ]);

        $emote->updatedAt = $now;
        return $emote;
    }

    public function delete(int $id, string $tenantId = 'default'): bool
    {
        (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        return true;
    }

    public function findAllCategories(string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('anime_emote_categories')
            ->where('tenant_id', $tenantId)
            ->orderBy('order_num', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        return array_map([$this, 'hydrateCategory'], $rows);
    }

    public function findCategoryById(int $id, string $tenantId = 'default'): ?AnimeEmoteCategory
    {
        $row = (new QueryBuilder($this->connection))
            ->table('anime_emote_categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        return $row ? $this->hydrateCategory($row) : null;
    }

    public function saveCategory(AnimeEmoteCategory $category): AnimeEmoteCategory
    {
        $now = date('Y-m-d H:i:s');
        if ($category->id === null) {
            $id = (new QueryBuilder($this->connection))
                ->table('anime_emote_categories')
                ->insertGetId([
                    'tenant_id' => $category->tenantId,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'icon' => $category->icon,
                    'order_num' => $category->orderNum,
                    'is_active' => $category->isActive ? 1 : 0,
                    'created_at' => $now,
                ]);

            $category->id = (int)$id;
            $category->createdAt = $now;
            return $category;
        }

        (new QueryBuilder($this->connection))
            ->table('anime_emote_categories')
            ->where('id', $category->id)
            ->where('tenant_id', $category->tenantId)
            ->update([
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'order_num' => $category->orderNum,
                'is_active' => $category->isActive ? 1 : 0,
            ]);

        return $category;
    }

    public function deleteCategory(int $id, string $tenantId = 'default'): bool
    {
        (new QueryBuilder($this->connection))
            ->table('anime_emote_categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('category_id', $id)
            ->where('tenant_id', $tenantId)
            ->update(['category_id' => null]);

        return true;
    }

    public function updateOrder(int $id, int $orderNum, string $tenantId = 'default'): bool
    {
        (new QueryBuilder($this->connection))
            ->table('anime_emotes')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update(['order_num' => $orderNum]);

        return true;
    }

    private function hydrateEmote(array $row): AnimeEmote
    {
        return new AnimeEmote(
            id: (int)$row['id'],
            tenantId: (string)$row['tenant_id'],
            categoryId: $row['category_id'] !== null ? (int)$row['category_id'] : null,
            code: (string)$row['code'],
            name: (string)$row['name'],
            type: (string)$row['type'],
            url: (string)$row['url'],
            thumbnailUrl: $row['thumbnail_url'] !== null ? (string)$row['thumbnail_url'] : null,
            width: (int)($row['width'] ?? 32),
            height: (int)($row['height'] ?? 32),
            isAnimated: !empty($row['is_animated']),
            isActive: !empty($row['is_active']),
            orderNum: (int)($row['order_num'] ?? 0),
            createdAt: (string)($row['created_at'] ?? ''),
            updatedAt: (string)($row['updated_at'] ?? '')
        );
    }

    private function hydrateCategory(array $row): AnimeEmoteCategory
    {
        return new AnimeEmoteCategory(
            id: (int)$row['id'],
            tenantId: (string)$row['tenant_id'],
            name: (string)$row['name'],
            slug: (string)$row['slug'],
            icon: $row['icon'] !== null ? (string)$row['icon'] : null,
            orderNum: (int)($row['order_num'] ?? 0),
            isActive: !empty($row['is_active']),
            createdAt: (string)($row['created_at'] ?? '')
        );
    }
}
