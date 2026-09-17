<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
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
        $stmt = $this->pdo->prepare('SELECT * FROM media_tier_lists WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug, int $userId, string $tenantId = 'default'): ?MediaTierList
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_tier_lists WHERE tenant_id = :tenant_id AND user_id = :user_id AND slug = :slug LIMIT 1');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'slug' => $slug,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function save(MediaTierList $tierList): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO media_tier_lists (
            tenant_id, user_id, template_id, title, slug, description,
            visibility, cover_image_path, cover_entry_id, tiers_json,
            created_at, updated_at
        ) VALUES (
            :tenant_id, :user_id, :template_id, :title, :slug, :description,
            :visibility, :cover_image_path, :cover_entry_id, :tiers_json,
            :created_at, :updated_at
        )');

        $stmt->execute([
            'tenant_id' => $tierList->getTenantId(),
            'user_id' => $tierList->getUserId(),
            'template_id' => $tierList->getTemplateId(),
            'title' => $tierList->getTitle(),
            'slug' => $tierList->getSlug(),
            'description' => $tierList->getDescription(),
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

        $stmt = $this->pdo->prepare('UPDATE media_tier_lists SET
            tenant_id = :tenant_id,
            user_id = :user_id,
            template_id = :template_id,
            title = :title,
            slug = :slug,
            description = :description,
            visibility = :visibility,
            cover_image_path = :cover_image_path,
            cover_entry_id = :cover_entry_id,
            tiers_json = :tiers_json,
            updated_at = :updated_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $tierList->getId(),
            'tenant_id' => $tierList->getTenantId(),
            'user_id' => $tierList->getUserId(),
            'template_id' => $tierList->getTemplateId(),
            'title' => $tierList->getTitle(),
            'slug' => $tierList->getSlug(),
            'description' => $tierList->getDescription(),
            'visibility' => $tierList->getVisibility()->value,
            'cover_image_path' => $tierList->getCoverImagePath(),
            'cover_entry_id' => $tierList->getCoverEntryId(),
            'tiers_json' => json_encode($tierList->getTiers()),
            'updated_at' => $tierList->getUpdatedAt(),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM media_tier_lists WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function getUserTierLists(int $userId, string $tenantId = 'default', bool $includePrivate = false): array
    {
        $sql = 'SELECT * FROM media_tier_lists WHERE tenant_id = :tenant_id AND user_id = :user_id';
        $params = [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
        ];

        if (!$includePrivate) {
            $sql .= ' AND visibility = :visibility';
            $params['visibility'] = MediaVisibility::PUBLIC->value;
        }

        $sql .= ' ORDER BY updated_at DESC, id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): MediaTierList => $this->hydrate($row), $rows);
    }

    public function getPublicTierLists(string $tenantId = 'default', int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare('SELECT * FROM media_tier_lists WHERE tenant_id = :tenant_id AND visibility = :visibility ORDER BY updated_at DESC, id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_STR);
        $stmt->bindValue(':visibility', MediaVisibility::PUBLIC->value, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): MediaTierList => $this->hydrate($row), $rows);
    }

    public function countPublicTierLists(string $tenantId = 'default'): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM media_tier_lists WHERE tenant_id = :tenant_id AND visibility = :visibility');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'visibility' => MediaVisibility::PUBLIC->value,
        ]);

        return (int)$stmt->fetchColumn();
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
