<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Report;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AdminDashboardController extends ApiController
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $userCount = $this->em->count(User::class);
        $threadCount = $this->em->count(Thread::class);
        $postCount = $this->em->count(Post::class);
        $reportsCount = $this->em->count(Report::class, ['status' => 'pending']);

        $usersThisWeek = $this->em->count(User::class, ['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);
        $threadsThisWeek = $this->em->count(Thread::class, ['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);
        $postsThisWeek = $this->em->count(Post::class, ['created_at' => ['operator' => '>=', 'value' => $sevenDaysAgo]]);

        $calcGrowthPct = function (int $total, int $weekly): string {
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

        return $this->jsonResponse([
            'system' => defined('APP_NAME') ? APP_NAME : 'Manux',
            'version' => '2.0.0-DDD',
            'status' => 'healthy',
            'metrics' => [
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
            ],
        ]);
    }
}
