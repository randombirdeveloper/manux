<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\DTO;

use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewColumnRatio;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewDensity;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewLayoutMode;
use InvalidArgumentException;

final class OverviewSettings
{
    public const SCHEMA_VERSION = 1;

    public function __construct(
        public OverviewLayoutMode $mode = OverviewLayoutMode::Tabs,
        public bool $autoHomePlacement = true,
        public bool $showTitle = true,
        public array $titles = ['en' => '', 'tr' => '', 'de' => ''],
        public array $enabledTabs = [
            'recent_topics',
            'active_topics',
            'recent_replies',
            'most_replied_topics',
            'most_viewed_topics',
            'online_members',
            'new_members',
            'top_posters',
            'highest_reputation_members',
            'forum_totals',
        ],
        public string $defaultTab = 'recent_topics',
        public array $leftBlocks = [
            'recent_topics',
            'active_topics',
            'recent_replies',
            'most_replied_topics',
            'most_viewed_topics',
        ],
        public array $rightBlocks = [
            'online_members',
            'new_members',
            'top_posters',
            'highest_reputation_members',
            'forum_totals',
        ],
        public OverviewColumnRatio $columnRatio = OverviewColumnRatio::FiftyFifty,
        public string $mobileFirstColumn = 'left',
        public array $perBlockLimits = [
            'recent_topics' => 5,
            'active_topics' => 5,
            'recent_replies' => 5,
            'most_replied_topics' => 5,
            'most_viewed_topics' => 5,
            'unanswered_topics' => 5,
            'online_members' => 5,
            'new_members' => 5,
            'top_posters' => 5,
            'highest_reputation_members' => 5,
            'forum_totals' => 5,
        ],
        public bool $showAvatars = true,
        public string $avatarSize = 'sm',
        public array $avatarOverrides = [],
        public bool $showAuthor = true,
        public bool $showCategory = true,
        public bool $showDate = true,
        public bool $showViews = true,
        public bool $showReplies = true,
        public bool $showExcerpt = true,
        public bool $hideEmptyBlocks = true,
        public OverviewDensity $density = OverviewDensity::Comfortable,
        public bool $showIcons = true,
        public string $categoryFilterMode = 'all',
        public array $categoryFilterIds = [],
        public array $visitorVisibility = ['guest', 'member'],
        public int $popularityPeriodDays = 30,
        public int $onlineWindowMinutes = 15,
        public int $cacheTtlSeconds = 300,
        public bool $autoRefreshEnabled = false,
        public int $autoRefreshIntervalSeconds = 30,
        public int $schemaVersion = self::SCHEMA_VERSION
    ) {
        $this->sanitizeAndValidate();
    }

    public static function default(): self
    {
        return new self();
    }

    public static function fromArray(array $data): self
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

        $titles = ['en' => '', 'tr' => '', 'de' => ''];
        if (isset($data['titles']) && is_array($data['titles'])) {
            foreach (['en', 'tr', 'de'] as $loc) {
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

        return new self(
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
            schemaVersion: isset($data['schema_version']) ? (int)$data['schema_version'] : self::SCHEMA_VERSION
        );
    }

    public static function fromJson(string $json): self
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return self::default();
        }
        return self::fromArray($decoded);
    }

    public function toArray(): array
    {
        return [
            'mode' => $this->mode->value,
            'auto_home_placement' => $this->autoHomePlacement,
            'show_title' => $this->showTitle,
            'titles' => $this->titles,
            'enabled_tabs' => $this->enabledTabs,
            'default_tab' => $this->defaultTab,
            'left_blocks' => $this->leftBlocks,
            'right_blocks' => $this->rightBlocks,
            'column_ratio' => $this->columnRatio->value,
            'mobile_first_column' => $this->mobileFirstColumn,
            'per_block_limits' => $this->perBlockLimits,
            'show_avatars' => $this->showAvatars,
            'avatar_size' => $this->avatarSize,
            'avatar_overrides' => $this->avatarOverrides,
            'show_author' => $this->showAuthor,
            'show_category' => $this->showCategory,
            'show_date' => $this->showDate,
            'show_views' => $this->showViews,
            'show_replies' => $this->showReplies,
            'show_excerpt' => $this->showExcerpt,
            'hide_empty_blocks' => $this->hideEmptyBlocks,
            'density' => $this->density->value,
            'show_icons' => $this->showIcons,
            'category_filter_mode' => $this->categoryFilterMode,
            'category_filter_ids' => $this->categoryFilterIds,
            'visitor_visibility' => $this->visitorVisibility,
            'popularity_period_days' => $this->popularityPeriodDays,
            'online_window_minutes' => $this->onlineWindowMinutes,
            'cache_ttl_seconds' => $this->cacheTtlSeconds,
            'auto_refresh_enabled' => $this->autoRefreshEnabled,
            'auto_refresh_interval_seconds' => $this->autoRefreshIntervalSeconds,
            'schema_version' => $this->schemaVersion,
        ];
    }

    public function toJson(): string
    {
        return (string)json_encode($this->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function getLimitForBlock(string $block): int
    {
        return $this->perBlockLimits[$block] ?? 5;
    }

    public function shouldShowAvatarForBlock(string $block): bool
    {
        $override = $this->avatarOverrides[$block] ?? 'inherit';
        if ($override === 'on') {
            return true;
        }
        if ($override === 'off') {
            return false;
        }
        return $this->showAvatars;
    }

    public function getTitle(string $locale): string
    {
        $custom = $this->titles[$locale] ?? '';
        if ($custom !== '') {
            return $custom;
        }
        $discussionsTitleKey = 'plugins.forum_overview.discussions_title';
        $translated = function_exists('__') ? __($discussionsTitleKey, [], $locale) : $discussionsTitleKey;
        if ($translated !== $discussionsTitleKey) {
            return $translated;
        }
        return function_exists('__') ? __('plugins.forum_overview.title', [], $locale) : 'Discussions';
    }

    public function getActiveBlocks(): array
    {
        if ($this->mode === OverviewLayoutMode::Tabs) {
            return $this->enabledTabs;
        }
        return array_values(array_unique(array_merge($this->leftBlocks, $this->rightBlocks)));
    }

    private function sanitizeAndValidate(): void
    {
        $validBlocks = OverviewBlock::allValues();

        $this->enabledTabs = array_values(array_intersect($this->enabledTabs, $validBlocks));
        if (empty($this->enabledTabs)) {
            $this->enabledTabs = ['recent_topics'];
        }

        if (!in_array($this->defaultTab, $this->enabledTabs, true)) {
            $this->defaultTab = $this->enabledTabs[0];
        }

        $this->leftBlocks = array_values(array_intersect($this->leftBlocks, $validBlocks));
        $this->rightBlocks = array_values(array_intersect($this->rightBlocks, $validBlocks));

        $intersection = array_intersect($this->leftBlocks, $this->rightBlocks);
        if (!empty($intersection)) {
            throw new InvalidArgumentException('plugins.forum_overview.validation.disjoint_columns');
        }

        if (empty($this->leftBlocks) && empty($this->rightBlocks)) {
            throw new InvalidArgumentException('plugins.forum_overview.validation.at_least_one_block');
        }

        foreach ($this->perBlockLimits as $k => $v) {
            $this->perBlockLimits[$k] = max(1, min(20, (int)$v));
        }

        $this->popularityPeriodDays = max(1, $this->popularityPeriodDays);
        $this->onlineWindowMinutes = max(1, $this->onlineWindowMinutes);
        $this->cacheTtlSeconds = max(0, $this->cacheTtlSeconds);
        if ($this->autoRefreshEnabled) {
            $this->autoRefreshIntervalSeconds = max(30, $this->autoRefreshIntervalSeconds);
        }
    }
}
