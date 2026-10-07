<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Modules\Discovery\Application\Port\FeedQueryPortInterface;

class DatabaseFeedQueryPort implements FeedQueryPortInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function getRecentThreads(int $limit = 20): array
    {
        $safeLimit = max(1, min($limit, 100));
        return (new QueryBuilder($this->connection))
            ->table('threads', 't')
            ->join('categories', function (JoinClause $j): void {
                $j->on('t.category_id', '=', 'c.id')->where('c.is_active', 1);
            }, 'c')
            ->join('users', 't.user_id', '=', 'u.id', 'u')
            ->select(
                't.id',
                't.title',
                't.slug',
                't.created_at',
                't.updated_at',
                'c.name as category_name',
                'c.slug as category_slug',
                'u.username as author'
            )
            ->selectSub(function (QueryBuilder $sub): void {
                $sub->table('posts', 'p')
                    ->select('p.content')
                    ->whereColumn('p.thread_id', '=', 't.id')
                    ->whereNull('p.deleted_at')
                    ->orderBy('p.id', 'ASC')
                    ->limit(1);
            }, 'content')
            ->whereNull('t.deleted_at')
            ->orderBy('t.created_at', 'DESC')
            ->limit($safeLimit)
            ->get();
    }

    public function getCategoryThreads(string $categorySlug, int $limit = 20): array
    {
        $safeLimit = max(1, min($limit, 100));
        return (new QueryBuilder($this->connection))
            ->table('threads', 't')
            ->join('categories', function (JoinClause $j): void {
                $j->on('t.category_id', '=', 'c.id')->where('c.is_active', 1);
            }, 'c')
            ->join('users', 't.user_id', '=', 'u.id', 'u')
            ->select(
                't.id',
                't.title',
                't.slug',
                't.created_at',
                't.updated_at',
                'c.name as category_name',
                'c.slug as category_slug',
                'u.username as author'
            )
            ->selectSub(function (QueryBuilder $sub): void {
                $sub->table('posts', 'p')
                    ->select('p.content')
                    ->whereColumn('p.thread_id', '=', 't.id')
                    ->whereNull('p.deleted_at')
                    ->orderBy('p.id', 'ASC')
                    ->limit(1);
            }, 'content')
            ->where('c.slug', $categorySlug)
            ->whereNull('t.deleted_at')
            ->orderBy('t.created_at', 'DESC')
            ->limit($safeLimit)
            ->get();
    }

    public function getThreadReplies(int $threadId, int $limit = 50): array
    {
        $safeLimit = max(1, min($limit, 100));
        return (new QueryBuilder($this->connection))
            ->table('posts', 'p')
            ->join('users', 'p.user_id', '=', 'u.id', 'u')
            ->join('threads', function (JoinClause $j): void {
                $j->on('p.thread_id', '=', 't.id')->whereNull('t.deleted_at');
            }, 't')
            ->select('p.id', 'p.content', 'p.created_at', 'p.updated_at', 'u.username as author', 't.title as thread_title', 't.slug as thread_slug')
            ->where('p.thread_id', $threadId)
            ->whereNull('p.deleted_at')
            ->orderBy('p.created_at', 'ASC')
            ->limit($safeLimit)
            ->get();
    }
}
