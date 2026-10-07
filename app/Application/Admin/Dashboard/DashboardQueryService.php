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
    ) {
    }

    public function getMetrics(): array
    {
        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $userCount = $this->users->count();
        $threadCount = $this->threads->count();
        $postCount = $this->posts->count();
        $reportsCount = $this->reports->count(['status' => \App\Domain\Enums\ReportStatus::PENDING->value]);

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

    public function getHealthStatus(): array
    {
        $dbStatus = true;
        try {
            $this->threads->count();
        } catch (\Throwable) {
            $dbStatus = false;
        }

        $cacheStatus = true;
        try {
            if (class_exists(\App\Cache\Cache::class)) {
                $cache = new \App\Cache\Cache();
                $key = 'health_chk_' . bin2hex(random_bytes(4));
                $cache->set($key, 'ok', 5);
                $cacheStatus = ($cache->get($key) === 'ok');
                $cache->delete($key);
            }
        } catch (\Throwable) {
            $cacheStatus = false;
        }

        $freeBytes = disk_free_space(sys_get_temp_dir());
        $storageStatus = $freeBytes === false || $freeBytes > 10 * 1024 * 1024;

        $searchStatus = true;
        $searchDriver = 'sql_fallback';
        try {
            if (function_exists('app') && app()->has(\App\Search\SearchManager::class)) {
                $searchManager = app(\App\Search\SearchManager::class);
                $searchStatus = $searchManager->isHealthy();
                $searchDriver = $searchManager->getDriver() ? 'meilisearch' : 'sql_fallback';
            }
        } catch (\Throwable) {
            $searchStatus = true;
            $searchDriver = 'sql_fallback';
        }

        $activeCount = ($dbStatus ? 1 : 0) + ($cacheStatus ? 1 : 0) + ($storageStatus ? 1 : 0) + ($searchStatus ? 1 : 0);
        $percentage = (int)(($activeCount / 4) * 100);

        return [
            'percentage' => $percentage,
            'status' => $percentage >= 100 ? 'operational' : ($percentage >= 50 ? 'degraded' : 'critical'),
            'database' => [
                'status' => $dbStatus,
                'name' => 'database_adapter',
            ],
            'cache' => [
                'status' => $cacheStatus,
                'name' => 'queue_adapter',
            ],
            'storage' => [
                'status' => $storageStatus,
                'name' => 'storage_adapter',
            ],
            'search' => [
                'status' => $searchStatus,
                'driver' => $searchDriver,
                'name' => 'search_adapter',
            ],
            'checked_at' => date('Y-m-d H:i:s'),
        ];
    }
}
