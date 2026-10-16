<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use Throwable;

trait OverviewTopicQueriesTrait
{
    private function fetchRecentTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('recent_topics', 5);

            $subQuery = (new QueryBuilder($this->connection))
                ->table('posts', 'p')
                ->select(new Expression('COUNT(*)'))
                ->whereColumn('p.thread_id', '=', 't.id')
                ->whereNull('p.deleted_at');
            $this->applyTenantFilter($subQuery, 'p', $tenantId);

            $builder = (new QueryBuilder($this->connection))
                ->table('threads', 't')
                ->leftJoin('users', function ($j) {
                    $j->on('u.id', '=', 't.user_id')
                      ->whereNull('u.deleted_at');
                }, 'u')
                ->leftJoin('categories', function ($j) {
                    $j->on('c.id', '=', 't.category_id')
                      ->whereNull('c.deleted_at');
                }, 'c')
                ->select(
                    't.id',
                    't.title',
                    't.slug',
                    't.views',
                    't.created_at',
                    't.user_id',
                    'u.username AS author_name',
                    'u.username',
                    'c.id AS category_id',
                    'c.name AS category_name',
                    'c.slug AS category_slug',
                    'c.icon AS category_icon'
                )
                ->selectSub($subQuery, 'reply_count')
                ->whereNull('t.deleted_at');

            $this->applyTenantFilter($builder, 't', $tenantId);
            $this->applyThreadVisibility($builder, 't');
            $this->applyCategoryFilter($builder, $query, 'c');

            $rows = $builder->orderBy('t.created_at', 'desc')
                ->orderBy('t.id', 'desc')
                ->limit($limit)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchRecentTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchActiveTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('active_topics', 5);

            $subReply = (new QueryBuilder($this->connection))
                ->table('posts', 'p')
                ->select(new Expression('COUNT(*)'))
                ->whereColumn('p.thread_id', '=', 't.id')
                ->whereNull('p.deleted_at');
            $this->applyTenantFilter($subReply, 'p', $tenantId);

            $subLastActive = (new QueryBuilder($this->connection))
                ->table('posts', 'p2')
                ->select(new Expression('MAX(p2.created_at)'))
                ->whereColumn('p2.thread_id', '=', 't.id')
                ->whereNull('p2.deleted_at');
            $this->applyTenantFilter($subLastActive, 'p2', $tenantId);

            $builder = (new QueryBuilder($this->connection))
                ->table('threads', 't')
                ->leftJoin('users', function ($j) {
                    $j->on('u.id', '=', 't.user_id')
                      ->whereNull('u.deleted_at');
                }, 'u')
                ->leftJoin('categories', function ($j) {
                    $j->on('c.id', '=', 't.category_id')
                      ->whereNull('c.deleted_at');
                }, 'c')
                ->select(
                    't.id',
                    't.title',
                    't.slug',
                    't.views',
                    't.created_at',
                    't.user_id',
                    'u.username AS author_name',
                    'u.username',
                    'c.id AS category_id',
                    'c.name AS category_name',
                    'c.slug AS category_slug',
                    'c.icon AS category_icon'
                )
                ->selectSub($subReply, 'reply_count')
                ->selectSubCoalesce($subLastActive, 't.created_at', 'last_active_at')
                ->whereNull('t.deleted_at');

            $this->applyTenantFilter($builder, 't', $tenantId);
            $this->applyThreadVisibility($builder, 't');
            $this->applyCategoryFilter($builder, $query, 'c');

            $rows = $builder->orderBy('last_active_at', 'desc')
                ->orderBy('t.id', 'desc')
                ->limit($limit)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchActiveTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchRecentReplies(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('recent_replies', 5);

            $builder = (new QueryBuilder($this->connection))
                ->table('posts', 'p')
                ->join('threads', function ($j) {
                    $j->on('t.id', '=', 'p.thread_id')
                      ->whereNull('t.deleted_at');
                }, 't')
                ->leftJoin('users', function ($j) {
                    $j->on('u.id', '=', 'p.user_id')
                      ->whereNull('u.deleted_at');
                }, 'u')
                ->leftJoin('categories', function ($j) {
                    $j->on('c.id', '=', 't.category_id')
                      ->whereNull('c.deleted_at');
                }, 'c')
                ->select(
                    'p.id',
                    'p.thread_id',
                    'p.content',
                    'p.created_at',
                    'p.user_id',
                    'u.username AS author_name',
                    'u.username',
                    't.title AS thread_title',
                    't.slug AS thread_slug',
                    'c.id AS category_id',
                    'c.name AS category_name',
                    'c.slug AS category_slug'
                )
                ->whereNull('p.deleted_at');

            $this->applyTenantFilter($builder, 'p', $tenantId);
            $this->applyThreadVisibility($builder, 't');
            $this->applyCategoryFilter($builder, $query, 'c');

            $rows = $builder->orderBy('p.created_at', 'desc')
                ->limit($limit)
                ->get();

            if (!is_array($rows)) {
                return [];
            }

            foreach ($rows as &$row) {
                $rawContent = localized_value((string)($row['content'] ?? ''));
                $plain = trim(strip_tags(html_entity_decode($rawContent, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $cleanPlain = (string)preg_replace('/\s+/', ' ', $plain);
                $row['excerpt'] = mb_strlen($cleanPlain) > 120 ? mb_substr($cleanPlain, 0, 120) . '...' : $cleanPlain;
            }
            unset($row);

            return $rows;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchRecentReplies failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchUnansweredTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('unanswered_topics', 5);

            $subNotExists = (new QueryBuilder($this->connection))
                ->table('posts', 'p')
                ->select(new Expression('1'))
                ->whereColumn('p.thread_id', '=', 't.id')
                ->whereNull('p.deleted_at');
            $this->applyTenantFilter($subNotExists, 'p', $tenantId);

            $builder = (new QueryBuilder($this->connection))
                ->table('threads', 't')
                ->leftJoin('users', function ($j) {
                    $j->on('u.id', '=', 't.user_id')
                      ->whereNull('u.deleted_at');
                }, 'u')
                ->leftJoin('categories', function ($j) {
                    $j->on('c.id', '=', 't.category_id')
                      ->whereNull('c.deleted_at');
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
                    'c.icon AS category_icon',
                    new Expression('0 AS reply_count')
                )
                ->whereNull('t.deleted_at')
                ->whereNotExists($subNotExists);

            $this->applyTenantFilter($builder, 't', $tenantId);
            $this->applyThreadVisibility($builder, 't');
            $this->applyCategoryFilter($builder, $query, 'c');

            $rows = $builder->orderBy('t.created_at', 'desc')
                ->orderBy('t.id', 'desc')
                ->limit($limit)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchUnansweredTopics failed: ' . $e->getMessage());
            return [];
        }
    }
}
