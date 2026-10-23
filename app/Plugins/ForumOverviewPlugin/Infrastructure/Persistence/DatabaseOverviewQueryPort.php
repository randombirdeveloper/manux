<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\DatabaseInspectionService;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Database\TableGateway;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSnapshot;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use PDO;
use Throwable;

final class DatabaseOverviewQueryPort implements OverviewQueryPortInterface
{
    use OverviewTopicQueriesTrait;
    use OverviewPopularQueriesTrait;
    use OverviewMemberQueriesTrait;

    private Connection $connection;
    private DatabaseInspectionService $inspectionService;
    private TableGateway $tableGateway;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($connection !== null) {
            $this->connection = $connection;
        } elseif ($pdo !== null) {
            $this->connection = new Connection($pdo);
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = Connection::getSharedInstance() ?? new Connection();
        }

        $this->inspectionService = new DatabaseInspectionService($this->connection);
        $this->tableGateway = new TableGateway($this->connection);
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

    private function applyCategoryFilter(QueryBuilder $builder, OverviewQuery $query, string $alias = 'c'): void
    {
        $mode = $query->categoryFilterMode;
        $ids = $query->categoryFilterIds;

        if (empty($ids) || $mode === 'all') {
            return;
        }

        $intIds = array_map('intval', $ids);
        if ($mode === 'whitelist') {
            $builder->whereIn("{$alias}.id", $intIds);
        } elseif ($mode === 'blacklist') {
            $builder->whereNotIn("{$alias}.id", $intIds);
        }
    }

    private function applyTenantFilter(QueryBuilder $builder, string $alias, ?int $tenantId): void
    {
        if ($tenantId === null) {
            return;
        }

        $builder->where(function (QueryBuilder $q) use ($alias, $tenantId) {
            $q->where("{$alias}.tenant_id", '=', $tenantId)
              ->orWhereNull("{$alias}.tenant_id");
        });
    }

    private function applyThreadVisibility(QueryBuilder $builder, string $alias = 't'): void
    {
        if ($this->hasColumn('threads', 'is_private')) {
            $builder->where(function (QueryBuilder $q) use ($alias) {
                $q->where("{$alias}.is_private", '=', 0)
                  ->orWhereNull("{$alias}.is_private");
            });
        }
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
                $row = (new QueryBuilder($this->connection))
                    ->table('tenants')
                    ->select('id')
                    ->where('slug', '=', $tenantKey)
                    ->first();

                if (is_array($row) && isset($row['id'])) {
                    return (int)$row['id'];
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
            return $this->tableGateway->hasTable($table);
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] hasTable failed: ' . $e->getMessage());
            return false;
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        try {
            return $this->inspectionService->hasColumn($table, $column);
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] hasColumn failed: ' . $e->getMessage());
            return false;
        }
    }

    private function extractExcerpt(string $raw, int $maxLength = 200): string
    {
        $rawContent = function_exists('localized_value') ? (string)localized_value($raw) : $raw;
        $spacedHtml = str_replace('<', ' <', html_entity_decode($rawContent, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $plain = trim(strip_tags($spacedHtml));
        $cleanPlain = (string)preg_replace('/\s+/u', ' ', $plain);
        if ($cleanPlain === '') {
            return '';
        }

        return mb_strlen($cleanPlain) > $maxLength ? mb_substr($cleanPlain, 0, $maxLength) . '...' : $cleanPlain;
    }
}
