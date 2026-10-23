<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use Throwable;

trait OverviewMemberQueriesTrait
{
    private function fetchOnlineMembers(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            if (!$this->hasTable('user_security_sessions')) {
                return [];
            }

            $limit = $query->getLimit('online_members', 5);
            $cutoff = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->onlineWindowMinutes} minutes")));

            $builder = (new QueryBuilder($this->connection))
                ->table('user_security_sessions', 's')
                ->join('users', function ($j) {
                    $j->on('u.id', '=', 's.user_id')
                      ->whereNull('u.deleted_at')
                      ->where('u.is_active', '=', 1);
                }, 'u')
                ->select('u.id', 'u.username', 'u.avatar', new Expression('MAX(s.last_seen_at) AS last_seen_at'))
                ->whereNull('s.revoked_at')
                ->where('s.last_seen_at', '>=', $cutoff);

            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $builder->join('tenant_memberships', function ($j) use ($tenantId) {
                    $j->on('tm.user_id', '=', 'u.id')
                      ->where('tm.tenant_id', '=', $tenantId)
                      ->where('tm.status', '=', 'active');
                }, 'tm');
            }

            $rows = $builder->groupBy('u.id', 'u.username', 'u.avatar')
                ->orderBy('last_seen_at', 'desc')
                ->limit($limit)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchOnlineMembers failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchNewMembers(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('new_members', 5);

            $builder = (new QueryBuilder($this->connection))
                ->table('users', 'u')
                ->select('u.id', 'u.username', 'u.avatar', 'u.created_at')
                ->whereNull('u.deleted_at')
                ->where('u.is_active', '=', 1);

            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $builder->join('tenant_memberships', function ($j) use ($tenantId) {
                    $j->on('tm.user_id', '=', 'u.id')
                      ->where('tm.tenant_id', '=', $tenantId)
                      ->where('tm.status', '=', 'active');
                }, 'tm');
            }

            $rows = $builder->orderBy('u.created_at', 'desc')
                ->limit($limit)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchNewMembers failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchTopPosters(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('top_posters', 5);

            $builder = (new QueryBuilder($this->connection))
                ->table('posts', 'p')
                ->join('users', function ($j) {
                    $j->on('u.id', '=', 'p.user_id')
                      ->whereNull('u.deleted_at')
                      ->where('u.is_active', '=', 1);
                }, 'u')
                ->select('u.id', 'u.username', 'u.avatar', new Expression('COUNT(p.id) AS post_count'))
                ->whereNull('p.deleted_at');

            $this->applyTenantFilter($builder, 'p', $tenantId);

            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $builder->join('tenant_memberships', function ($j) use ($tenantId) {
                    $j->on('tm.user_id', '=', 'u.id')
                      ->where('tm.tenant_id', '=', $tenantId)
                      ->where('tm.status', '=', 'active');
                }, 'tm');
            }

            $rows = $builder->groupBy('u.id', 'u.username', 'u.avatar')
                ->orderBy('post_count', 'desc')
                ->limit($limit)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchTopPosters failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchHighestReputationMembers(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('highest_reputation_members', 5);

            if (!$this->hasColumn('users', 'reputation')) {
                return [];
            }

            $builder = (new QueryBuilder($this->connection))
                ->table('users', 'u')
                ->select('u.id', 'u.username', 'u.avatar', 'u.reputation')
                ->whereNull('u.deleted_at')
                ->where('u.is_active', '=', 1)
                ->where('u.reputation', '>', 0);

            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $builder->join('tenant_memberships', function ($j) use ($tenantId) {
                    $j->on('tm.user_id', '=', 'u.id')
                      ->where('tm.tenant_id', '=', $tenantId)
                      ->where('tm.status', '=', 'active');
                }, 'tm');
            }

            $rows = $builder->orderBy('u.reputation', 'desc')
                ->limit($limit)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable) {
            return [];
        }
    }

    private function fetchForumTotals(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $threadBuilder = (new QueryBuilder($this->connection))
                ->table('threads', 't')
                ->join('categories', function ($j) {
                    $j->on('c.id', '=', 't.category_id')
                      ->whereNull('c.deleted_at')
                      ->where('c.is_active', '=', 1);
                }, 'c')
                ->whereNull('t.deleted_at');
            $this->applyTenantFilter($threadBuilder, 't', $tenantId);
            $this->applyThreadVisibility($threadBuilder, 't');
            $this->applyCategoryFilter($threadBuilder, $query, 'c');
            $totalTopics = $threadBuilder->count();

            $postBuilder = (new QueryBuilder($this->connection))
                ->table('posts', 'p')
                ->join('threads', function ($j) {
                    $j->on('t.id', '=', 'p.thread_id')
                      ->whereNull('t.deleted_at');
                }, 't')
                ->join('categories', function ($j) {
                    $j->on('c.id', '=', 't.category_id')
                      ->whereNull('c.deleted_at')
                      ->where('c.is_active', '=', 1);
                }, 'c')
                ->whereNull('p.deleted_at');
            $this->applyTenantFilter($postBuilder, 'p', $tenantId);
            $this->applyThreadVisibility($postBuilder, 't');
            $this->applyCategoryFilter($postBuilder, $query, 'c');
            $totalPosts = $postBuilder->count();

            $memberBuilder = (new QueryBuilder($this->connection))
                ->table('users', 'u')
                ->whereNull('u.deleted_at')
                ->where('u.is_active', '=', 1);
            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $memberBuilder->join('tenant_memberships', function ($j) use ($tenantId) {
                    $j->on('tm.user_id', '=', 'u.id')
                      ->where('tm.tenant_id', '=', $tenantId)
                      ->where('tm.status', '=', 'active');
                }, 'tm');
            }
            $totalMembers = $memberBuilder->count();

            $onlineCount = 0;
            if ($this->hasTable('user_security_sessions')) {
                $cutoff = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->onlineWindowMinutes} minutes")));
                $onlineBuilder = (new QueryBuilder($this->connection))
                    ->table('user_security_sessions', 's')
                    ->join('users', function ($j) {
                        $j->on('u.id', '=', 's.user_id')
                          ->whereNull('u.deleted_at')
                          ->where('u.is_active', '=', 1);
                    }, 'u')
                    ->whereNull('s.revoked_at')
                    ->where('s.last_seen_at', '>=', $cutoff);

                if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                    $onlineBuilder->join('tenant_memberships', function ($j) use ($tenantId) {
                        $j->on('tm.user_id', '=', 'u.id')
                          ->where('tm.tenant_id', '=', $tenantId)
                          ->where('tm.status', '=', 'active');
                    }, 'tm');
                }

                $row = $onlineBuilder->select(new Expression('COUNT(DISTINCT s.user_id) as cnt'))->first();
                $onlineCount = (int)($row['cnt'] ?? 0);
            }

            $latestBuilder = (new QueryBuilder($this->connection))
                ->table('users', 'u')
                ->select('u.id', 'u.username', 'u.created_at')
                ->whereNull('u.deleted_at')
                ->where('u.is_active', '=', 1);

            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $latestBuilder->join('tenant_memberships', function ($j) use ($tenantId) {
                    $j->on('tm.user_id', '=', 'u.id')
                      ->where('tm.tenant_id', '=', $tenantId)
                      ->where('tm.status', '=', 'active');
                }, 'tm');
            }

            $latestRow = $latestBuilder->orderBy('u.created_at', 'desc')->first();
            $latestMember = (is_array($latestRow) && !empty($latestRow['username'])) ? $latestRow : null;

            return [
                'total_topics' => $totalTopics,
                'total_posts' => $totalPosts,
                'total_members' => $totalMembers,
                'online_members_count' => $onlineCount,
                'latest_member' => $latestMember,
            ];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchForumTotals failed: ' . $e->getMessage());
            return [
                'total_topics' => 0,
                'total_posts' => 0,
                'total_members' => 0,
                'online_members_count' => 0,
                'latest_member' => null,
            ];
        }
    }
}
