<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Plugins\AniListPlugin\AniListPlugin;
use App\Plugins\AniListPlugin\Services\AniListApiClient;
use App\Plugins\EpisodeDiscussionPlugin\EpisodeDiscussionPlugin;
use App\Plugins\EpisodeDiscussionPlugin\Services\EpisodeReleaseManager;
use App\Plugins\KitsuPlugin\KitsuPlugin;
use App\Plugins\KitsuPlugin\Services\KitsuApiClient;
use App\Plugins\LoreArchivePlugin\LoreArchivePlugin;
use App\Plugins\MediaDiscoveryPlugin\MediaDiscoveryPlugin;
use App\Plugins\MediaDiscoveryPlugin\Services\TagRecommendationEngine;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaCatalogPortService;
use App\Plugins\MediaLibraryPlugin\Application\Services\UserProgressPortService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaEntryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\MiniReviewPlugin\MiniReviewPlugin;
use App\Plugins\Ports\MediaCatalogPort;
use App\Plugins\SceneFinderPlugin\SceneFinderPlugin;
use App\Plugins\SceneFinderPlugin\Services\TraceMoeClient;
use App\Plugins\TierListPlugin\TierListPlugin;
use App\Plugins\VersusPlugin\VersusPlugin;
use PHPUnit\Framework\TestCase;

final class AnimePluginsSuiteTest extends TestCase
{
    public function testAniListPluginBasicsAndApiClient(): void
    {
        $plugin = new AniListPlugin();
        self::assertSame('anilist', $plugin->getSlug());
        self::assertSame('AniListPlugin', $plugin->getName());

        $mockHttp = new class () implements HttpClientInterface {
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                return new HttpResponse(200, '{"data":{"Page":{"media":[{"id":1,"title":{"romaji":"Attack on Titan"}}]}}}');
            }
        };

        $client = new AniListApiClient($mockHttp);
        self::assertSame('anilist', $client->getProviderKey());
        $results = $client->search('Titan');
        self::assertCount(1, $results);
        self::assertSame('Attack on Titan', $results[0]['title']['romaji']);
    }

    public function testKitsuPluginBasicsAndApiClient(): void
    {
        $plugin = new KitsuPlugin();
        self::assertSame('kitsu', $plugin->getSlug());

        $mockHttp = new class () implements HttpClientInterface {
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                if (str_contains($url, '/users?filter')) {
                    return new HttpResponse(200, '{"data":[{"id":"42","type":"users"}]}');
                }
                return new HttpResponse(200, '{"data":[{"id":"101","type":"libraryEntries","attributes":{"status":"current"}}]}');
            }
        };

        $client = new KitsuApiClient($mockHttp);
        self::assertSame('kitsu', $client->getProviderKey());
        $entries = $client->importUserList('otaku_user');
        self::assertCount(1, $entries);
    }

    public function testTierListPluginRendering(): void
    {
        $plugin = new TierListPlugin();
        self::assertSame('tierlist', $plugin->getSlug());

        $rendered = $plugin->renderContentBlock('tierlist', ['id' => '12', 'title' => 'Shonen Tier List'], '<p>S-Tier Content</p>');
        self::assertStringContainsString('tierlist-embed-card', $rendered);
        self::assertStringContainsString('Shonen Tier List', $rendered);
        self::assertStringContainsString('S-Tier Content', $rendered);

        $placeholder = $plugin->renderContentBlockPlaceholder('tierlist');
        self::assertStringContainsString('tierlist-placeholder', $placeholder);
    }

    public function testMiniReviewPluginRendering(): void
    {
        $plugin = new MiniReviewPlugin();
        self::assertSame('minireview', $plugin->getSlug());

        $rendered = $plugin->renderContentBlock('minireview', [
            'series' => 'Death Note',
            'score' => '9.5',
            'pros' => 'Great suspense',
            'cons' => 'Second half pace',
        ], 'Masterpiece anime.');

        self::assertStringContainsString('minireview-card', $rendered);
        self::assertStringContainsString('Death Note', $rendered);
        self::assertStringContainsString('9.5', $rendered);
        self::assertStringContainsString('Great suspense', $rendered);

        $placeholder = $plugin->renderContentBlockPlaceholder('minireview');
        self::assertStringContainsString('minireview-placeholder', $placeholder);
    }

    public function testEpisodeDiscussionPlugin(): void
    {
        $plugin = new EpisodeDiscussionPlugin();
        self::assertSame('episode-discussion', $plugin->getSlug());

        $manager = new EpisodeReleaseManager();
        self::assertSame('episode_discussion', $manager->getSourceKey());
        $manager->scheduleRelease(['media_id' => 1, 'episode' => 5]);
        $releases = $manager->fetchLatestReleases();
        self::assertCount(1, $releases);
    }

    public function testVersusPluginRendering(): void
    {
        $plugin = new VersusPlugin();
        self::assertSame('versus', $plugin->getSlug());

        $rendered = $plugin->renderContentBlock('versus', [
            'char1' => 'Goku',
            'char2' => 'Saitama',
            'conditions' => 'No prep time',
        ], 'Battle analysis.');

        self::assertStringContainsString('versus-card', $rendered);
        self::assertStringContainsString('Goku', $rendered);
        self::assertStringContainsString('Saitama', $rendered);
        self::assertStringContainsString('No prep time', $rendered);

        $placeholder = $plugin->renderContentBlockPlaceholder('versus');
        self::assertStringContainsString('versus-placeholder', $placeholder);
    }

    public function testSceneFinderPluginAndClient(): void
    {
        $plugin = new SceneFinderPlugin();
        self::assertSame('scene-finder', $plugin->getSlug());

        $mockHttp = new class () implements HttpClientInterface {
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                return new HttpResponse(200, '{"result":[{"anilist":1,"filename":"eva01.mp4","episode":1,"from":120.5,"to":124.0,"similarity":0.98}]}');
            }
        };

        $client = new TraceMoeClient($mockHttp);
        self::assertSame('trace_moe', $client->getProviderKey());
        $results = $client->searchByImage('https://example.com/screenshot.jpg');
        self::assertCount(1, $results);
        self::assertSame(0.98, $results[0]['similarity']);
    }

    public function testMediaDiscoveryPluginAndTagEngine(): void
    {
        $plugin = new MediaDiscoveryPlugin();
        self::assertSame('media-discovery', $plugin->getSlug());

        $mockCatalog = new class () implements MediaCatalogPort {
            public function findById(int $mediaId): ?array
            {
                return null;
            }
            public function getSeriesSummary(int $mediaId): ?array
            {
                return null;
            }
            public function search(string $query, ?string $type = null, int $limit = 20): array
            {
                return [
                    ['id' => 1, 'title' => 'Code Geass: Lelouch of the Rebellion'],
                    ['id' => 2, 'title' => 'Solo Leveling System Interface'],
                ];
            }
        };

        $engine = new TagRecommendationEngine($mockCatalog);
        $recs = $engine->getRecommendations(['Strategy'], ['System Interface'], 10);
        self::assertCount(1, $recs);
        self::assertSame('Code Geass: Lelouch of the Rebellion', $recs[0]['title']);
    }

    public function testLoreArchivePluginRendering(): void
    {
        $plugin = new LoreArchivePlugin();
        self::assertSame('lore-archive', $plugin->getSlug());

        $rendered = $plugin->renderContentBlock('theory', [
            'title' => 'The Void Century Truth',
            'status' => 'supported',
            'series' => 'One Piece',
        ], 'Ancient Kingdom explanation.');

        self::assertStringContainsString('lore-entry-card', $rendered);
        self::assertStringContainsString('The Void Century Truth', $rendered);
        self::assertStringContainsString('supported', $rendered);

        $placeholder = $plugin->renderContentBlockPlaceholder('theory');
        self::assertStringContainsString('lore-placeholder', $placeholder);
    }

    public function testMediaCatalogPortAndUserProgressPortServices(): void
    {
        $item = new MediaItem(
            7,
            'default',
            MediaType::ANIME,
            MediaFormat::TV,
            MediaStatus::FINISHED,
            null,
            2023,
            'Frieren: Beyond Journey\'s End',
            'Frieren: Beyond Journey\'s End',
            null,
            'Elf mage adventure.',
            null,
            null,
            28,
            null,
            null,
            24,
            9.1,
            1000,
            false,
            52991,
            null,
            null,
            null,
            154587,
            null,
            '2024-01-01 00:00:00',
            '2024-01-01 00:00:00'
        );

        $mockItemRepo = new class ($item) implements MediaItemRepositoryInterface {
            public function __construct(private MediaItem $item)
            {
            }
            public function findById(int $id): ?MediaItem
            {
                return $id === 7 ? $this->item : null;
            }
            public function findByMalId(int $malId, string $type): ?MediaItem
            {
                return null;
            }
            public function findByKitsuId(string $kitsuId, string $type): ?MediaItem
            {
                return null;
            }
            public function findByMangadexId(string $mangadexId): ?MediaItem
            {
                return null;
            }
            public function findByMangaupdatesId(string $mangaupdatesId): ?MediaItem
            {
                return null;
            }
            public function save(MediaItem $item): int
            {
                return 1;
            }
            public function update(MediaItem $item): bool
            {
                return true;
            }
            public function delete(int $id): bool
            {
                return true;
            }
            public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
            {
                return [$this->item];
            }
            public function count(string $tenantId = 'default', array $filters = []): int
            {
                return 1;
            }
        };

        $catalogService = new MediaCatalogPortService($mockItemRepo);
        $found = $catalogService->findById(7);
        self::assertNotNull($found);
        self::assertSame('Frieren: Beyond Journey\'s End', $found['title']);

        $searchResult = $catalogService->search('Frieren');
        self::assertCount(1, $searchResult);
        self::assertSame('Frieren: Beyond Journey\'s End', $searchResult[0]['title']);

        $entry = new MediaEntry(
            1,
            'default',
            42,
            7,
            MediaLibraryStatus::WATCHING,
            9.0,
            20,
            0.0,
            0,
            '2024-01-01',
            null,
            null,
            false,
            0,
            '2024-01-01 00:00:00',
            '2024-01-01 00:00:00'
        );

        $mockEntryRepo = new class ($entry) implements MediaEntryRepositoryInterface {
            public function __construct(private MediaEntry $entry)
            {
            }
            public function findById(int $id): ?MediaEntry
            {
                return $this->entry;
            }
            public function findByUserAndMedia(int $userId, int $mediaItemId, string $tenantId = 'default'): ?MediaEntry
            {
                return ($userId === 42 && $mediaItemId === 7) ? $this->entry : null;
            }
            public function save(MediaEntry $entry): int
            {
                $this->entry = $entry;
                return 1;
            }
            public function update(MediaEntry $entry): bool
            {
                $this->entry = $entry;
                return true;
            }
            public function delete(int $id): bool
            {
                return true;
            }
            public function getUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): array
            {
                return [$this->entry];
            }
            public function countUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): int
            {
                return 1;
            }
            public function getUserStatistics(int $userId, string $tenantId = 'default'): array
            {
                return [];
            }
        };

        $progressService = new UserProgressPortService($mockEntryRepo);
        self::assertTrue($progressService->isUserAtOrBeyondEpisode(42, 7, 15.0));
        self::assertFalse($progressService->isUserAtOrBeyondEpisode(42, 7, 25.0));

        $progressService->updateUserProgress(42, 7, 28, 9.5, 'completed');
        self::assertTrue($progressService->isUserAtOrBeyondEpisode(42, 7, 28.0));
    }
}
