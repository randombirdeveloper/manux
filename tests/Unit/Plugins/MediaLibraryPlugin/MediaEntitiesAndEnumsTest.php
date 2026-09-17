<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\MediaLibraryPlugin;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomListItem;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaProviderCache;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaListSort;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\TierTemplateStatus;
use PHPUnit\Framework\TestCase;

final class MediaEntitiesAndEnumsTest extends TestCase
{
    public function testEnumsValues(): void
    {
        $this->assertSame('anime', MediaType::ANIME->value);
        $this->assertSame('manga', MediaType::MANGA->value);

        $this->assertSame('tv', MediaFormat::TV->value);
        $this->assertSame('movie', MediaFormat::MOVIE->value);
        $this->assertSame('manga', MediaFormat::MANGA->value);
        $this->assertSame('novel', MediaFormat::NOVEL->value);

        $this->assertSame('releasing', MediaStatus::RELEASING->value);
        $this->assertSame('finished', MediaStatus::FINISHED->value);
        $this->assertSame('not_yet_released', MediaStatus::NOT_YET_RELEASED->value);
        $this->assertSame('cancelled', MediaStatus::CANCELLED->value);

        $this->assertSame('spring', MediaSeason::SPRING->value);
        $this->assertSame('summer', MediaSeason::SUMMER->value);
        $this->assertSame('fall', MediaSeason::FALL->value);
        $this->assertSame('winter', MediaSeason::WINTER->value);

        $this->assertSame('watching', MediaLibraryStatus::WATCHING->value);
        $this->assertSame('reading', MediaLibraryStatus::READING->value);
        $this->assertSame('completed', MediaLibraryStatus::COMPLETED->value);
        $this->assertSame('paused', MediaLibraryStatus::PAUSED->value);
        $this->assertSame('dropped', MediaLibraryStatus::DROPPED->value);
        $this->assertSame('plan_to_watch', MediaLibraryStatus::PLAN_TO_WATCH->value);
        $this->assertSame('plan_to_read', MediaLibraryStatus::PLAN_TO_READ->value);
        $this->assertSame('rewatching', MediaLibraryStatus::REWATCHING->value);
        $this->assertSame('rereading', MediaLibraryStatus::REREADING->value);

        $this->assertSame('public', MediaVisibility::PUBLIC->value);
        $this->assertSame('friends_only', MediaVisibility::FRIENDS_ONLY->value);
        $this->assertSame('private', MediaVisibility::PRIVATE->value);

        $this->assertSame('jikan', MediaSourceProvider::JIKAN->value);
        $this->assertSame('mal', MediaSourceProvider::MAL->value);
        $this->assertSame('kitsu', MediaSourceProvider::KITSU->value);
        $this->assertSame('mangadex', MediaSourceProvider::MANGADEX->value);
        $this->assertSame('mangaupdates', MediaSourceProvider::MANGAUPDATES->value);

        $this->assertSame('draft', TierTemplateStatus::DRAFT->value);
        $this->assertSame('pending_approval', TierTemplateStatus::PENDING_APPROVAL->value);
        $this->assertSame('approved', TierTemplateStatus::APPROVED->value);
        $this->assertSame('rejected', TierTemplateStatus::REJECTED->value);

        $this->assertSame('title_asc', MediaListSort::TITLE_ASC->value);
        $this->assertSame('score_desc', MediaListSort::SCORE_DESC->value);
        $this->assertSame('updated_desc', MediaListSort::UPDATED_DESC->value);
    }

    public function testMediaItemEntity(): void
    {
        $item = new MediaItem(
            42,
            'default',
            MediaType::ANIME,
            MediaFormat::TV,
            MediaStatus::FINISHED,
            MediaSeason::SPRING,
            2013,
            'Shingeki no Kyojin',
            'Attack on Titan',
            '進撃の巨人',
            'Humanity lives inside cities surrounded by enormous walls.',
            'https://example.com/aot.jpg',
            'https://example.com/aot_banner.jpg',
            25,
            null,
            null,
            24,
            8.54,
            150000,
            false,
            16498,
            '7442',
            null,
            null,
            null,
            ['genres' => ['Action', 'Drama']],
            '2026-01-01 00:00:00',
            '2026-01-01 00:00:00'
        );

        $this->assertSame(42, $item->getId());
        $this->assertSame('default', $item->getTenantId());
        $this->assertSame(MediaType::ANIME, $item->getType());
        $this->assertSame(MediaFormat::TV, $item->getFormat());
        $this->assertSame(MediaStatus::FINISHED, $item->getStatus());
        $this->assertSame(MediaSeason::SPRING, $item->getSeason());
        $this->assertSame(2013, $item->getSeasonYear());
        $this->assertSame('Shingeki no Kyojin', $item->getTitleRomaji());
        $this->assertSame('Attack on Titan', $item->getTitleEnglish());
        $this->assertSame('進撃の巨人', $item->getTitleNative());
        $this->assertSame(25, $item->getEpisodes());
        $this->assertNull($item->getChapters());
        $this->assertSame(24, $item->getDuration());
        $this->assertSame(8.54, $item->getAverageScore());
        $this->assertSame(150000, $item->getPopularity());
        $this->assertFalse($item->isAdult());
        $this->assertSame(16498, $item->getMalId());
        $this->assertSame('7442', $item->getKitsuId());
        $this->assertSame(['genres' => ['Action', 'Drama']], $item->getExtraMeta());

        $item->setUpdatedAt('2026-02-01 00:00:00');
        $this->assertSame('2026-02-01 00:00:00', $item->getUpdatedAt());
    }

    public function testMediaEntryEntity(): void
    {
        $entry = new MediaEntry(
            101,
            'default',
            5,
            42,
            MediaLibraryStatus::READING,
            9.0,
            0,
            45.5,
            4,
            '2026-01-01',
            null,
            'Great plot twist at chapter 45!',
            false,
            0,
            '2026-01-01 00:00:00',
            '2026-01-01 00:00:00'
        );

        $this->assertSame(101, $entry->getId());
        $this->assertSame('default', $entry->getTenantId());
        $this->assertSame(5, $entry->getUserId());
        $this->assertSame(42, $entry->getMediaItemId());
        $this->assertSame(MediaLibraryStatus::READING, $entry->getStatus());
        $this->assertSame(9.0, $entry->getScore());
        $this->assertSame(45.5, $entry->getProgressChapters());
        $this->assertSame(4, $entry->getProgressVolumes());
        $this->assertSame('Great plot twist at chapter 45!', $entry->getNotes());
        $this->assertFalse($entry->isPrivate());

        $entry->setProgressChapters(46.0);
        $this->assertSame(46.0, $entry->getProgressChapters());

        $entry->setScore(10.0);
        $this->assertSame(10.0, $entry->getScore());

        $entry->setStatus(MediaLibraryStatus::COMPLETED);
        $this->assertSame(MediaLibraryStatus::COMPLETED, $entry->getStatus());
    }

    public function testMediaCustomListAndItems(): void
    {
        $list = new MediaCustomList(
            7,
            'default',
            2,
            'Top 10 Masterpieces',
            'top-10-masterpieces',
            'Personal favorites of all time.',
            MediaVisibility::PUBLIC,
            true,
            1,
            '2026-01-01 00:00:00',
            '2026-01-01 00:00:00'
        );

        $this->assertSame(7, $list->getId());
        $this->assertSame(2, $list->getUserId());
        $this->assertSame('Top 10 Masterpieces', $list->getTitle());
        $this->assertSame('top-10-masterpieces', $list->getSlug());
        $this->assertTrue($list->isRanked());
        $this->assertSame(MediaVisibility::PUBLIC, $list->getVisibility());

        $item = new MediaCustomListItem(
            50,
            7,
            42,
            1,
            'Must watch!',
            '2026-01-01 00:00:00'
        );

        $this->assertSame(50, $item->getId());
        $this->assertSame(7, $item->getListId());
        $this->assertSame(42, $item->getMediaItemId());
        $this->assertSame(1, $item->getPosition());
        $this->assertSame('Must watch!', $item->getNotes());
    }

    public function testMediaTierTemplateAndTierList(): void
    {
        $defaultTiers = [
            ['label' => 'S', 'color' => '#ff7f7f'],
            ['label' => 'A', 'color' => '#ffbf7f'],
        ];
        $entryPool = [42, 43, 44];

        $template = new MediaTierTemplate(
            12,
            null,
            1,
            'Shonen Protagonists Ranking',
            'shonen-protagonists-ranking',
            'Rank the best shonen leads.',
            'Anime',
            $defaultTiers,
            $entryPool,
            TierTemplateStatus::APPROVED,
            1,
            '2026-01-02 00:00:00',
            null,
            15,
            '2026-01-01 00:00:00',
            '2026-01-01 00:00:00'
        );

        $this->assertSame(12, $template->getId());
        $this->assertNull($template->getTenantId());
        $this->assertTrue($template->isSystem());
        $this->assertSame(TierTemplateStatus::APPROVED, $template->getStatus());
        $this->assertCount(2, $template->getDefaultTiers());
        $this->assertSame($entryPool, $template->getEntryPool());
        $this->assertSame(15, $template->getUsageCount());

        $tierList = new MediaTierList(
            99,
            'default',
            5,
            12,
            'My Protagonist Tier List',
            'my-protagonist-tier-list',
            'My custom tier list',
            MediaVisibility::PUBLIC,
            '/storage/tier_covers/cover1.png',
            42,
            [
                ['label' => 'S', 'color' => '#ff7f7f', 'items' => [42]],
                ['label' => 'A', 'color' => '#ffbf7f', 'items' => [43]],
            ],
            '2026-01-01 00:00:00',
            '2026-01-01 00:00:00'
        );

        $this->assertSame(99, $tierList->getId());
        $this->assertSame(12, $tierList->getTemplateId());
        $this->assertSame(42, $tierList->getCoverEntryId());
        $this->assertSame('/storage/tier_covers/cover1.png', $tierList->getCoverImagePath());
        $this->assertCount(2, $tierList->getTiers());
        $this->assertSame(MediaVisibility::PUBLIC, $tierList->getVisibility());
    }

    public function testMediaProviderCache(): void
    {
        $cache = new MediaProviderCache(
            1,
            'jikan',
            '16498',
            'anime',
            ['mal_id' => 16498, 'title' => 'AOT'],
            date('Y-m-d H:i:s', time() + 3600),
            date('Y-m-d H:i:s')
        );

        $this->assertSame('jikan', $cache->getProvider());
        $this->assertSame('16498', $cache->getProviderItemId());
        $this->assertFalse($cache->isExpired());
        $this->assertSame(['mal_id' => 16498, 'title' => 'AOT'], $cache->getPayload());
    }
}
