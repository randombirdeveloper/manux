<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Report;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AdminDashboardController extends ApiController
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        $users = $this->em->findBy(User::class);
        $threads = $this->em->findBy(Thread::class);
        $posts = $this->em->findBy(Post::class);
        $reports = $this->em->findBy(Report::class);

        $userCount = count($users);
        $threadCount = count($threads);
        $postCount = count($posts);

        $pendingReports = array_filter($reports, fn($r) => ($r->status ?? 'pending') === 'pending');
        $reportsCount = count($pendingReports);

        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $usersThisWeek = count(array_filter($users, fn($u) => isset($u->created_at) && $u->created_at >= $sevenDaysAgo));
        $threadsThisWeek = count(array_filter($threads, fn($t) => isset($t->created_at) && $t->created_at >= $sevenDaysAgo));
        $postsThisWeek = count(array_filter($posts, fn($p) => isset($p->created_at) && $p->created_at >= $sevenDaysAgo));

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
                'users_this_week' => $usersThisWeek,
                'users_growth_pct' => $calcGrowthPct($userCount, $usersThisWeek),
                'total_threads' => $threadCount,
                'threads_this_week' => $threadsThisWeek,
                'threads_growth_pct' => $calcGrowthPct($threadCount, $threadsThisWeek),
                'total_posts' => $postCount,
                'posts_this_week' => $postsThisWeek,
                'posts_growth_pct' => $calcGrowthPct($postCount, $postsThisWeek),
                'pending_reports' => $reportsCount,
            ],
        ]);
    }
}
