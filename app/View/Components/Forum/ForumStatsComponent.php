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
        $gridClass = $cols === 2 ? 'statistics-grid statistics-grid--cols-2' : 'statistics-grid';

        if ($scope === 'category' && isset($slots['category'])) {
            return $this->renderCategoryStats($slots['category'], $slots);
        }

        $stats = $slots['forumStats'] ?? ($slots['stats'] ?? []);
        $threadsCount = isset($stats['threads']) ? (int)$stats['threads'] : $this->resolveCount(ThreadRepositoryInterface::class);
        $postsCount = isset($stats['posts']) ? (int)$stats['posts'] : $this->resolveCount(PostRepositoryInterface::class);
        $membersCount = isset($stats['members']) ? (int)$stats['members'] : $this->resolveCount(UserRepositoryInterface::class);
        $latestMemberName = $this->resolveLatestMemberName($slots);

        $title = (string)__('theme.sidebar.statistics');
        $topicsLabel = (string)__('admin.nav.topics');
        $postsLabel = (string)__('admin.analytics.posts');
        $membersLabel = (string)__('admin.nav.members');
        $latestMemberLabel = (string)__('plugins.forum_overview.totals.latest_member');

        if ($scope === 'compact') {
            $summaryTitle = (string)__('theme.sidebar.statistics');
            return "<div class='panel sidebar-widget mb-6' data-widget-id='community-summary'>
                <div class='panel__header'>
                    <h3 class='panel__title'>
                        <span class='panel__title-icon'><i class='fa-solid fa-chart-pie'></i></span>
                        <span>{$summaryTitle}</span>
                    </h3>
                </div>
                <div class='panel__body p-4'>
                    <div class='grid grid-cols-2 gap-3 text-center'>
                        <div class='p-3 rounded-lg bg-[var(--color-bg-base)] border border-[var(--color-border-subtle)]'>
                            <div class='text-lg font-bold text-[var(--color-text)]'>" . number_format($threadsCount) . "</div>
                            <div class='text-xs text-[var(--color-text-secondary)]'>{$topicsLabel}</div>
                        </div>
                        <div class='p-3 rounded-lg bg-[var(--color-bg-base)] border border-[var(--color-border-subtle)]'>
                            <div class='text-lg font-bold text-[var(--color-text)]'>" . number_format($postsCount) . "</div>
                            <div class='text-xs text-[var(--color-text-secondary)]'>{$postsLabel}</div>
                        </div>
                        <div class='p-3 rounded-lg bg-[var(--color-bg-base)] border border-[var(--color-border-subtle)]'>
                            <div class='text-lg font-bold text-[var(--color-text)]'>" . number_format($membersCount) . "</div>
                            <div class='text-xs text-[var(--color-text-secondary)]'>{$membersLabel}</div>
                        </div>
                        <div class='p-3 rounded-lg bg-[var(--color-bg-base)] border border-[var(--color-border-subtle)]'>
                            <div class='text-sm font-semibold truncate text-[var(--color-text)]' title='" . htmlspecialchars($latestMemberName) . "'>" . htmlspecialchars($latestMemberName) . "</div>
                            <div class='text-xs text-[var(--color-text-secondary)]'>{$latestMemberLabel}</div>
                        </div>
                    </div>
                </div>
            </div>";
        }

        return "<section class='site-statistics-section w-full' aria-label='{$title}'>
            <div class='statistics-shell'>
                <div class='statistics-header'>
                    <h2 class='statistics-header__title'>
                        <span class='statistics-header__icon'>
                            <i class='fa-solid fa-chart-pie'></i>
                        </span>
                        <span>{$title}</span>
                    </h2>
                </div>
                <div class='{$gridClass}'>
                    <div class='stat-metric-card'>
                        <div class='stat-metric-icon'>
                            <i class='fa-solid fa-layer-group'></i>
                        </div>
                        <div class='stat-metric-content'>
                            <div class='stat-metric-value'>" . number_format($threadsCount) . "</div>
                            <div class='stat-metric-label'>{$topicsLabel}</div>
                        </div>
                    </div>
                    <div class='stat-metric-card'>
                        <div class='stat-metric-icon'>
                            <i class='fa-solid fa-comments'></i>
                        </div>
                        <div class='stat-metric-content'>
                            <div class='stat-metric-value'>" . number_format($postsCount) . "</div>
                            <div class='stat-metric-label'>{$postsLabel}</div>
                        </div>
                    </div>
                    <div class='stat-metric-card'>
                        <div class='stat-metric-icon'>
                            <i class='fa-solid fa-users'></i>
                        </div>
                        <div class='stat-metric-content'>
                            <div class='stat-metric-value'>" . number_format($membersCount) . "</div>
                            <div class='stat-metric-label'>{$membersLabel}</div>
                        </div>
                    </div>
                    <div class='stat-metric-card'>
                        <div class='stat-metric-icon'>
                            <i class='fa-solid fa-user-plus'></i>
                        </div>
                        <div class='stat-metric-content'>
                            <div class='stat-metric-value stat-metric-value--text'>" . htmlspecialchars($latestMemberName) . "</div>
                            <div class='stat-metric-label'>{$latestMemberLabel}</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>";
    }

    private function renderCategoryStats(mixed $cat, array $slots): string
    {
        $catId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
        $threadsCount = -1;

        if ($catId > 0 && function_exists('app') && app()->has(ThreadRepositoryInterface::class)) {
            try {
                $repo = app(ThreadRepositoryInterface::class);
                $threadsCount = (int)$repo->count(['category_id' => $catId]);
            } catch (\Throwable $e) {
                error_log('[ForumStatsComponent] ' . $e->getMessage());
                $threadsCount = -1;
            }
        }

        if ($threadsCount < 0) {
            $threadsCount = (int)($slots['total_threads'] ?? (is_object($cat) ? ($cat->thread_count ?? 0) : ($cat['thread_count'] ?? 0)));
            if ($threadsCount <= 0 && isset($slots['pagination']['total'])) {
                $threadsCount = (int)$slots['pagination']['total'];
            }
        }

        $title = (string)__('theme.sidebar.statistics');
        $topicsLabel = (string)__('admin.nav.topics');

        return "<div class='card p-5 mb-6 w-full'>
            <div class='flex items-center gap-2.5 pb-3 mb-3 border-b'>
                <i class='fa-solid fa-chart-pie text-primary text-sm'></i>
                <h3 class='text-sm font-bold m-0 tracking-tight'>{$title}</h3>
            </div>
            <div class='stat-metric-card'>
                <span class='stat-metric-label'>{$topicsLabel}</span>
                <span class='stat-metric-value'>" . number_format($threadsCount) . "</span>
            </div>
        </div>";
    }

    private function resolveLatestMemberName(array $slots): string
    {
        if (!empty($slots['latest_member'])) {
            $m = $slots['latest_member'];
            return is_object($m) ? (string)($m->username ?? '') : (string)($m['username'] ?? '');
        }

        if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            try {
                $repo = app(UserRepositoryInterface::class);
                $latest = $repo->findBy([], ['id' => 'DESC'], 1);
                if (!empty($latest[0])) {
                    $u = $latest[0];
                    return is_object($u) ? (string)($u->username ?? '') : (string)($u['username'] ?? '');
                }
            } catch (\Throwable $e) {
                error_log('[ForumStatsComponent] ' . $e->getMessage());
            }
        }

        return (string)__('admin.common.admin_user');
    }

    private function resolveCount(string $repoClass): int
    {
        if (function_exists('app') && app()->has($repoClass)) {
            try {
                $repo = app($repoClass);
                if (is_object($repo) && method_exists($repo, 'count')) {
                    return (int)$repo->count([]);
                }
            } catch (\Throwable $e) {
                error_log('[ForumStatsComponent] ' . $e->getMessage());
            }
        }
        return 0;
    }
}
