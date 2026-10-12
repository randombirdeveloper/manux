<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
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
        $row = (new QueryBuilder($this->pdo))
            ->table('media_tier_templates')
            ->where('id', '=', $id)
            ->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug, ?string $tenantId = 'default'): ?MediaTierTemplate
    {
        if ($tenantId === null || $tenantId === 'default') {
            $row = (new QueryBuilder($this->pdo))
                ->table('media_tier_templates')
                ->where('slug', '=', $slug)
                ->where(function (QueryBuilder $q) {
                    $q->whereNull('tenant_id')
                      ->orWhere('tenant_id', '=', 'default');
                })
                ->first();
        } else {
            $row = (new QueryBuilder($this->pdo))
                ->table('media_tier_templates')
                ->where('slug', '=', $slug)
                ->where('tenant_id', '=', $tenantId)
                ->first();

            if ($row === null) {
                $row = (new QueryBuilder($this->pdo))
                    ->table('media_tier_templates')
                    ->where('slug', '=', $slug)
                    ->where(function (QueryBuilder $q) {
                        $q->whereNull('tenant_id')
                          ->orWhere('tenant_id', '=', 'default');
                    })
                    ->first();
            }
        }

        return $row ? $this->hydrate($row) : null;
    }

    public function save(MediaTierTemplate $template): int
    {
        (new QueryBuilder($this->pdo))
            ->table('media_tier_templates')
            ->insert([
                'tenant_id' => $template->getTenantId(),
                'created_by' => $template->getCreatedBy(),
                'title' => $template->getRawTitle(),
                'slug' => $template->getSlug(),
                'description' => $template->getRawDescription(),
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

        (new QueryBuilder($this->pdo))
            ->table('media_tier_templates')
            ->where('id', '=', $template->getId())
            ->update([
                'tenant_id' => $template->getTenantId(),
                'created_by' => $template->getCreatedBy(),
                'title' => $template->getRawTitle(),
                'slug' => $template->getSlug(),
                'description' => $template->getRawDescription(),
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

        return true;
    }

    public function delete(int $id): bool
    {
        (new QueryBuilder($this->pdo))
            ->table('media_tier_templates')
            ->where('id', '=', $id)
            ->delete();

        return true;
    }

    public function getCatalog(?string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_tier_templates');

        $this->applyCatalogFilters($builder, $tenantId, $filters);

        $rows = $builder->offset($offset)->limit($perPage)->get();

        return array_map(fn (array $row): MediaTierTemplate => $this->hydrate($row), is_array($rows) ? $rows : []);
    }

    public function countCatalog(?string $tenantId = 'default', array $filters = []): int
    {
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_tier_templates');

        $this->applyCatalogFilterConditions($builder, $tenantId, $filters);

        return $builder->count();
    }

    public function getPendingApproval(int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $rows = (new QueryBuilder($this->pdo))
            ->table('media_tier_templates')
            ->where('status', '=', TierTemplateStatus::PENDING_APPROVAL->value)
            ->orderBy('created_at', 'asc')
            ->offset($offset)
            ->limit($perPage)
            ->get();

        return array_map(fn (array $row): MediaTierTemplate => $this->hydrate($row), is_array($rows) ? $rows : []);
    }

    public function countPendingApproval(): int
    {
        return (new QueryBuilder($this->pdo))
            ->table('media_tier_templates')
            ->where('status', '=', TierTemplateStatus::PENDING_APPROVAL->value)
            ->count();
    }

    private function applyCatalogFilterConditions(QueryBuilder $builder, ?string $tenantId, array $filters): void
    {
        $builder->where('status', '=', TierTemplateStatus::APPROVED->value);

        if ($tenantId !== null && $tenantId !== 'default') {
            $builder->where(function (QueryBuilder $q) use ($tenantId) {
                $q->whereNull('tenant_id')
                  ->orWhere('tenant_id', '=', 'default')
                  ->orWhere('tenant_id', '=', $tenantId);
            });
        } else {
            $builder->where(function (QueryBuilder $q) {
                $q->whereNull('tenant_id')
                  ->orWhere('tenant_id', '=', 'default');
            });
        }

        if (!empty($filters['category'])) {
            $builder->where('category', '=', $filters['category']);
        }

        if (!empty($filters['search'])) {
            $searchVal = '%' . $filters['search'] . '%';
            $builder->where(function (QueryBuilder $q) use ($searchVal) {
                $q->where('title', 'LIKE', $searchVal)
                  ->orWhere('description', 'LIKE', $searchVal);
            });
        }
    }

    private function applyCatalogFilters(QueryBuilder $builder, ?string $tenantId, array $filters): void
    {
        $this->applyCatalogFilterConditions($builder, $tenantId, $filters);

        $orderBy = $filters['order_by'] ?? null;
        if ($orderBy === 'newest') {
            $builder->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        } elseif ($orderBy === 'title') {
            $builder->orderBy('title', 'asc');
        } else {
            $builder->orderBy('usage_count', 'desc')->orderBy('id', 'desc');
        }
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
