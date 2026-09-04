<?php

declare(strict_types=1);

namespace App\Application\Admin\Dashboard;

use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;

final class DashboardQueryService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ThreadRepositoryInterface $threads,
        private readonly PostRepositoryInterface $posts,
        private readonly ReportRepositoryInterface $reports
    ) {}

    public function getMetrics(): array
    {
        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $userCount = $this->users->count();
        $threadCount = $this->threads->count();
        $postCount = $this->posts->count();
        $reportsCount = $this->reports->count(['status' => 'pending']);

        $usersThisWeek = $this->users->count(['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);
        $threadsThisWeek = $this->threads->count(['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);
        $postsThisWeek = $this->posts->count(['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);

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
