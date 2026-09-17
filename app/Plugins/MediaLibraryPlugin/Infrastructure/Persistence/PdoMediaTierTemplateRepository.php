<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\TierTemplateStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use PDO;

class PdoMediaTierTemplateRepository implements MediaTierTemplateRepositoryInterface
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

    public function findById(int $id): ?MediaTierTemplate
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_tier_templates WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug, ?string $tenantId = 'default'): ?MediaTierTemplate
    {
        if ($tenantId === null || $tenantId === 'default') {
            $stmt = $this->pdo->prepare('SELECT * FROM media_tier_templates WHERE slug = :slug AND (tenant_id IS NULL OR tenant_id = "default") LIMIT 1');
            $stmt->execute(['slug' => $slug]);
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM media_tier_templates WHERE slug = :slug AND (tenant_id = :tenant_id OR tenant_id IS NULL OR tenant_id = "default") ORDER BY CASE WHEN tenant_id = :tenant_order THEN 0 ELSE 1 END LIMIT 1');
            $stmt->execute([
                'slug' => $slug,
                'tenant_id' => $tenantId,
                'tenant_order' => $tenantId,
            ]);
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function save(MediaTierTemplate $template): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO media_tier_templates (
            tenant_id, created_by, title, slug, description, category,
            default_tiers_json, entry_pool_json, status, approved_by,
            approved_at, rejection_reason, usage_count, created_at, updated_at
        ) VALUES (
            :tenant_id, :created_by, :title, :slug, :description, :category,
            :default_tiers_json, :entry_pool_json, :status, :approved_by,
            :approved_at, :rejection_reason, :usage_count, :created_at, :updated_at
        )');

        $stmt->execute([
            'tenant_id' => $template->getTenantId(),
            'created_by' => $template->getCreatedBy(),
            'title' => $template->getTitle(),
            'slug' => $template->getSlug(),
            'description' => $template->getDescription(),
            'category' => $template->getCategory(),
            'default_tiers_json' => json_encode($template->getDefaultTiers()),
            'entry_pool_json' => json_encode($template->getEntryPool()),
            'status' => $template->getStatus()->value,
            'approved_by' => $template->getApprovedBy(),
            'approved_at' => $template->getApprovedAt(),
            'rejection_reason' => $template->getRejectionReason(),
            'usage_count' => $template->getUsageCount(),
            'created_at' => $template->getCreatedAt(),
            'updated_at' => $template->getUpdatedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $template->setId($id);

        return $id;
    }

    public function update(MediaTierTemplate $template): bool
    {
        if ($template->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE media_tier_templates SET
            tenant_id = :tenant_id,
            created_by = :created_by,
            title = :title,
            slug = :slug,
            description = :description,
            category = :category,
            default_tiers_json = :default_tiers_json,
            entry_pool_json = :entry_pool_json,
            status = :status,
            approved_by = :approved_by,
            approved_at = :approved_at,
            rejection_reason = :rejection_reason,
            usage_count = :usage_count,
            updated_at = :updated_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $template->getId(),
            'tenant_id' => $template->getTenantId(),
            'created_by' => $template->getCreatedBy(),
            'title' => $template->getTitle(),
            'slug' => $template->getSlug(),
            'description' => $template->getDescription(),
            'category' => $template->getCategory(),
            'default_tiers_json' => json_encode($template->getDefaultTiers()),
            'entry_pool_json' => json_encode($template->getEntryPool()),
            'status' => $template->getStatus()->value,
            'approved_by' => $template->getApprovedBy(),
            'approved_at' => $template->getApprovedAt(),
            'rejection_reason' => $template->getRejectionReason(),
            'usage_count' => $template->getUsageCount(),
            'updated_at' => $template->getUpdatedAt(),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM media_tier_templates WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function getCatalog(?string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        [$whereSql, $params, $orderSql] = $this->buildCatalogConditions($tenantId, $filters);

        $sql = "SELECT * FROM media_tier_templates WHERE {$whereSql} {$orderSql} LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): MediaTierTemplate => $this->hydrate($row), $rows);
    }

    public function countCatalog(?string $tenantId = 'default', array $filters = []): int
    {
        [$whereSql, $params] = $this->buildCatalogConditions($tenantId, $filters);

        $sql = "SELECT COUNT(*) FROM media_tier_templates WHERE {$whereSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    public function getPendingApproval(int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare('SELECT * FROM media_tier_templates WHERE status = :status ORDER BY created_at ASC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':status', TierTemplateStatus::PENDING_APPROVAL->value, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): MediaTierTemplate => $this->hydrate($row), $rows);
    }

    public function countPendingApproval(): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM media_tier_templates WHERE status = :status');
        $stmt->execute(['status' => TierTemplateStatus::PENDING_APPROVAL->value]);

        return (int)$stmt->fetchColumn();
    }

    private function buildCatalogConditions(?string $tenantId, array $filters): array
    {
        $where = ['status = :status'];
        $params = ['status' => TierTemplateStatus::APPROVED->value];

        if ($tenantId !== null && $tenantId !== 'default') {
            $where[] = '(tenant_id IS NULL OR tenant_id = "default" OR tenant_id = :tenant_id)';
            $params['tenant_id'] = $tenantId;
        } else {
            $where[] = '(tenant_id IS NULL OR tenant_id = "default")';
        }

        if (!empty($filters['category'])) {
            $where[] = 'category = :category';
            $params['category'] = $filters['category'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(title LIKE :search_title OR description LIKE :search_desc)';
            $searchVal = '%' . $filters['search'] . '%';
            $params['search_title'] = $searchVal;
            $params['search_desc'] = $searchVal;
        }

        $orderSql = 'ORDER BY usage_count DESC, id DESC';
        if (!empty($filters['order_by'])) {
            if ($filters['order_by'] === 'newest') {
                $orderSql = 'ORDER BY created_at DESC, id DESC';
            } elseif ($filters['order_by'] === 'title') {
                $orderSql = 'ORDER BY title ASC';
            } elseif ($filters['order_by'] === 'popular') {
                $orderSql = 'ORDER BY usage_count DESC, id DESC';
            }
        }

        return [implode(' AND ', $where), $params, $orderSql];
    }

    private function hydrate(array $row): MediaTierTemplate
    {
        return new MediaTierTemplate(
            (int)$row['id'],
            isset($row['tenant_id']) ? (string)$row['tenant_id'] : null,
            (int)$row['created_by'],
            (string)$row['title'],
            (string)$row['slug'],
            isset($row['description']) ? (string)$row['description'] : null,
            (string)($row['category'] ?? 'anime'),
            !empty($row['default_tiers_json']) ? json_decode((string)$row['default_tiers_json'], true) : [],
            !empty($row['entry_pool_json']) ? json_decode((string)$row['entry_pool_json'], true) : [],
            TierTemplateStatus::from((string)$row['status']),
            isset($row['approved_by']) ? (int)$row['approved_by'] : null,
            isset($row['approved_at']) ? (string)$row['approved_at'] : null,
            isset($row['rejection_reason']) ? (string)$row['rejection_reason'] : null,
            (int)($row['usage_count'] ?? 0),
            (string)$row['created_at'],
            (string)$row['updated_at']
        );
    }
}
