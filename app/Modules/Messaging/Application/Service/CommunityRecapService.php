<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Service;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use App\I18n\Translator;
use Throwable;

final class CommunityRecapService
{
    private Connection $connection;
    private Translator $translator;

    public function __construct(?Connection $connection = null, ?Translator $translator = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->translator = $translator ?? new Translator();
    }

    public function generateCommunityRecap(
        string $period = 'weekly',
        string|int $tenantId = 'default',
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {
        $now = date('Y-m-d H:i:s');
        $start = $fromDate ?? ($period === 'monthly' ? date('Y-m-d H:i:s', strtotime('-30 days')) : date('Y-m-d H:i:s', strtotime('-7 days')));
        $end = $toDate ?? $now;
        $tenantStr = (string)$tenantId;

        $topThreads = [];
        $topContributors = [];
        $totalThreads = 0;
        $totalPosts = 0;

        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('threads')
                ->select('id', 'title', 'slug', 'views', 'category_id', 'created_at')
                ->where('created_at', '>=', $start)
                ->where('created_at', '<=', $end)
                ->where('is_locked', 0);

            if ($tenantStr !== 'default' && $tenantStr !== '0' && $tenantStr !== '') {
                $qb->where(function (QueryBuilder $q) use ($tenantStr): void {
                    $q->where('tenant_id', '=', $tenantStr)
                      ->orWhere('tenant_id', '=', (int)$tenantStr);
                });
            }

            $threads = $qb->orderBy('views', 'DESC')->limit(10)->get();
            $topThreads = array_map(static fn (array $t): array => [
                'id' => (int)$t['id'],
                'title' => (string)$t['title'],
                'slug' => (string)($t['slug'] ?? ''),
                'views' => (int)($t['views'] ?? 0),
                'created_at' => (string)($t['created_at'] ?? ''),
            ], $threads);

            $countQb = (new QueryBuilder($this->connection))
                ->table('threads')
                ->where('created_at', '>=', $start)
                ->where('created_at', '<=', $end);
            if ($tenantStr !== 'default' && $tenantStr !== '0' && $tenantStr !== '') {
                $countQb->where(function (QueryBuilder $q) use ($tenantStr): void {
                    $q->where('tenant_id', '=', $tenantStr)
                      ->orWhere('tenant_id', '=', (int)$tenantStr);
                });
            }
            $totalThreads = $countQb->count();
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $postCountQb = (new QueryBuilder($this->connection))
                ->table('posts')
                ->where('created_at', '>=', $start)
                ->where('created_at', '<=', $end);
            $totalPosts = $postCountQb->count();
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $contributors = (new QueryBuilder($this->connection))
                ->table('posts')
                ->join('users', 'posts.user_id', '=', 'users.id')
                ->select('users.id', 'users.username', QueryBuilder::raw('COUNT(posts.id) as post_count'))
                ->where('posts.created_at', '>=', $start)
                ->where('posts.created_at', '<=', $end)
                ->groupBy('users.id', 'users.username')
                ->orderBy('post_count', 'DESC')
                ->limit(5)
                ->get();

            $topContributors = array_map(static fn (array $c): array => [
                'user_id' => (int)$c['id'],
                'username' => (string)$c['username'],
                'post_count' => (int)($c['post_count'] ?? 0),
            ], $contributors);
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        return [
            'period' => $period,
            'tenant_id' => $tenantStr,
            'from_date' => $start,
            'to_date' => $end,
            'statistics' => [
                'new_threads' => $totalThreads,
                'new_posts' => $totalPosts,
            ],
            'top_threads' => $topThreads,
            'top_contributors' => $topContributors,
        ];
    }

    public function generateUserPersonalRecap(
        int $userId,
        string $period = 'weekly',
        string|int $tenantId = 'default',
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {
        $now = date('Y-m-d H:i:s');
        $start = $fromDate ?? ($period === 'monthly' ? date('Y-m-d H:i:s', strtotime('-30 days')) : date('Y-m-d H:i:s', strtotime('-7 days')));
        $end = $toDate ?? $now;

        $userThreads = 0;
        $userPosts = 0;
        $reactionsReceived = 0;

        try {
            $userThreads = (new QueryBuilder($this->connection))
                ->table('threads')
                ->where('user_id', '=', $userId)
                ->where('created_at', '>=', $start)
                ->where('created_at', '<=', $end)
                ->count();
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $userPosts = (new QueryBuilder($this->connection))
                ->table('posts')
                ->where('user_id', '=', $userId)
                ->where('created_at', '>=', $start)
                ->where('created_at', '<=', $end)
                ->count();
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $reactionsReceived = (new QueryBuilder($this->connection))
                ->table('post_reactions')
                ->join('posts', 'post_reactions.post_id', '=', 'posts.id')
                ->where('posts.user_id', '=', $userId)
                ->where('post_reactions.created_at', '>=', $start)
                ->where('post_reactions.created_at', '<=', $end)
                ->count();
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        return [
            'user_id' => $userId,
            'period' => $period,
            'tenant_id' => (string)$tenantId,
            'from_date' => $start,
            'to_date' => $end,
            'personal_stats' => [
                'threads_created' => $userThreads,
                'posts_written' => $userPosts,
                'reactions_received' => $reactionsReceived,
            ],
        ];
    }
}
