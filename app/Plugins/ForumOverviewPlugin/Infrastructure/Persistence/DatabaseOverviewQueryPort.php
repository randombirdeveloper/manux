<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSnapshot;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use PDO;
use Throwable;

final class DatabaseOverviewQueryPort implements OverviewQueryPortInterface
{
    use OverviewTopicQueriesTrait;
    use OverviewMemberQueriesTrait;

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

    public function fetch(OverviewQuery $query): OverviewSnapshot
    {
        $tenantId = $this->resolveTenantId($query->tenantKey);
        $data = [];

        foreach ($query->blocks as $block) {
            $data[$block] = match ($block) {
                'recent_topics' => $this->fetchRecentTopics($query, $tenantId),
                'active_topics' => $this->fetchActiveTopics($query, $tenantId),
                'recent_replies' => $this->fetchRecentReplies($query, $tenantId),
                'most_replied_topics' => $this->fetchMostRepliedTopics($query, $tenantId),
                'most_viewed_topics' => $this->fetchMostViewedTopics($query, $tenantId),
                'unanswered_topics' => $this->fetchUnansweredTopics($query, $tenantId),
                'online_members' => $this->fetchOnlineMembers($query, $tenantId),
                'new_members' => $this->fetchNewMembers($query, $tenantId),
                'top_posters' => $this->fetchTopPosters($query, $tenantId),
                'highest_reputation_members' => $this->fetchHighestReputationMembers($query, $tenantId),
                'forum_totals' => $this->fetchForumTotals($query, $tenantId),
                default => [],
            };
        }

        return new OverviewSnapshot(
            tenantKey: $query->tenantKey,
            data: $data,
            generatedAt: date('Y-m-d H:i:s')
        );
    }

    private function buildCategoryFilterSql(OverviewQuery $query, string $alias = 'c'): array
    {
        $mode = $query->categoryFilterMode;
        $ids = $query->categoryFilterIds;

        if (empty($ids) || $mode === 'all') {
            return ['', []];
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $idx => $id) {
            $pName = ':cat_id_' . $idx;
            $placeholders[] = $pName;
            $params[$pName] = (int)$id;
        }
        $inClause = implode(', ', $placeholders);

        if ($mode === 'whitelist') {
            return ["AND {$alias}.id IN ({$inClause})", $params];
        }

        if ($mode === 'blacklist') {
            return ["AND {$alias}.id NOT IN ({$inClause})", $params];
        }

        return ['', []];
    }

    private function buildTenantFilterSql(string $alias, ?int $tenantId): string
    {
        if ($tenantId === null) {
            return '';
        }

        return " AND ({$alias}.tenant_id = {$tenantId} OR {$alias}.tenant_id IS NULL)";
    }

    private function buildThreadVisibilitySql(string $alias): string
    {
        return $this->hasColumn('threads', 'is_private') ? "AND COALESCE({$alias}.is_private, 0) = 0" : '';
    }

    private function resolveTenantId(string $tenantKey): int
    {
        if (is_numeric($tenantKey)) {
            return (int)$tenantKey;
        }

        if ($tenantKey === 'default') {
            return 1;
        }

        try {
            if ($this->hasTable('tenants')) {
                $stmt = $this->pdo->prepare('SELECT id FROM tenants WHERE slug = :slug LIMIT 1');
                $stmt->execute([':slug' => $tenantKey]);
                $id = $stmt->fetchColumn();
                if ($id !== false && $id !== null) {
                    return (int)$id;
                }
            }
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] resolveTenantId failed: ' . $e->getMessage());
            return 1;
        }

        return 1;
    }

    private function hasTable(string $table): bool
    {
        try {
            $driver = $this->pdo instanceof PDO ? (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
            if ($driver === 'sqlite') {
                $stmt = $this->pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :t");
                $stmt->execute([':t' => $table]);
                return $stmt->fetchColumn() !== false;
            }
            $stmt = $this->pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t');
            $stmt->execute([':t' => $table]);
            return $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] hasTable failed: ' . $e->getMessage());
            return false;
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        try {
            $driver = $this->pdo instanceof PDO ? (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
            if ($driver === 'sqlite') {
                $stmt = $this->pdo->query("PRAGMA table_info({$table})");
                if ($stmt === false) {
                    return false;
                }
                $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($cols as $col) {
                    if (is_array($col) && ($col['name'] ?? '') === $column) {
                        return true;
                    }
                }
                return false;
            }
            $stmt = $this->pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c');
            $stmt->execute([':t' => $table, ':c' => $column]);
            return $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] hasColumn failed: ' . $e->getMessage());
            return false;
        }
    }
}
