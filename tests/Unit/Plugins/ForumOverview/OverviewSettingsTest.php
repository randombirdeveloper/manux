<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\ForumOverview;

use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewColumnRatio;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewDensity;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewLayoutMode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OverviewSettingsTest extends TestCase
{
    public function testDefaultSettingsHaveExpectedValues(): void
    {
        $settings = OverviewSettings::default();

        self::assertSame(OverviewLayoutMode::Tabs, $settings->mode);
        self::assertTrue($settings->autoHomePlacement);
        self::assertTrue($settings->showTitle);
        self::assertSame('recent_topics', $settings->defaultTab);
        self::assertCount(10, $settings->enabledTabs);
        self::assertContains('active_topics', $settings->enabledTabs);
        self::assertCount(5, $settings->leftBlocks);
        self::assertContains('active_topics', $settings->leftBlocks);
        self::assertCount(5, $settings->rightBlocks);
        self::assertSame(OverviewColumnRatio::FiftyFifty, $settings->columnRatio);
        self::assertSame('left', $settings->mobileFirstColumn);
        self::assertTrue($settings->showAvatars);
        self::assertSame('sm', $settings->avatarSize);
        self::assertTrue($settings->showAuthor);
        self::assertTrue($settings->showCategory);
        self::assertTrue($settings->showDate);
        self::assertTrue($settings->showViews);
        self::assertTrue($settings->showReplies);
        self::assertTrue($settings->showExcerpt);
        self::assertTrue($settings->hideEmptyBlocks);
        self::assertSame(OverviewDensity::Comfortable, $settings->density);
        self::assertTrue($settings->showIcons);
        self::assertSame('all', $settings->categoryFilterMode);
        self::assertSame(['guest', 'member'], $settings->visitorVisibility);
        self::assertSame(30, $settings->popularityPeriodDays);
        self::assertSame(15, $settings->onlineWindowMinutes);
        self::assertSame(300, $settings->cacheTtlSeconds);
        self::assertFalse($settings->autoRefreshEnabled);
        self::assertSame(30, $settings->autoRefreshIntervalSeconds);
        self::assertSame(1, $settings->schemaVersion);

        foreach ($settings->perBlockLimits as $limit) {
            self::assertSame(5, $limit);
        }
    }

    public function testJsonSerializationAndDeserializationRoundtrip(): void
    {
        $original = new OverviewSettings(
            mode: OverviewLayoutMode::Columns,
            autoHomePlacement: false,
            showTitle: true,
            titles: ['en' => 'Custom Title', 'tr' => 'Ozel Baslik', 'de' => 'Benutzerdefinierter Titel'],
            enabledTabs: ['recent_topics', 'forum_totals'],
            defaultTab: 'forum_totals',
            leftBlocks: ['recent_topics'],
            rightBlocks: ['forum_totals'],
            columnRatio: OverviewColumnRatio::SixtyForty,
            mobileFirstColumn: 'right',
            perBlockLimits: [
                'recent_topics' => 10,
                'forum_totals' => 20,
            ],
            showAvatars: false,
            avatarSize: 'lg',
            avatarOverrides: ['recent_topics' => 'on'],
            density: OverviewDensity::Compact,
            showIcons: false,
            categoryFilterMode: 'whitelist',
            categoryFilterIds: [1, 2, 3],
            visitorVisibility: ['member'],
            popularityPeriodDays: 60,
            onlineWindowMinutes: 30,
            cacheTtlSeconds: 600,
            autoRefreshEnabled: true,
            autoRefreshIntervalSeconds: 45
        );

        $json = $original->toJson();
        $restored = OverviewSettings::fromJson($json);

        self::assertSame(OverviewLayoutMode::Columns, $restored->mode);
        self::assertFalse($restored->autoHomePlacement);
        self::assertSame('Custom Title', $restored->titles['en']);
        self::assertSame('Ozel Baslik', $restored->titles['tr']);
        self::assertSame('forum_totals', $restored->defaultTab);
        self::assertSame(['recent_topics'], $restored->leftBlocks);
        self::assertSame(['forum_totals'], $restored->rightBlocks);
        self::assertSame(OverviewColumnRatio::SixtyForty, $restored->columnRatio);
        self::assertSame('right', $restored->mobileFirstColumn);
        self::assertSame(10, $restored->perBlockLimits['recent_topics']);
        self::assertSame(20, $restored->perBlockLimits['forum_totals']);
        self::assertFalse($restored->showAvatars);
        self::assertSame('lg', $restored->avatarSize);
        self::assertSame(OverviewDensity::Compact, $restored->density);
        self::assertFalse($restored->showIcons);
        self::assertSame('whitelist', $restored->categoryFilterMode);
        self::assertSame([1, 2, 3], $restored->categoryFilterIds);
        self::assertSame(['member'], $restored->visitorVisibility);
        self::assertSame(60, $restored->popularityPeriodDays);
        self::assertSame(30, $restored->onlineWindowMinutes);
        self::assertSame(600, $restored->cacheTtlSeconds);
        self::assertTrue($restored->autoRefreshEnabled);
        self::assertSame(45, $restored->autoRefreshIntervalSeconds);
    }

    public function testLimitsAreClampedBetween1And20(): void
    {
        $settings = OverviewSettings::fromArray([
            'per_block_limits' => [
                'recent_topics' => 0,
                'recent_replies' => 999,
                'most_replied_topics' => -5,
                'online_members' => 15,
            ],
            'left_blocks' => ['recent_topics', 'recent_replies'],
            'right_blocks' => ['most_replied_topics', 'online_members'],
        ]);

        self::assertSame(1, $settings->perBlockLimits['recent_topics']);
        self::assertSame(20, $settings->perBlockLimits['recent_replies']);
        self::assertSame(1, $settings->perBlockLimits['most_replied_topics']);
        self::assertSame(15, $settings->perBlockLimits['online_members']);
    }

    public function testDisjointColumnsValidationThrowsWhenBlockShared(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OverviewSettings::fromArray([
            'left_blocks' => ['recent_topics', 'online_members'],
            'right_blocks' => ['online_members', 'forum_totals'],
        ]);
    }

    public function testAtLeastOneColumnBlockRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OverviewSettings::fromArray([
            'left_blocks' => [],
            'right_blocks' => [],
        ]);
    }

    public function testDefaultTabMustBeInEnabledTabs(): void
    {
        $settings = OverviewSettings::fromArray([
            'enabled_tabs' => ['recent_replies', 'online_members'],
            'default_tab' => 'recent_topics',
            'left_blocks' => ['recent_replies'],
            'right_blocks' => ['online_members'],
        ]);

        self::assertSame('recent_replies', $settings->defaultTab);
    }

    public function testAvatarOverridesLogic(): void
    {
        $settings = new OverviewSettings(
            showAvatars: true,
            avatarOverrides: [
                'recent_topics' => 'off',
                'recent_replies' => 'on',
                'top_posters' => 'inherit',
            ]
        );

        self::assertFalse($settings->shouldShowAvatarForBlock('recent_topics'));
        self::assertTrue($settings->shouldShowAvatarForBlock('recent_replies'));
        self::assertTrue($settings->shouldShowAvatarForBlock('top_posters'));
        self::assertTrue($settings->shouldShowAvatarForBlock('unknown_block'));

        $disabledSettings = new OverviewSettings(
            showAvatars: false,
            avatarOverrides: [
                'recent_topics' => 'on',
                'recent_replies' => 'off',
                'top_posters' => 'inherit',
            ]
        );

        self::assertTrue($disabledSettings->shouldShowAvatarForBlock('recent_topics'));
        self::assertFalse($disabledSettings->shouldShowAvatarForBlock('recent_replies'));
        self::assertFalse($disabledSettings->shouldShowAvatarForBlock('top_posters'));
    }

    public function testGetActiveBlocksInTabsAndColumnsMode(): void
    {
        $tabsSettings = new OverviewSettings(
            mode: OverviewLayoutMode::Tabs,
            enabledTabs: ['recent_topics', 'new_members']
        );
        self::assertSame(['recent_topics', 'new_members'], $tabsSettings->getActiveBlocks());

        $columnsSettings = new OverviewSettings(
            mode: OverviewLayoutMode::Columns,
            leftBlocks: ['recent_topics', 'recent_replies'],
            rightBlocks: ['online_members', 'forum_totals']
        );
        self::assertSame(['recent_topics', 'recent_replies', 'online_members', 'forum_totals'], $columnsSettings->getActiveBlocks());
    }

    public function testCustomTitleRetrieval(): void
    {
        $settings = new OverviewSettings(
            titles: [
                'en' => 'My Community Feed',
                'tr' => 'Topluluk Akisi',
                'de' => '',
            ]
        );

        self::assertSame('My Community Feed', $settings->getTitle('en'));
        self::assertSame('Topluluk Akisi', $settings->getTitle('tr'));
        self::assertNotEmpty($settings->getTitle('de'));
    }
}
