<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Modules\Forum\Application\Presenter\ForumStatsPresenter;
use App\Modules\Forum\Application\Query\ForumStatsResultDto;
use App\Modules\Forum\Application\Query\GetForumStatsQuery;
use App\Modules\Forum\Application\Query\GetForumStatsQueryHandler;
use App\View\Components\AbstractComponent;
use App\View\ViewModels\Metrics\MetricCardViewModel;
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

        try {
            $stats = app(GetForumStatsQueryHandler::class)
                ->handle(new GetForumStatsQuery())
                ->toArray();

            return array_merge($emptyStats, $stats, [
                'threads_count' => (int)($stats['threads'] ?? 0),
                'posts_count' => (int)($stats['posts'] ?? 0),
                'members_count' => (int)($stats['members'] ?? 0),
            ]);
        } catch (\Throwable) {
            return $emptyStats;
        }
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $cols = (int)($p['columns'] ?? 4);

        $grid = $slots['grid'] ?? null;
        if (!$grid instanceof MetricGridViewModel) {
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
            $grid = ForumStatsPresenter::present($dto, variant: $variant, columns: $cols);
        }

        $title = (string)__('theme.sidebar.statistics');
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('fs_', false)));
        $bodyId = "stats-body-{$widgetId}";
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $storageKey = "collapse_stats_{$widgetId}";

        $isCompact = !empty($p['compact']);

        ob_start();
        ?>
        <section class="site-statistics-section w-full<?= $isCompact ? ' site-statistics-section--compact' : '' ?>" aria-label="<?= sanitize($title) ?>">
            <div class="statistics-shell<?= $isCompact ? ' statistics-shell-compact' : '' ?> forum-card panel">
                <div class="panel__header statistics-header">
                    <h2 class="panel__title statistics-header__title">
                        <span class="panel__title-icon statistics-header__icon">
                            <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                        </span>
                        <span><?= sanitize($title) ?></span>
                    </h2>
                    <div class="panel__actions">
                        <button type="button" class="panel__collapse-btn" data-collapse-target="#<?= $bodyId ?>" aria-controls="<?= $bodyId ?>" data-collapse-storage="<?= $storageKey ?>" aria-expanded="true" aria-label="<?= $collapseLabel ?>" data-collapse-expand-label="<?= $expandLabel ?>" data-collapse-collapse-label="<?= $collapseLabel ?>">
                            <i class="fa-solid fa-chevron-up panel__collapse-icon" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div id="<?= $bodyId ?>" class="panel__body">
                    <?php
                    $templatePath = \App\Core\Path::themes('default/components/metrics/metric-grid.php');
        if (file_exists($templatePath)) {
            \App\Core\FileLoader::include($templatePath, ['grid' => $grid]);
        }
        ?>
                </div>
            </div>
        </section>
        <?php
        return (string)ob_get_clean();
    }
}
