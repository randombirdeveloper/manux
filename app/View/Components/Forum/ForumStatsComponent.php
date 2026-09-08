<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\View\Components\AbstractComponent;

final class ForumStatsComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'forum-stats';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'chart-pie';
    }

    public function getDefaultProps(): array
    {
        return [
            'scope' => 'global',
            'columns' => 4,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'scope' => 'select:global,category',
            'columns' => 'number',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $scope = (string)($p['scope'] ?? 'global');
        $cols = (int)($p['columns'] ?? 4);
        $gridClass = $cols === 2 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4';

        if ($scope === 'category' && isset($slots['category'])) {
            return $this->renderCategoryStats($slots['category'], $slots);
        }

        $stats = $slots['forumStats'] ?? ($slots['stats'] ?? []);
        $threadsCount = isset($stats['threads']) ? (int)$stats['threads'] : $this->resolveCount(ThreadRepositoryInterface::class);
        $postsCount = isset($stats['posts']) ? (int)$stats['posts'] : $this->resolveCount(PostRepositoryInterface::class);
        $membersCount = isset($stats['members']) ? (int)$stats['members'] : $this->resolveCount(UserRepositoryInterface::class);

        $title = (string)__('theme.sidebar.statistics');
        $topicsLabel = (string)__('admin.nav.topics');
        $postsLabel = (string)__('admin.analytics.posts');
        $membersLabel = (string)__('admin.nav.members');
        $activityLabel = (string)__('theme.sidebar.latest_activity');

        return "<section class='site-statistics-section my-6 w-full' aria-label='{$title}'>
            <div class='statistics-shell bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-white/10 p-6 shadow-xl'>
                <div class='statistics-header flex items-center justify-between gap-4 pb-4 mb-4 border-b border-white/5'>
                    <h2 class='text-lg font-bold text-white tracking-tight flex items-center gap-2.5 m-0'>
                        <span class='w-8 h-8 rounded-lg bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-sm'>
                            <i class='fa-solid fa-chart-pie'></i>
                        </span>
                        <span>{$title}</span>
                    </h2>
                </div>
                <div class='grid {$gridClass} gap-4'>
                    <div class='stat-metric-card flex items-center gap-3.5 p-4 rounded-xl bg-white/[0.02] border border-white/5'>
                        <div class='stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0'>
                            <i class='fa-solid fa-layer-group'></i>
                        </div>
                        <div class='min-w-0 flex-1'>
                            <div class='text-2xl font-bold text-white font-mono'>" . number_format($threadsCount) . "</div>
                            <div class='text-xs font-semibold uppercase tracking-wider text-dark-muted'>{$topicsLabel}</div>
                        </div>
                    </div>
                    <div class='stat-metric-card flex items-center gap-3.5 p-4 rounded-xl bg-white/[0.02] border border-white/5'>
                        <div class='stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0'>
                            <i class='fa-solid fa-comments'></i>
                        </div>
                        <div class='min-w-0 flex-1'>
                            <div class='text-2xl font-bold text-white font-mono'>" . number_format($postsCount) . "</div>
                            <div class='text-xs font-semibold uppercase tracking-wider text-dark-muted'>{$postsLabel}</div>
                        </div>
                    </div>
                    <div class='stat-metric-card flex items-center gap-3.5 p-4 rounded-xl bg-white/[0.02] border border-white/5'>
                        <div class='stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0'>
                            <i class='fa-solid fa-users'></i>
                        </div>
                        <div class='min-w-0 flex-1'>
                            <div class='text-2xl font-bold text-white font-mono'>" . number_format($membersCount) . "</div>
                            <div class='text-xs font-semibold uppercase tracking-wider text-dark-muted'>{$membersLabel}</div>
                        </div>
                    </div>
                    <div class='stat-metric-card flex items-center gap-3.5 p-4 rounded-xl bg-white/[0.02] border border-white/5'>
                        <div class='stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0'>
                            <i class='fa-solid fa-chart-line'></i>
                        </div>
                        <div class='min-w-0 flex-1'>
                            <div class='text-sm font-bold text-white truncate'>{$activityLabel}</div>
                            <div class='text-xs text-dark-muted truncate'>" . htmlspecialchars((string)__('theme.sidebar.welcome_guest')) . "</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>";
    }

    private function renderCategoryStats(mixed $cat, array $slots): string
    {
        $threadsCount = (int)($slots['pagination']['total'] ?? ($slots['total_threads'] ?? (is_object($cat) ? ($cat->thread_count ?? 0) : ($cat['thread_count'] ?? 0))));
        $title = (string)__('theme.sidebar.statistics');
        $topicsLabel = (string)__('admin.nav.topics');

        return "<div class='card bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-5 shadow-xl mb-6 w-full'>
            <div class='flex items-center gap-2.5 pb-3 mb-3 border-b border-white/5'>
                <i class='fa-solid fa-chart-pie text-brand-500 text-sm'></i>
                <h3 class='text-sm font-bold text-white m-0 tracking-tight'>{$title}</h3>
            </div>
            <div class='flex items-center justify-between p-3 rounded-xl bg-white/[0.02] border border-white/5'>
                <span class='text-xs text-dark-muted font-medium'>{$topicsLabel}</span>
                <span class='text-lg font-bold text-white font-mono'>" . number_format($threadsCount) . "</span>
            </div>
        </div>";
    }

    private function resolveCount(string $repoClass): int
    {
        if (function_exists('app') && app()->has($repoClass)) {
            $repo = app($repoClass);
            if (is_object($repo) && method_exists($repo, 'count')) {
                return (int)$repo->count([]);
            }
        }
        return 0;
    }
}
