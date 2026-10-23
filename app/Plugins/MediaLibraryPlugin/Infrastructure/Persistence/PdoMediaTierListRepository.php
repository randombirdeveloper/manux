<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use PDO;

class PdoMediaTierListRepository implements MediaTierListRepositoryInterface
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

    public function findById(int $id): ?MediaTierList
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->where('id', '=', $id)
            ->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug, ?int $userId = null, string $tenantId = 'default'): ?MediaTierList
    {
        $query = (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->where('tenant_id', '=', $tenantId)
            ->where('slug', '=', $slug);

        if ($userId !== null && $userId > 0) {
            $query->where('user_id', '=', $userId);
        }

        $row = $query->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function save(MediaTierList $tierList): int
    {
        (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->insert([
                'tenant_id' => $tierList->getTenantId(),
                'user_id' => $tierList->getUserId(),
                'template_id' => $tierList->getTemplateId(),
                'title' => $tierList->getRawTitle(),
                'slug' => $tierList->getSlug(),
                'description' => $tierList->getRawDescription(),
                'visibility' => $tierList->getVisibility()->value,
                'cover_image_path' => $tierList->getCoverImagePath(),
                'cover_entry_id' => $tierList->getCoverEntryId(),
                'tiers_json' => json_encode($tierList->getTiers()),
                'created_at' => $tierList->getCreatedAt(),
                'updated_at' => $tierList->getUpdatedAt(),
            ]);

        $id = (int)$this->pdo->lastInsertId();
        $tierList->setId($id);

        return $id;
    }

    public function update(MediaTierList $tierList): bool
    {
        if ($tierList->getId() === null) {
            return false;
        }

        (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->where('id', '=', $tierList->getId())
            ->update([
                'tenant_id' => $tierList->getTenantId(),
                'user_id' => $tierList->getUserId(),
                'template_id' => $tierList->getTemplateId(),
                'title' => $tierList->getRawTitle(),
                'slug' => $tierList->getSlug(),
                'description' => $tierList->getRawDescription(),
                'visibility' => $tierList->getVisibility()->value,
                'cover_image_path' => $tierList->getCoverImagePath(),
                'cover_entry_id' => $tierList->getCoverEntryId(),
                'tiers_json' => json_encode($tierList->getTiers()),
                'updated_at' => $tierList->getUpdatedAt(),
            ]);

        return true;
    }

    public function delete(int $id): bool
    {
        (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->where('id', '=', $id)
            ->delete();

        return true;
    }

    public function getUserTierLists(int $userId, string $tenantId = 'default', bool $includePrivate = false): array
    {
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->where('tenant_id', '=', $tenantId)
            ->where('user_id', '=', $userId);

        if (!$includePrivate) {
            $builder->where('visibility', '=', MediaVisibility::PUBLIC->value);
        }

        $rows = $builder->orderBy('updated_at', 'desc')->orderBy('id', 'desc')->get();

        return array_map(fn (array $row): MediaTierList => $this->hydrate($row), is_array($rows) ? $rows : []);
    }

    public function getPublicTierLists(string $tenantId = 'default', int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $rows = (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->where('tenant_id', '=', $tenantId)
            ->where('visibility', '=', MediaVisibility::PUBLIC->value)
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->offset($offset)
            ->limit($perPage)
            ->get();

        return array_map(fn (array $row): MediaTierList => $this->hydrate($row), is_array($rows) ? $rows : []);
    }

    public function countPublicTierLists(string $tenantId = 'default'): int
    {
        return (new QueryBuilder($this->pdo))
            ->table('media_tier_lists')
            ->where('tenant_id', '=', $tenantId)
            ->where('visibility', '=', MediaVisibility::PUBLIC->value)
            ->count();
    }

    private function hydrate(array $row): MediaTierList
    {
        return new MediaTierList(
            (int)$row['id'],
            (string)$row['tenant_id'],
            (int)$row['user_id'],
            isset($row['template_id']) ? (int)$row['template_id'] : null,
            (string)$row['title'],
            (string)$row['slug'],
            isset($row['description']) ? (string)$row['description'] : null,
            MediaVisibility::from((string)$row['visibility']),
            isset($row['cover_image_path']) ? (string)$row['cover_image_path'] : null,
            isset($row['cover_entry_id']) ? (int)$row['cover_entry_id'] : null,
            !empty($row['tiers_json']) ? json_decode((string)$row['tiers_json'], true) : [],
            (string)$row['created_at'],
            (string)$row['updated_at']
        );
    }
}
