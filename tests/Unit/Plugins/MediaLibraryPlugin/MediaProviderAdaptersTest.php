<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\MediaLibraryPlugin;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Http\ProviderHttpClient;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Http\ProviderUnavailableException;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\JikanProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\KitsuProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\MalProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\MangaDexProviderAdapter;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Providers\MangaUpdatesProviderAdapter;
use PHPUnit\Framework\TestCase;

final class MediaProviderAdaptersTest extends TestCase
{
    public function testJikanProviderSearchAndDetails(): void
    {
        $mockClient = $this->createMock(ProviderHttpClient::class);
        $adapter = new JikanProviderAdapter($mockClient);

        $this->assertSame(MediaSourceProvider::JIKAN, $adapter->getProvider());
        $this->assertTrue($adapter->isAvailable());

        $fakeResponse = [
            'data' => [
                [
                    'mal_id' => 16498,
                    'title' => 'Shingeki no Kyojin',
                    'title_english' => 'Attack on Titan',
                    'title_japanese' => '進撃の巨人',
                    'type' => 'TV',
                    'status' => 'Finished Airing',
                    'season' => 'spring',
                    'year' => 2013,
                    'episodes' => 25,
                    'duration' => '24 min per ep',
                    'score' => 8.54,
                    'popularity' => 1,
                    'rating' => 'R - 17+',
                    'synopsis' => 'Centuries ago, grotesque creatures...',
                    'images' => [
                        'jpg' => ['large_image_url' => 'https://cdn.myanimelist.net/images/anime/10/47347l.jpg'],
                    ],
                ],
            ],
            'pagination' => [
                'has_next_page' => false,
                'items' => ['total' => 1],
            ],
        ];

        $mockClient->expects($this->once())
            ->method('getJson')
            ->willReturn($fakeResponse);

        $result = $adapter->search('titan', MediaType::ANIME);

        $this->assertSame(1, $result->totalCount);
        $this->assertCount(1, $result->items);
        $item = $result->items[0];
        $this->assertSame('16498', $item->providerItemId);
        $this->assertSame('Shingeki no Kyojin', $item->titleRomaji);
        $this->assertSame('Attack on Titan', $item->titleEnglish);
        $this->assertSame(MediaFormat::TV, $item->format);
        $this->assertSame(MediaStatus::FINISHED, $item->status);
        $this->assertSame(MediaSeason::SPRING, $item->season);
        $this->assertSame(2013, $item->seasonYear);
        $this->assertSame(25, $item->episodes);
        $this->assertSame(24, $item->duration);
        $this->assertSame(8.54, $item->averageScore);
        $this->assertFalse($item->isAdult);
    }

    public function testMalProviderAvailabilityAndSearch(): void
    {
        $mockClient = $this->createMock(ProviderHttpClient::class);

        $disabledAdapter = new MalProviderAdapter($mockClient, '');
        $this->assertFalse($disabledAdapter->isAvailable());
        $emptyResult = $disabledAdapter->search('fma', MediaType::ANIME);
        $this->assertEmpty($emptyResult->items);

        $enabledAdapter = new MalProviderAdapter($mockClient, 'fake_client_id_123');
        $this->assertTrue($enabledAdapter->isAvailable());

        $fakeMalResponse = [
            'data' => [
                [
                    'node' => [
                        'id' => 5114,
                        'title' => 'Fullmetal Alchemist: Brotherhood',
                        'main_picture' => ['large' => 'https://cdn.myanimelist.net/images/anime/1223/96541.jpg'],
                        'synopsis' => 'Two brothers...',
                        'mean' => 9.10,
                        'popularity' => 3,
                        'num_episodes' => 64,
                        'status' => 'finished_airing',
                        'media_type' => 'tv',
                        'start_season' => ['year' => 2009, 'season' => 'spring'],
                        'alternative_titles' => [
                            'en' => 'Fullmetal Alchemist: Brotherhood',
                            'ja' => '鋼の錬金術師 FULLMETAL ALCHEMIST',
                        ],
                    ],
                ],
            ],
            'paging' => [],
        ];

        $mockClient->expects($this->once())
            ->method('getJson')
            ->willReturn($fakeMalResponse);

        $result = $enabledAdapter->search('brotherhood', MediaType::ANIME);
        $this->assertCount(1, $result->items);
        $this->assertSame('5114', $result->items[0]->providerItemId);
        $this->assertSame('Fullmetal Alchemist: Brotherhood', $result->items[0]->titleRomaji);
        $this->assertSame(9.10, $result->items[0]->averageScore);
    }

    public function testKitsuProviderSearch(): void
    {
        $mockClient = $this->createMock(ProviderHttpClient::class);
        $adapter = new KitsuProviderAdapter($mockClient);

        $this->assertSame(MediaSourceProvider::KITSU, $adapter->getProvider());
        $this->assertTrue($adapter->isAvailable());

        $fakeKitsuResponse = [
            'data' => [
                [
                    'id' => '12',
                    'type' => 'anime',
                    'attributes' => [
                        'canonicalTitle' => 'One Piece',
                        'titles' => ['en' => 'One Piece', 'ja_jp' => 'ワンピース'],
                        'synopsis' => 'Gol D. Roger was known as the Pirate King...',
                        'averageRating' => '84.50',
                        'userCount' => 200000,
                        'status' => 'current',
                        'subtype' => 'TV',
                        'episodeCount' => null,
                        'posterImage' => ['large' => 'https://media.kitsu.app/anime/poster_images/12/large.jpg'],
                    ],
                ],
            ],
            'meta' => ['count' => 1],
            'links' => [],
        ];

        $mockClient->expects($this->once())
            ->method('getJson')
            ->willReturn($fakeKitsuResponse);

        $result = $adapter->search('piece', MediaType::ANIME);
        $this->assertCount(1, $result->items);
        $this->assertSame('12', $result->items[0]->providerItemId);
        $this->assertSame('One Piece', $result->items[0]->titleRomaji);
        $this->assertSame(8.45, $result->items[0]->averageScore);
        $this->assertSame(MediaStatus::RELEASING, $result->items[0]->status);
    }

    public function testMangaDexMangaOnlySearch(): void
    {
        $mockClient = $this->createMock(ProviderHttpClient::class);
        $adapter = new MangaDexProviderAdapter($mockClient);

        $this->assertSame(MediaSourceProvider::MANGADEX, $adapter->getProvider());

        $animeSearch = $adapter->search('naruto', MediaType::ANIME);
        $this->assertEmpty($animeSearch->items);

        $fakeMangaDexResponse = [
            'data' => [
                [
                    'id' => 'a1c7c817-4de8-470d-972a-32d7830ba90d',
                    'type' => 'manga',
                    'attributes' => [
                        'title' => ['en' => 'Chainsaw Man', 'ja' => 'チェンソーマン'],
                        'altTitles' => [['en' => 'Chainsaw Man']],
                        'description' => ['en' => 'Broke young man + chainsaw demon = Chainsaw Man'],
                        'status' => 'ongoing',
                        'lastChapter' => '170',
                    ],
                    'relationships' => [
                        [
                            'id' => 'rel-cover-123',
                            'type' => 'cover_art',
                            'attributes' => ['fileName' => 'cover_file.jpg'],
                        ],
                    ],
                ],
            ],
            'total' => 1,
        ];

        $mockClient->expects($this->once())
            ->method('getJson')
            ->willReturn($fakeMangaDexResponse);

        $mangaSearch = $adapter->search('chainsaw', MediaType::MANGA);
        $this->assertCount(1, $mangaSearch->items);
        $item = $mangaSearch->items[0];
        $this->assertSame('a1c7c817-4de8-470d-972a-32d7830ba90d', $item->providerItemId);
        $this->assertSame('Chainsaw Man', $item->titleRomaji);
        $this->assertSame(MediaStatus::RELEASING, $item->status);
        $this->assertNull($item->chapters);
    }

    public function testMangaUpdatesProviderSearch(): void
    {
        $mockClient = $this->createMock(ProviderHttpClient::class);
        $adapter = new MangaUpdatesProviderAdapter($mockClient);

        $this->assertSame(MediaSourceProvider::MANGAUPDATES, $adapter->getProvider());

        $animeSearch = $adapter->search('berserk', MediaType::ANIME);
        $this->assertEmpty($animeSearch->items);

        $fakeMuResponse = [
            'results' => [
                [
                    'record' => [
                        'series_id' => 102,
                        'title' => 'Berserk',
                        'description' => 'Guts, a man who calls himself the Black Swordsman...',
                        'type' => 'Manga',
                        'bayesian_rating' => 9.25,
                        'image' => ['url' => ['original' => 'https://www.mangaupdates.com/image/i102.jpg']],
                    ],
                ],
            ],
            'total_hits' => 1,
        ];

        $mockClient->expects($this->once())
            ->method('postJson')
            ->willReturn($fakeMuResponse);

        $mangaSearch = $adapter->search('berserk', MediaType::MANGA);
        $this->assertCount(1, $mangaSearch->items);
        $this->assertSame('102', $mangaSearch->items[0]->providerItemId);
        $this->assertSame('Berserk', $mangaSearch->items[0]->titleRomaji);
        $this->assertSame(9.25, $mangaSearch->items[0]->averageScore);
    }

    public function testProviderHttpClientHandlesErrors(): void
    {
        $httpMock = $this->createMock(HttpClientInterface::class);
        $client = new ProviderHttpClient(null, $httpMock);

        $httpMock->method('request')->willReturn(new HttpResponse(429, 'Rate limited', []));

        $this->expectException(ProviderUnavailableException::class);
        $client->getJson('jikan', 'test_key', 'anime', 'https://api.example.com/test');
    }
}
