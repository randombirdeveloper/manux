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

        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('fs_', false)));
        $bodyId = "stats-body-{$widgetId}";
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $storageKey = "collapse_stats_{$widgetId}";

        if (!empty($p['compact'])) {
            return "<section class='site-statistics-section site-statistics-section--compact w-full' aria-label='{$title}'>
                <div class='statistics-shell-compact rounded-2xl border border-border bg-surface p-3.5 flex flex-wrap items-center justify-between gap-4 text-xs shadow-sm'>
                    <div class='flex items-center gap-2.5 font-semibold text-text'>
                        <i class='fa-solid fa-chart-pie text-primary text-sm' aria-hidden='true'></i>
                        <span>{$title}</span>
                    </div>
                    <div class='flex items-center gap-5 flex-wrap text-muted'>
                        <span class='inline-flex items-center gap-1.5'><i class='fa-solid fa-layer-group text-dim text-[11px]' aria-hidden='true'></i><strong class='text-text font-mono'>" . number_format($threadsCount) . "</strong> <span>{$topicsLabel}</span></span>
                        <span class='inline-flex items-center gap-1.5'><i class='fa-solid fa-comments text-dim text-[11px]' aria-hidden='true'></i><strong class='text-text font-mono'>" . number_format($postsCount) . "</strong> <span>{$postsLabel}</span></span>
                        <span class='inline-flex items-center gap-1.5'><i class='fa-solid fa-users text-dim text-[11px]' aria-hidden='true'></i><strong class='text-text font-mono'>" . number_format($membersCount) . "</strong> <span>{$membersLabel}</span></span>
                    </div>
                </div>
            </section>";
        }

        return "<section class='site-statistics-section w-full' aria-label='{$title}'>
            <div class='statistics-shell forum-card panel'>
                <div class='panel__header statistics-header'>
                    <h2 class='panel__title statistics-header__title'>
                        <span class='panel__title-icon statistics-header__icon'>
                            <i class='fa-solid fa-chart-pie'></i>
                        </span>
                        <span>{$title}</span>
                    </h2>
                    <div class='panel__actions'>
                        <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                            <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                        </button>
                    </div>
                </div>
                <div id='{$bodyId}' class='{$gridClass}'>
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
                            <div class='stat-metric-value text-sm truncate' title='" . sanitize($latestMemberName) . "'>" . sanitize($latestMemberName) . "</div>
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
        $threadsCount = 0;
        if (function_exists('app') && app()->has(ThreadRepositoryInterface::class)) {
            $repo = app(ThreadRepositoryInterface::class);
            $threadsCount = (int)$repo->count(['category_id' => $catId]);
        } else {
            if (isset($slots['pagination']['total'])) {
                $threadsCount = (int)$slots['pagination']['total'];
            }
        }

        $title = (string)__('theme.sidebar.statistics');
        $topicsLabel = (string)__('admin.nav.topics');
        $widgetId = (string)($slots['widget_id'] ?? uniqid('cs_', false));
        $bodyId = "cat-stats-body-{$widgetId}";
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $storageKey = "collapse_catstats_{$widgetId}";

        return "<div class='panel forum-card w-full' data-widget-id='category-stats'>
            <div class='panel__header'>
                <h3 class='panel__title'>
                    <span class='panel__title-icon'><i class='fa-solid fa-chart-pie'></i></span>
                    <span>{$title}</span>
                </h3>
                <div class='panel__actions'>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='panel__body'>
                <div class='stat-metric-card'>
                    <span class='stat-metric-label'>{$topicsLabel}</span>
                    <span class='stat-metric-value'>" . number_format($threadsCount) . "</span>
                </div>
            </div>
        </div>";
    }

    public static function getGlobalStats(): array
    {
        $threads = self::resolveFallbackCount(ThreadRepositoryInterface::class);
        $posts = self::resolveFallbackCount(PostRepositoryInterface::class);
        $members = self::resolveFallbackCount(UserRepositoryInterface::class);
        $latestMember = self::resolveGlobalLatestMemberName();

        return [
            'threads' => $threads,
            'posts' => $posts,
            'members' => $members,
            'latest_member' => $latestMember,
            'threads_count' => $threads,
            'posts_count' => $posts,
            'members_count' => $members,
        ];
    }

    private function resolveLatestMemberName(array $slots): string
    {
        if (!empty($slots['latest_member'])) {
            $m = $slots['latest_member'];
            return is_object($m) ? (string)($m->username ?? '') : (string)($m['username'] ?? '');
        }

        return self::resolveGlobalLatestMemberName();
    }

    private function resolveCount(string $repoClass): int
    {
        return self::resolveFallbackCount($repoClass);
    }

    private static function resolveFallbackCount(string $repoClass): int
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

    private static function resolveGlobalLatestMemberName(): string
    {
        if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            try {
                $repo = app(UserRepositoryInterface::class);
                if (is_object($repo) && method_exists($repo, 'findBy')) {
                    $latest = $repo->findBy([], ['id' => 'DESC'], 1);
                    if (!empty($latest[0])) {
                        $u = $latest[0];
                        return is_object($u) ? (string)($u->username ?? '') : (string)($u['username'] ?? '');
                    }
                }
            } catch (\Throwable $e) {
                error_log('[ForumStatsComponent] ' . $e->getMessage());
            }
        }

        return (string)__('admin.common.admin_user');
    }
}
