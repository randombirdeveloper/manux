<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use Throwable;

trait OverviewPopularQueriesTrait
{
    private function fetchMostRepliedTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('most_replied_topics', 5);
            $periodDate = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->popularityPeriodDays} days")));

            $buildQuery = function (bool $withPeriod) use ($query, $tenantId, $limit, $periodDate): array {
                $postsSub = (new QueryBuilder($this->connection))
                    ->table('posts')
                    ->select('id', 'thread_id', 'created_at')
                    ->whereNull('deleted_at');
                if ($tenantId !== null) {
                    $postsSub->where(function (QueryBuilder $q) use ($tenantId) {
                        $q->where('tenant_id', '=', $tenantId)
                          ->orWhereNull('tenant_id');
                    });
                }

                $builder = (new QueryBuilder($this->connection))
                    ->table('threads', 't')
                    ->join('users', function ($j) {
                        $j->on('u.id', '=', 't.user_id')
                          ->whereNull('u.deleted_at');
                    }, 'u')
                    ->join('categories', function ($j) {
                        $j->on('c.id', '=', 't.category_id')
                          ->whereNull('c.deleted_at')
                          ->where('c.is_active', '=', 1);
                    }, 'c')
                    ->leftJoinSub($postsSub, 'p', 'p.thread_id', '=', 't.id')
                    ->select(
                        't.id',
                        't.title',
                        't.slug',
                        't.views',
                        't.created_at',
                        't.user_id',
                        'u.username',
                        'c.id AS category_id',
                        'c.name AS category_name',
                        'c.slug AS category_slug',
                        'c.icon AS category_icon',
                        new Expression('COUNT(p.id) AS reply_count')
                    )
                    ->whereNull('t.deleted_at');

                $this->applyTenantFilter($builder, 't', $tenantId);
                $this->applyThreadVisibility($builder, 't');
                $this->applyCategoryFilter($builder, $query, 'c');

                if ($withPeriod) {
                    $builder->where(function (QueryBuilder $q) use ($periodDate) {
                        $q->where('t.created_at', '>=', $periodDate)
                          ->orWhere('p.created_at', '>=', $periodDate);
                    });
                }

                $builder->groupBy(
                    't.id',
                    't.title',
                    't.slug',
                    't.views',
                    't.created_at',
                    't.user_id',
                    'u.username',
                    'c.id',
                    'c.name',
                    'c.slug',
                    'c.icon'
                );

                $rows = $builder->orderBy('reply_count', 'desc')
                    ->orderBy('t.created_at', 'desc')
                    ->limit($limit)
                    ->get();

                return is_array($rows) ? $rows : [];
            };

            $rows = $buildQuery(true);
            if (empty($rows)) {
                $rows = $buildQuery(false);
            }

            return $rows;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchMostRepliedTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchMostViewedTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('most_viewed_topics', 5);
            $periodDate = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->popularityPeriodDays} days")));

            $buildQuery = function (bool $withPeriod) use ($query, $tenantId, $limit, $periodDate): array {
                $sub = (new QueryBuilder($this->connection))
                    ->table('posts', 'p')
                    ->select(new Expression('COUNT(*)'))
                    ->whereColumn('p.thread_id', '=', 't.id')
                    ->whereNull('p.deleted_at');
                $this->applyTenantFilter($sub, 'p', $tenantId);

                $builder = (new QueryBuilder($this->connection))
                    ->table('threads', 't')
                    ->join('users', function ($j) {
                        $j->on('u.id', '=', 't.user_id')
                          ->whereNull('u.deleted_at');
                    }, 'u')
                    ->join('categories', function ($j) {
                        $j->on('c.id', '=', 't.category_id')
                          ->whereNull('c.deleted_at')
                          ->where('c.is_active', '=', 1);
                    }, 'c')
                    ->select(
                        't.id',
                        't.title',
                        't.slug',
                        't.views',
                        't.created_at',
                        't.user_id',
                        'u.username',
                        'c.id AS category_id',
                        'c.name AS category_name',
                        'c.slug AS category_slug',
                        'c.icon AS category_icon'
                    )
                    ->selectSub($sub, 'reply_count')
                    ->whereNull('t.deleted_at');

                $this->applyTenantFilter($builder, 't', $tenantId);
                $this->applyThreadVisibility($builder, 't');
                $this->applyCategoryFilter($builder, $query, 'c');

                if ($withPeriod) {
                    $builder->where('t.created_at', '>=', $periodDate);
                }

                $rows = $builder->orderBy('t.views', 'desc')
                    ->orderBy('t.created_at', 'desc')
                    ->limit($limit)
                    ->get();

                return is_array($rows) ? $rows : [];
            };

            $rows = $buildQuery(true);
            if (empty($rows)) {
                $rows = $buildQuery(false);
            }

            return $rows;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchMostViewedTopics failed: ' . $e->getMessage());
            return [];
        }
    }
}
