<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Plugins\ContentShieldPlugin\Domain\ShieldCategory;
use App\Plugins\ContentShieldPlugin\Domain\ShieldIncident;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRule;
use App\Plugins\ContentShieldPlugin\Domain\ShieldWhitelistEntry;
use PDO;

final class PdoShieldRepository implements ShieldRepositoryInterface
{
    use PdoShieldHydratorTrait;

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

    public function findActiveRules(string $tenantId = 'default'): array
    {
        try {
            $rows = (new QueryBuilder($this->connection))->table('content_shield_rules')->where('tenant_id', $tenantId)->where('is_active', 1)->orderBy('id', 'ASC')->get();
            return array_map([$this, 'hydrateRule'], $rows);
        } catch (\Throwable) {
            return [];
        }
    }

    public function findAllRules(string $tenantId = 'default', int $limit = 200, int $offset = 0): array
    {
        $rows = (new QueryBuilder($this->connection))->table('content_shield_rules')->where('tenant_id', $tenantId)->orderBy('id', 'DESC')->limit(max(1, $limit))->offset(max(0, $offset))->get();
        return array_map([$this, 'hydrateRule'], $rows);
    }

    public function findRuleById(int $id, string $tenantId = 'default'): ?ShieldRule
    {
        $row = (new QueryBuilder($this->connection))->table('content_shield_rules')->where('id', $id)->where('tenant_id', $tenantId)->first();
        return $row ? $this->hydrateRule($row) : null;
    }

    public function saveRule(ShieldRule $rule): ShieldRule
    {
        $now = date('Y-m-d H:i:s');
        if ($rule->id === null) {
            $id = (new QueryBuilder($this->connection))
                ->table('content_shield_rules')
                ->insertGetId([
                    'tenant_id' => $rule->tenantId,
                    'category_id' => $rule->categoryId,
                    'pattern' => $rule->pattern,
                    'match_type' => $rule->matchType,
                    'severity_override' => $rule->severityOverride,
                    'is_active' => $rule->isActive ? 1 : 0,
                    'created_at' => $now,
                ]);

            $rule->id = (int)$id;
            $rule->createdAt = $now;
            return $rule;
        }

        (new QueryBuilder($this->connection))
            ->table('content_shield_rules')
            ->where('id', $rule->id)
            ->where('tenant_id', $rule->tenantId)
            ->update([
                'category_id' => $rule->categoryId,
                'pattern' => $rule->pattern,
                'match_type' => $rule->matchType,
                'severity_override' => $rule->severityOverride,
                'is_active' => $rule->isActive ? 1 : 0,
            ]);

        return $rule;
    }

    public function deleteRule(int $id, string $tenantId = 'default'): bool
    {
        (new QueryBuilder($this->connection))->table('content_shield_rules')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        return true;
    }

    public function countRules(string $tenantId = 'default'): int
    {
        return (new QueryBuilder($this->connection))->table('content_shield_rules')->where('tenant_id', $tenantId)->count();
    }

    public function findCategories(string $tenantId = 'default'): array
    {
        try {
            $rows = (new QueryBuilder($this->connection))->table('content_shield_categories')->where('tenant_id', $tenantId)->orderBy('id', 'ASC')->get();
            return array_map([$this, 'hydrateCategory'], $rows);
        } catch (\Throwable) {
            return [];
        }
    }

    public function findCategoryById(int $id, string $tenantId = 'default'): ?ShieldCategory
    {
        $row = (new QueryBuilder($this->connection))->table('content_shield_categories')->where('id', $id)->where('tenant_id', $tenantId)->first();
        return $row ? $this->hydrateCategory($row) : null;
    }

    public function saveCategory(ShieldCategory $category): ShieldCategory
    {
        $now = date('Y-m-d H:i:s');
        if ($category->id === null) {
            $id = (new QueryBuilder($this->connection))
                ->table('content_shield_categories')
                ->insertGetId([
                    'tenant_id' => $category->tenantId,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'default_action' => $category->defaultAction,
                    'severity' => $category->severity,
                    'badge_color' => $category->badgeColor,
                    'is_active' => $category->isActive ? 1 : 0,
                    'created_at' => $now,
                ]);

            $category->id = (int)$id;
            $category->createdAt = $now;
            return $category;
        }

        (new QueryBuilder($this->connection))
            ->table('content_shield_categories')
            ->where('id', $category->id)
            ->where('tenant_id', $category->tenantId)
            ->update([
                'name' => $category->name,
                'slug' => $category->slug,
                'default_action' => $category->defaultAction,
                'severity' => $category->severity,
                'badge_color' => $category->badgeColor,
                'is_active' => $category->isActive ? 1 : 0,
            ]);

        return $category;
    }

    public function deleteCategory(int $id, string $tenantId = 'default'): bool
    {
        (new QueryBuilder($this->connection))->table('content_shield_categories')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        return true;
    }

    public function findWhitelist(string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))->table('content_shield_whitelist')->where('tenant_id', $tenantId)->orderBy('word', 'ASC')->get();
        return array_map([$this, 'hydrateWhitelist'], $rows);
    }

    public function saveWhitelistEntry(ShieldWhitelistEntry $entry): ShieldWhitelistEntry
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))->table('content_shield_whitelist')->insertGetId([
            'tenant_id' => $entry->tenantId,
            'word' => mb_strtolower($entry->word, 'UTF-8'),
            'reason' => $entry->reason,
            'created_at' => $now,
        ]);
        $entry->id = (int)$id;
        $entry->createdAt = $now;
        return $entry;
    }

    public function deleteWhitelistEntry(int $id, string $tenantId = 'default'): bool
    {
        (new QueryBuilder($this->connection))->table('content_shield_whitelist')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        return true;
    }

    public function isWordWhitelisted(string $word, string $tenantId = 'default'): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('content_shield_whitelist')
            ->where('tenant_id', $tenantId)
            ->where('word', mb_strtolower(trim($word), 'UTF-8'))
            ->exists();
    }

    public function saveIncident(ShieldIncident $incident): ShieldIncident
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('content_shield_incidents')
            ->insertGetId([
                'tenant_id' => $incident->tenantId,
                'content_type' => $incident->contentType,
                'content_id' => $incident->contentId,
                'user_id' => $incident->userId,
                'matched_rule_id' => $incident->matchedRuleId,
                'matched_word' => $incident->matchedWord,
                'original_snippet' => $incident->originalSnippet,
                'action_taken' => $incident->actionTaken,
                'status' => $incident->status,
                'created_at' => $now,
            ]);

        $incident->id = (int)$id;
        $incident->createdAt = $now;
        return $incident;
    }

    public function findIncidents(string $tenantId = 'default', int $limit = 50, int $offset = 0): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('content_shield_incidents')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'DESC')
            ->limit(max(1, $limit))
            ->offset(max(0, $offset))
            ->get();

        return array_map([$this, 'hydrateIncident'], $rows);
    }

    public function countIncidents(string $tenantId = 'default'): int
    {
        return (new QueryBuilder($this->connection))
            ->table('content_shield_incidents')
            ->where('tenant_id', $tenantId)
            ->count();
    }

    public function updateIncidentStatus(int $id, string $status, string $tenantId = 'default'): bool
    {
        (new QueryBuilder($this->connection))
            ->table('content_shield_incidents')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update(['status' => $status]);

        return true;
    }

    public function getIncidentStats(string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('content_shield_incidents')
            ->select('status', new Expression('COUNT(*) as cnt'))
            ->where('tenant_id', $tenantId)
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $intRows = array_map('intval', $rows);
        return [
            'total' => array_sum($intRows),
            'pending' => $intRows['pending'] ?? 0,
            'confirmed' => $intRows['confirmed'] ?? 0,
            'dismissed' => $intRows['dismissed'] ?? 0,
        ];
    }
}
