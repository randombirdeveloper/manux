<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\DTO;

use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewColumnRatio;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewDensity;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewLayoutMode;

final class OverviewSettingsFactory
{
    public static function fromArray(array $data): OverviewSettings
    {
        $mode = isset($data['mode']) && is_string($data['mode'])
            ? (OverviewLayoutMode::tryFrom($data['mode']) ?? OverviewLayoutMode::Tabs)
            : OverviewLayoutMode::Tabs;

        $columnRatio = isset($data['column_ratio']) && is_string($data['column_ratio'])
            ? (OverviewColumnRatio::tryFrom($data['column_ratio']) ?? OverviewColumnRatio::FiftyFifty)
            : OverviewColumnRatio::FiftyFifty;

        $density = isset($data['density']) && is_string($data['density'])
            ? (OverviewDensity::tryFrom($data['density']) ?? OverviewDensity::Comfortable)
            : OverviewDensity::Comfortable;

        $validBlocks = OverviewBlock::allValues();

        $filterBlocks = static function (mixed $rawList) use ($validBlocks): array {
            if (!is_array($rawList)) {
                return [];
            }
            $clean = [];
            foreach ($rawList as $b) {
                if (is_string($b) && in_array($b, $validBlocks, true) && !in_array($b, $clean, true)) {
                    $clean[] = $b;
                }
            }
            return $clean;
        };

        $enabledTabs = isset($data['enabled_tabs']) ? $filterBlocks($data['enabled_tabs']) : null;
        if (empty($enabledTabs)) {
            $enabledTabs = $validBlocks;
        }

        $defaultTab = isset($data['default_tab']) && is_string($data['default_tab'])
            ? $data['default_tab']
            : 'recent_topics';

        $leftBlocks = isset($data['left_blocks']) ? $filterBlocks($data['left_blocks']) : null;
        if ($leftBlocks === null) {
            $leftBlocks = ['recent_topics', 'recent_replies', 'most_replied_topics', 'most_viewed_topics'];
        }

        $rightBlocks = isset($data['right_blocks']) ? $filterBlocks($data['right_blocks']) : null;
        if ($rightBlocks === null) {
            $rightBlocks = ['online_members', 'new_members', 'top_posters', 'highest_reputation_members', 'forum_totals'];
        }

        $defaultLimits = [
            'recent_topics' => 5,
            'recent_replies' => 5,
            'most_replied_topics' => 5,
            'most_viewed_topics' => 5,
            'online_members' => 5,
            'new_members' => 5,
            'top_posters' => 5,
            'highest_reputation_members' => 5,
            'forum_totals' => 5,
        ];

        $perBlockLimits = $defaultLimits;
        if (isset($data['per_block_limits']) && is_array($data['per_block_limits'])) {
            foreach ($data['per_block_limits'] as $blockKey => $limitVal) {
                if (in_array($blockKey, $validBlocks, true) && is_numeric($limitVal)) {
                    $perBlockLimits[$blockKey] = max(1, min(20, (int)$limitVal));
                }
            }
        }

        $titles = array_fill_keys(supported_locales(), '');
        if (isset($data['titles']) && is_array($data['titles'])) {
            foreach (supported_locales() as $loc) {
                if (isset($data['titles'][$loc]) && is_string($data['titles'][$loc])) {
                    $titles[$loc] = trim($data['titles'][$loc]);
                }
            }
        }

        $categoryFilterIds = [];
        if (isset($data['category_filter_ids']) && is_array($data['category_filter_ids'])) {
            foreach ($data['category_filter_ids'] as $cid) {
                if (is_numeric($cid)) {
                    $categoryFilterIds[] = (int)$cid;
                }
            }
        }

        $avatarOverrides = [];
        if (isset($data['avatar_overrides']) && is_array($data['avatar_overrides'])) {
            foreach ($data['avatar_overrides'] as $bk => $ov) {
                if (in_array($bk, $validBlocks, true) && in_array($ov, ['inherit', 'on', 'off'], true)) {
                    $avatarOverrides[$bk] = $ov;
                }
            }
        }

        return new OverviewSettings(
            mode: $mode,
            autoHomePlacement: isset($data['auto_home_placement']) ? (bool)$data['auto_home_placement'] : true,
            showTitle: isset($data['show_title']) ? (bool)$data['show_title'] : true,
            titles: $titles,
            enabledTabs: $enabledTabs,
            defaultTab: $defaultTab,
            leftBlocks: $leftBlocks,
            rightBlocks: $rightBlocks,
            columnRatio: $columnRatio,
            mobileFirstColumn: (isset($data['mobile_first_column']) && $data['mobile_first_column'] === 'right') ? 'right' : 'left',
            perBlockLimits: $perBlockLimits,
            showAvatars: isset($data['show_avatars']) ? (bool)$data['show_avatars'] : true,
            avatarSize: (isset($data['avatar_size']) && in_array($data['avatar_size'], ['xs', 'sm', 'md', 'lg'], true)) ? $data['avatar_size'] : 'sm',
            avatarOverrides: $avatarOverrides,
            showAuthor: isset($data['show_author']) ? (bool)$data['show_author'] : true,
            showCategory: isset($data['show_category']) ? (bool)$data['show_category'] : true,
            showDate: isset($data['show_date']) ? (bool)$data['show_date'] : true,
            showViews: isset($data['show_views']) ? (bool)$data['show_views'] : true,
            showReplies: isset($data['show_replies']) ? (bool)$data['show_replies'] : true,
            showExcerpt: isset($data['show_excerpt']) ? (bool)$data['show_excerpt'] : true,
            hideEmptyBlocks: isset($data['hide_empty_blocks']) ? (bool)$data['hide_empty_blocks'] : true,
            density: $density,
            showIcons: isset($data['show_icons']) ? (bool)$data['show_icons'] : true,
            categoryFilterMode: (isset($data['category_filter_mode']) && in_array($data['category_filter_mode'], ['all', 'whitelist', 'blacklist'], true)) ? $data['category_filter_mode'] : 'all',
            categoryFilterIds: $categoryFilterIds,
            visitorVisibility: isset($data['visitor_visibility']) && is_array($data['visitor_visibility']) ? array_values(array_filter($data['visitor_visibility'], 'is_string')) : ['guest', 'member'],
            popularityPeriodDays: isset($data['popularity_period_days']) ? max(1, (int)$data['popularity_period_days']) : 30,
            onlineWindowMinutes: isset($data['online_window_minutes']) ? max(1, (int)$data['online_window_minutes']) : 15,
            cacheTtlSeconds: isset($data['cache_ttl_seconds']) ? max(0, (int)$data['cache_ttl_seconds']) : 300,
            autoRefreshEnabled: isset($data['auto_refresh_enabled']) ? (bool)$data['auto_refresh_enabled'] : false,
            autoRefreshIntervalSeconds: isset($data['auto_refresh_interval_seconds']) ? max(30, (int)$data['auto_refresh_interval_seconds']) : 30,
            schemaVersion: isset($data['schema_version']) ? (int)$data['schema_version'] : OverviewSettings::SCHEMA_VERSION
        );
    }
}
