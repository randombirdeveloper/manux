<?php

declare(strict_types=1);

namespace App\Application\Admin\Dashboard;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Report;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

final class DashboardQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getMetrics(): array
    {
        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $userCount = $this->entities->count(User::class);
        $threadCount = $this->entities->count(Thread::class);
        $postCount = $this->entities->count(Post::class);
        $reportsCount = $this->entities->count(Report::class, ['status' => 'pending']);

        $usersThisWeek = $this->entities->count(User::class, ['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);
        $threadsThisWeek = $this->entities->count(Thread::class, ['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);
        $postsThisWeek = $this->entities->count(Post::class, ['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);

        $calcGrowthPct = static function (int $total, int $weekly): string {
            if ($total <= 0 || $weekly <= 0) {
                return "+0%";
            }
            if ($total === $weekly) {
                return "+100%";
            }
            $prev = max(1, $total - $weekly);
            $pct = (int) round(($weekly / $prev) * 100);
            return ($pct >= 0 ? "+" : "") . $pct . "%";
        };

        return [
            'total_users' => $userCount,
            'users_count' => $userCount,
            'users_this_week' => $usersThisWeek,
            'users_growth_pct' => $calcGrowthPct($userCount, $usersThisWeek),
            'total_threads' => $threadCount,
            'threads_count' => $threadCount,
            'threads_this_week' => $threadsThisWeek,
            'threads_growth_pct' => $calcGrowthPct($threadCount, $threadsThisWeek),
            'total_posts' => $postCount,
            'posts_count' => $postCount,
            'posts_this_week' => $postsThisWeek,
            'posts_growth_pct' => $calcGrowthPct($postCount, $postsThisWeek),
            'pending_reports' => $reportsCount,
            'reports_count' => $reportsCount,
        ];
    }
}
