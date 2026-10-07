<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Plugins\Contracts\ReleaseSourceInterface;
use App\Plugins\EpisodeDiscussionPlugin\ReleaseSources\AniListAiringSource;
use App\Plugins\EpisodeDiscussionPlugin\Repositories\EpisodeReleaseRepositoryInterface;
use App\Plugins\EpisodeDiscussionPlugin\Services\EpisodeDiscussionAutomationService;
use App\Settings\SettingsSchemaManager;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class EpisodeDiscussionAutomationTest extends TestCase
{
    private EpisodeReleaseRepositoryInterface $memoryRepo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->memoryRepo = new class () implements EpisodeReleaseRepositoryInterface {
            public array $releases = [];
            public int $autoIncrement = 1;

            public function getPendingReleases(int $beforeTimestamp, string $tenantId = 'default'): array
            {
                $pending = [];
                foreach ($this->releases as $r) {
                    if ($r['tenant_id'] === $tenantId && $r['status'] === 'pending' && $r['airing_at'] <= $beforeTimestamp) {
                        $pending[] = $r;
                    }
                }
                return $pending;
            }

            public function isReleaseTracked(string $sourceKey, string $releaseId, string $tenantId = 'default'): bool
            {
                foreach ($this->releases as $r) {
                    if ($r['tenant_id'] === $tenantId && $r['source_key'] === $sourceKey && $r['release_id'] === $releaseId) {
                        return true;
                    }
                }
                return false;
            }

            public function isThreadCreated(int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool
            {
                foreach ($this->releases as $r) {
                    if ($r['tenant_id'] === $tenantId && $r['media_id'] === $mediaId && (float)$r['episode_number'] === $episodeNumber && !empty($r['thread_id'])) {
                        return true;
                    }
                }
                return false;
            }

            public function saveRelease(array $releaseData): bool
            {
                $releaseData['id'] = $this->autoIncrement++;
                $releaseData['status'] = $releaseData['status'] ?? 'pending';
                $releaseData['thread_id'] = $releaseData['thread_id'] ?? null;
                $this->releases[$releaseData['id']] = $releaseData;
                return true;
            }

            public function markPublished(int $id, int $threadId): bool
            {
                if (isset($this->releases[$id])) {
                    $this->releases[$id]['status'] = 'published';
                    $this->releases[$id]['thread_id'] = $threadId;
                    return true;
                }
                return false;
            }

            public function markSkipped(int $id, string $reason): bool
            {
                if (isset($this->releases[$id])) {
                    $this->releases[$id]['status'] = 'skipped';
                    $this->releases[$id]['error_message'] = $reason;
                    return true;
                }
                return false;
            }

            public function markFailed(int $id, string $errorMessage): bool
            {
                if (isset($this->releases[$id])) {
                    $this->releases[$id]['status'] = 'failed';
                    $this->releases[$id]['error_message'] = $errorMessage;
                    return true;
                }
                return false;
            }
        };
    }

    public function testAniListAiringSourceNormalizesGraphQLReleases(): void
    {
        $httpClient = new class () implements HttpClientInterface {
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                $bodyJson = json_encode([
                    'data' => [
                        'Page' => [
                            'airingSchedules' => [
                                [
                                    'id' => 901,
                                    'airingAt' => 1760000000,
                                    'episode' => 4,
                                    'media' => [
                                        'id' => 2001,
                                        'title' => ['romaji' => 'Frieren: Beyond Journeys End'],
                                        'coverImage' => ['large' => 'https://example.com/frieren.jpg'],
                                        'siteUrl' => 'https://anilist.co/anime/2001',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ]);
                return new HttpResponse(200, (string)$bodyJson);
            }
        };

        $source = new AniListAiringSource($httpClient);
        $releases = $source->fetchLatestReleases();

        self::assertCount(1, $releases);
        self::assertSame('anilist_airing', $releases[0]['source_key']);
        self::assertSame('901', $releases[0]['release_id']);
        self::assertSame(2001, $releases[0]['media_id']);
        self::assertSame('Frieren: Beyond Journeys End', $releases[0]['media_title']);
        self::assertSame(4.0, $releases[0]['episode_number']);
    }

    public function testAutomationServicePollsAndProcessesDueReleasesIdempotently(): void
    {
        $mockSource = new class () implements ReleaseSourceInterface {
            public function getSourceKey(): string
            {
                return 'mock_source';
            }
            public function fetchLatestReleases(array $seriesConfig = []): array
            {
                return [
                    [
                        'source_key' => 'mock_source',
                        'release_id' => 'rel-1',
                        'media_id' => 300,
                        'media_title' => 'Jujutsu Kaisen',
                        'episode_number' => 12.0,
                        'airing_at' => 1000,
                    ],
                    [
                        'source_key' => 'mock_source',
                        'release_id' => 'rel-2',
                        'media_id' => 301,
                        'media_title' => 'Chainsaw Man',
                        'episode_number' => 8.0,
                        'airing_at' => 3000,
                    ],
                ];
            }
            public function fetchAiringSchedule(string $season, int $year): array
            {
                return $this->fetchLatestReleases();
            }
        };

        $service = new EpisodeDiscussionAutomationService($this->memoryRepo);
        $service->addSource($mockSource);

        $service->updateSettings([
            'enabled' => true,
            'delay_minutes' => 0,
            'title_template' => '[Discussion] {title} - Ep {episode}',
            'body_template' => 'Discuss episode {episode} of {title}.',
        ]);

        $polled1 = $service->pollSources();
        self::assertSame(2, $polled1);

        $polled2 = $service->pollSources();
        self::assertSame(0, $polled2);

        $currentTime = (new DateTimeImmutable())->setTimestamp(2000);
        $result = $service->processDueReleases($currentTime);

        self::assertSame(1, $result['processed']);
        self::assertCount(1, $result['created_threads']);
        self::assertSame('[Discussion] Jujutsu Kaisen - Ep 12', $result['created_threads'][0]['title']);

        $repeatResult = $service->processDueReleases($currentTime);
        self::assertSame(0, $repeatResult['processed']);

        $futureTime = (new DateTimeImmutable())->setTimestamp(4000);
        $futureResult = $service->processDueReleases($futureTime);
        self::assertSame(1, $futureResult['processed']);
        self::assertSame('[Discussion] Chainsaw Man - Ep 8', $futureResult['created_threads'][0]['title']);
    }
}
