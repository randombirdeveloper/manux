<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\DTO;

use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;
use InvalidArgumentException;

final class OverviewSettingsValidator
{
    public static function validateAndSanitize(OverviewSettings $settings): void
    {
        $validBlocks = OverviewBlock::allValues();

        $settings->enabledTabs = array_values(array_intersect($settings->enabledTabs, $validBlocks));
        if (empty($settings->enabledTabs)) {
            $settings->enabledTabs = ['recent_topics'];
        }

        if (!in_array($settings->defaultTab, $settings->enabledTabs, true)) {
            $settings->defaultTab = $settings->enabledTabs[0];
        }

        $settings->leftBlocks = array_values(array_intersect($settings->leftBlocks, $validBlocks));
        $settings->rightBlocks = array_values(array_intersect($settings->rightBlocks, $validBlocks));

        $intersection = array_intersect($settings->leftBlocks, $settings->rightBlocks);
        if (!empty($intersection)) {
            throw new InvalidArgumentException('plugins.forum_overview.validation.disjoint_columns');
        }

        if (empty($settings->leftBlocks) && empty($settings->rightBlocks)) {
            throw new InvalidArgumentException('plugins.forum_overview.validation.at_least_one_block');
        }

        foreach ($settings->perBlockLimits as $k => $v) {
            $settings->perBlockLimits[$k] = max(1, min(20, (int)$v));
        }

        $settings->popularityPeriodDays = max(1, $settings->popularityPeriodDays);
        $settings->onlineWindowMinutes = max(1, $settings->onlineWindowMinutes);
        $settings->cacheTtlSeconds = max(0, $settings->cacheTtlSeconds);
        if ($settings->autoRefreshEnabled) {
            $settings->autoRefreshIntervalSeconds = max(30, $settings->autoRefreshIntervalSeconds);
        }
    }
}
