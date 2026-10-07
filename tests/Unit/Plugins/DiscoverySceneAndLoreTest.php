<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Core\Container;
use App\Plugins\LoreArchivePlugin\LoreArchivePlugin;
use App\Plugins\LoreArchivePlugin\Repositories\LoreEntryRepositoryInterface;
use App\Plugins\LoreArchivePlugin\Services\LoreArchiveService;
use App\Plugins\MediaDiscoveryPlugin\Services\TagRecommendationEngine;
use App\Plugins\Ports\MediaCatalogPort;
use App\Plugins\SceneFinderPlugin\Services\TraceMoeClient;
use PHPUnit\Framework\TestCase;

final class DiscoverySceneAndLoreTest extends TestCase
{
    public function testTraceMoeClientParsesResultsAndHandlesRateLimits(): void
    {
        $mockHttpClient = new class () implements HttpClientInterface {
            public int $mockStatusCode = 200;

            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                if ($this->mockStatusCode === 429) {
                    return new HttpResponse(429, '{"error":"Rate limit exceeded"}');
                }

                $json = json_encode([
                    'frameCount' => 12000,
                    'result' => [
                        [
                            'anilist' => 101922,
                            'filename' => 'Kimetsu_no_Yaiba_EP19.mp4',
                            'episode' => 19,
                            'from' => 1260.5,
                            'to' => 1262.8,
                            'similarity' => 0.9452,
                            'video' => 'https://media.trace.moe/video/101922/preview.mp4',
                            'image' => 'https://media.trace.moe/image/101922/snapshot.jpg',
                        ],
                        [
                            'anilist' => 20583,
                            'filename' => 'Other_Anime_EP01.mp4',
                            'episode' => 1,
                            'from' => 60.0,
                            'to' => 62.0,
                            'similarity' => 0.7210,
                            'video' => '',
                            'image' => '',
                        ],
                    ],
                ]);

                return new HttpResponse(200, (string)$json);
            }
        };

        $client = new TraceMoeClient($mockHttpClient);

        $results = $client->searchByImage('https://example.com/screenshot.jpg', ['cutBorders' => true, 'anilistID' => 101922]);
        self::assertCount(2, $results);

        $topMatch = $results[0];
        self::assertSame(101922, $topMatch['anilist_id']);
        self::assertSame(19.0, $topMatch['episode']);
        self::assertSame('21:00', $topMatch['from_formatted']);
        self::assertSame('21:02', $topMatch['to_formatted']);
        self::assertSame(0.9452, $topMatch['similarity']);
        self::assertSame(94.5, $topMatch['similarity_percent']);
        self::assertSame('high', $topMatch['confidence']);

        $secondMatch = $results[1];
        self::assertSame('low', $secondMatch['confidence']);

        $mockHttpClient->mockStatusCode = 429;
        $rateLimitedResult = $client->searchByImage('https://example.com/screenshot.jpg');
        self::assertEmpty($rateLimitedResult);
    }

    public function testTagRecommendationEngineFiltersAndScoresMatches(): void
    {
        $mockCatalogPort = new class () implements MediaCatalogPort {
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
                    [
                        'id' => 1,
                        'title' => 'Ghost in the Shell: Stand Alone Complex',
                        'format' => 'TV',
                        'score' => 8.4,
                        'genres' => ['Action', 'Sci-Fi', 'Cyberpunk', 'Psychological'],
                    ],
                    [
                        'id' => 2,
                        'title' => 'Akira',
                        'format' => 'MOVIE',
                        'score' => 8.2,
                        'genres' => ['Action', 'Sci-Fi', 'Cyberpunk', 'Horror'],
                    ],
                    [
                        'id' => 3,
                        'title' => 'K-On!',
                        'format' => 'TV',
                        'score' => 7.8,
                        'genres' => ['Comedy', 'Slice of Life', 'Music'],
                    ],
                    [
                        'id' => 4,
                        'title' => 'Psycho-Pass',
                        'format' => 'TV',
                        'score' => 8.3,
                        'genres' => ['Action', 'Sci-Fi', 'Psychological', 'Thriller'],
                    ],
                ];
            }
        };

        $engine = new TagRecommendationEngine($mockCatalogPort);
        $tags = $engine->getKnownTags();
        self::assertContains('Cyberpunk', $tags);
        self::assertContains('Sci-Fi', $tags);

        $recommendations = $engine->getRecommendations(
            includedTags: ['Cyberpunk', 'Sci-Fi'],
            excludedTags: ['Horror'],
            format: 'TV',
            minScore: 8.0,
            limit: 5
        );

        self::assertCount(2, $recommendations);
        self::assertSame('Ghost in the Shell: Stand Alone Complex', $recommendations[0]['title']);
        self::assertContains('Cyberpunk', $recommendations[0]['matching_tags']);
        self::assertContains('Sci-Fi', $recommendations[0]['matching_tags']);
        self::assertStringContainsString('Cyberpunk, Sci-Fi', $recommendations[0]['match_reason']);
        self::assertSame('Psycho-Pass', $recommendations[1]['title']);
    }

    public function testLoreArchiveServiceWorkflowAndCardRendering(): void
    {
        $repo = new class () implements LoreEntryRepositoryInterface {
            public array $entries = [];
            public array $revisions = [];
            private int $entrySeq = 1;
            private int $revSeq = 1;

            public function findEntryById(int $id, string $tenantId = 'default'): ?array
            {
                return $this->entries[$id] ?? null;
            }

            public function createEntry(array $data): int
            {
                $id = $this->entrySeq++;
                $data['id'] = $id;
                $this->entries[$id] = $data;
                return $id;
            }

            public function updateEntry(int $id, array $data, string $tenantId = 'default'): bool
            {
                if (isset($this->entries[$id])) {
                    $this->entries[$id] = array_merge($this->entries[$id], $data);
                    return true;
                }
                return false;
            }

            public function createRevision(array $data): int
            {
                $id = $this->revSeq++;
                $data['id'] = $id;
                $this->revisions[$id] = $data;
                return $id;
            }

            public function findRevisionById(int $id, string $tenantId = 'default'): ?array
            {
                return $this->revisions[$id] ?? null;
            }

            public function getRevisions(int $entryId, string $tenantId = 'default'): array
            {
                $list = [];
                foreach ($this->revisions as $rev) {
                    if ($rev['entry_id'] === $entryId) {
                        $list[] = $rev;
                    }
                }
                return $list;
            }

            public function updateRevisionStatus(int $revisionId, string $status, ?int $moderatorUserId = null, string $tenantId = 'default'): bool
            {
                if (isset($this->revisions[$revisionId])) {
                    $this->revisions[$revisionId]['status'] = $status;
                    $this->revisions[$revisionId]['moderator_user_id'] = $moderatorUserId;
                    $this->revisions[$revisionId]['reviewed_at'] = date('Y-m-d H:i:s');
                    return true;
                }
                return false;
            }
        };

        $service = new LoreArchiveService($repo);

        $entryId = $service->createProposal([
            'user_id' => 10,
            'type' => 'theory',
            'title' => 'The Void Century Ancient Kingdom Theory',
            'content' => 'The ancient kingdom possessed advanced energy technology.',
        ]);

        self::assertSame(1, $entryId);

        $entry = $service->getEntry($entryId);
        self::assertNotNull($entry);
        self::assertSame('proposal', $entry['status']);
        self::assertSame(1, $entry['current_revision_id']);

        $rev2Id = $service->proposeRevision(
            $entryId,
            20,
            'The Void Century Ancient Kingdom & Lunarian Theory',
            'The ancient kingdom possessed solar flame technology allied with Lunarians.',
            'Added Lunarian connections and manga chapter references.'
        );
        self::assertSame(2, $rev2Id);

        $history = $service->getRevisionHistory($entryId);
        self::assertCount(2, $history);

        $approved = $service->approveRevision($entryId, $rev2Id, 999, 'supported');
        self::assertTrue($approved);

        $updatedEntry = $service->getEntry($entryId);
        self::assertSame('supported', $updatedEntry['status']);
        self::assertSame('The Void Century Ancient Kingdom & Lunarian Theory', $updatedEntry['title']);
        self::assertSame(2, $updatedEntry['current_revision_id']);

        $rolledBack = $service->rollbackToRevision($entryId, 1, 999);
        self::assertTrue($rolledBack);

        $rolledBackEntry = $service->getEntry($entryId);
        self::assertSame('The Void Century Ancient Kingdom Theory', $rolledBackEntry['title']);
        self::assertSame(3, $rolledBackEntry['current_revision_id']);

        Container::getInstance()->instance(LoreArchiveService::class, $service);
        $plugin = new LoreArchivePlugin();

        $renderedCard = $plugin->renderContentBlock('theory', ['id' => (string)$entryId], '', 10);
        self::assertStringContainsString('The Void Century Ancient Kingdom Theory', $renderedCard);
        self::assertStringContainsString('data-lore-id="1"', $renderedCard);

        $placeholder = $plugin->renderContentBlockPlaceholder('lore');
        self::assertStringContainsString('lore-placeholder', $placeholder);
    }
}
