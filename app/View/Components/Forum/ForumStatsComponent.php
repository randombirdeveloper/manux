<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Modules\Forum\Application\Presenter\ForumStatsPresenter;
use App\Modules\Forum\Application\Query\ForumStatsResultDto;
use App\Modules\Forum\Application\Query\GetForumStatsQuery;
use App\Modules\Forum\Application\Query\GetForumStatsQueryHandler;
use App\View\Components\AbstractComponent;
use App\View\ViewModels\Metrics\MetricGridViewModel;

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
            'title' => '',
            'scope' => 'global',
            'columns' => 4,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'scope' => 'select:global,category',
            'columns' => 'number',
        ];
    }

    public static function getGlobalStats(): array
    {
        $emptyStats = [
            'threads' => 0,
            'posts' => 0,
            'members' => 0,
            'latest_member' => '',
            'threads_count' => 0,
            'posts_count' => 0,
            'members_count' => 0,
        ];

        if (!function_exists('app') || !app()->has(GetForumStatsQueryHandler::class)) {
            return $emptyStats;
        }

        $isRuntimeHttp = !defined('PHPUNIT_COMPOSER_INSTALL')
            && !defined('__PHPUNIT_PHAR__')
            && ((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production')) !== 'testing';

        if ($isRuntimeHttp && app()->has(\App\Cache\HybridCacheManager::class)) {
            try {
                $cache = app(\App\Cache\HybridCacheManager::class);
                $cached = $cache->get('forum:global_stats');
                if (is_array($cached)) {
                    return $cached;
                }
            } catch (\Throwable) {
                $cached = null;
            }
        }

        try {
            $stats = app(GetForumStatsQueryHandler::class)
                ->handle(new GetForumStatsQuery())
                ->toArray();

            $result = array_merge($emptyStats, $stats, [
                'threads_count' => (int)($stats['threads'] ?? 0),
                'posts_count' => (int)($stats['posts'] ?? 0),
                'members_count' => (int)($stats['members'] ?? 0),
            ]);

            if ($isRuntimeHttp && app()->has(\App\Cache\HybridCacheManager::class)) {
                try {
                    app(\App\Cache\HybridCacheManager::class)->set('forum:global_stats', $result, 60, ['forum_stats']);
                } catch (\Throwable) {
                    $isRuntimeHttp = false;
                }
            }

            return $result;
        } catch (\Throwable) {
            return $emptyStats;
        }
    }

    public function resolveContext(array $props = [], array $slots = []): array
    {
        $p = $this->mergeProps($props);
        $grid = $this->buildMetricGrid($p, $slots);
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('fs_', false)));
        $title = !empty($p['title']) ? (string)$p['title'] : (string)__('theme.sidebar.statistics');

        return array_replace(parent::resolveContext($props, $slots), [
            'grid' => $grid,
            'title' => $title,
            'widget_id' => $widgetId,
            'body_id' => "stats-body-{$widgetId}",
            'storage_key' => "collapse_stats_{$widgetId}",
            'collapse_label' => (string)__('theme.sections.collapse'),
            'expand_label' => (string)__('theme.sections.expand'),
            'is_compact' => !empty($p['compact']),
        ]);
    }

    public function render(array $props = [], array $slots = []): string
    {
        $ctx = $this->resolveContext($props, $slots);
        $metricGridHtml = function_exists('render_partial')
            ? render_partial('components/metrics/metric-grid', ['grid' => $ctx['grid']])
            : '';
        $latestMembersHtml = function_exists('render_partial')
            ? render_partial('widgets/latest-members-strip')
            : '';

        return $this->renderView('theme.default.block.forum.forum_stats', array_merge($ctx, [
            'metric_grid_html' => $metricGridHtml,
            'latest_members_html' => $latestMembersHtml,
        ]));
    }

    private function buildMetricGrid(array $p, array $slots): MetricGridViewModel
    {
        $cols = (int)($p['columns'] ?? 4);
        $grid = $slots['grid'] ?? null;
        if ($grid instanceof MetricGridViewModel) {
            return $grid;
        }

        $hasStatsSlot = array_key_exists('forumStats', $slots) || array_key_exists('stats', $slots);
        $stats = $hasStatsSlot
            ? (array)($slots['forumStats'] ?? ($slots['stats'] ?? []))
            : self::getGlobalStats();
        $threadsCount = (int)($stats['threads'] ?? ($stats['threads_count'] ?? ($stats['total_threads'] ?? 0)));
        $postsCount = (int)($stats['posts'] ?? ($stats['posts_count'] ?? ($stats['total_posts'] ?? 0)));
        $membersCount = (int)($stats['members'] ?? ($stats['members_count'] ?? ($stats['total_users'] ?? 0)));
        $latestMemberName = (string)($stats['latest_member'] ?? ($stats['latest_member_name'] ?? ''));
        if ($latestMemberName === '' && isset($slots['latest_member'])) {
            $lm = $slots['latest_member'];
            if (is_object($lm) && isset($lm->username)) {
                $latestMemberName = (string)$lm->username;
            } elseif (is_array($lm) && isset($lm['username'])) {
                $latestMemberName = (string)$lm['username'];
            } elseif (is_string($lm)) {
                $latestMemberName = $lm;
            }
        }

        $dto = new ForumStatsResultDto($threadsCount, $postsCount, $membersCount, $latestMemberName);
        $variant = !empty($p['compact']) ? 'compact' : 'forum';
        return ForumStatsPresenter::present($dto, variant: $variant, columns: $cols);
    }
}
