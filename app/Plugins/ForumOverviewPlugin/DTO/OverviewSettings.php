<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\DTO;

use App\Plugins\ForumOverviewPlugin\Enums\OverviewColumnRatio;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewDensity;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewLayoutMode;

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
        return OverviewSettingsFactory::fromArray($data);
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
        OverviewSettingsValidator::validateAndSanitize($this);
    }
}
