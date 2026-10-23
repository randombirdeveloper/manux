<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MiniReviewPlugin\MiniReviewPlugin;
use App\Plugins\MiniReviewPlugin\Repositories\MiniReviewRepositoryInterface;
use App\Plugins\MiniReviewPlugin\Services\MiniReviewService;
use App\Plugins\Ports\UserProgressPort;
use App\Plugins\TierListPlugin\TierListPlugin;
use App\Plugins\VersusPlugin\Repositories\VersusMatchRepositoryInterface;
use App\Plugins\VersusPlugin\Services\VersusMatchService;
use App\Plugins\VersusPlugin\VersusPlugin;
use PHPUnit\Framework\TestCase;

final class VersusTierListMiniReviewTest extends TestCase
{
    public function testVersusMatchServiceHandlesVotingAndCardRendering(): void
    {
        $repo = new class () implements VersusMatchRepositoryInterface {
            public array $matches = [];
            public array $votes = [];
            private int $matchSeq = 1;

            public function findById(int $id, string $tenantId = 'default'): ?array
            {
                return $this->matches[$id] ?? null;
            }

            public function createMatch(array $data): int
            {
                $id = $this->matchSeq++;
                $data['id'] = $id;
                $data['char1_votes'] = $data['char1_votes'] ?? 0;
                $data['char2_votes'] = $data['char2_votes'] ?? 0;
                $this->matches[$id] = $data;
                return $id;
            }

            public function updateMatch(int $id, array $data, string $tenantId = 'default'): bool
            {
                if (isset($this->matches[$id])) {
                    $this->matches[$id] = array_merge($this->matches[$id], $data);
                    return true;
                }
                return false;
            }

            public function vote(int $matchId, int $userId, int $choice): bool
            {
                $key = "{$matchId}_{$userId}";
                $this->votes[$key] = $choice;
                if (isset($this->matches[$matchId])) {
                    if ($choice === 1) {
                        $this->matches[$matchId]['char1_votes']++;
                    } else {
                        $this->matches[$matchId]['char2_votes']++;
                    }
                }
                return true;
            }

            public function getUserVote(int $matchId, int $userId): ?int
            {
                $key = "{$matchId}_{$userId}";
                return $this->votes[$key] ?? null;
            }
        };

        $service = new VersusMatchService($repo);
        $matchId = $service->createMatch([
            'char1_name' => 'Son Goku',
            'char2_name' => 'Saitama',
            'char1_form' => 'Ultra Instinct',
            'char2_form' => 'Serious Mode',
            'char1_image' => 'https://example.com/goku.jpg',
            'char2_image' => 'https://example.com/saitama.jpg',
            'conditions' => 'No planetary destruction',
            'stats_json' => json_encode(['Power' => ['c1' => 95, 'c2' => 99]]),
            'tenant_id' => 'default',
        ]);

        self::assertSame(1, $matchId);

        $voted1 = $service->castVote($matchId, 10, 1);
        $voted2 = $service->castVote($matchId, 20, 2);
        $voted3 = $service->castVote($matchId, 30, 1);

        self::assertTrue($voted1);
        self::assertTrue($voted2);
        self::assertTrue($voted3);

        $matchData = $service->getMatch($matchId);
        self::assertNotNull($matchData);
        self::assertSame(2, $matchData['char1_votes']);
        self::assertSame(1, $matchData['char2_votes']);

        $renderedUser10 = $service->renderMatchCard($matchId, 10);
        self::assertStringContainsString('Son Goku', $renderedUser10);
        self::assertStringContainsString('Saitama', $renderedUser10);
        self::assertStringContainsString('No planetary destruction', $renderedUser10);
        self::assertStringContainsString('data-match-id="1"', $renderedUser10);
        self::assertStringContainsString('Ultra Instinct', $renderedUser10);

        $renderedGuest = $service->renderMatchCard($matchId, null);
        self::assertStringContainsString('Son Goku', $renderedGuest);
        self::assertStringContainsString('Saitama', $renderedGuest);

        Container::getInstance()->instance(VersusMatchService::class, $service);
        $plugin = new VersusPlugin();
        $renderedFromPlugin = $plugin->renderContentBlock('versus', ['id' => (string)$matchId], '', 10);
        self::assertStringContainsString('Son Goku', $renderedFromPlugin);
    }

    public function testTierListPluginRendersRowsAndProtectsPrivateLists(): void
    {
        $mockTierListRepo = new class () implements MediaTierListRepositoryInterface {
            public function findById(int $id): ?MediaTierList
            {
                if ($id === 101) {
                    return new MediaTierList(
                        101,
                        'default',
                        5,
                        null,
                        'Top Shonen Tier List',
                        'top-shonen-tier-list',
                        'Best shonen anime ranked',
                        MediaVisibility::PUBLIC,
                        null,
                        null,
                        [
                            'rows' => [
                                [
                                    'id' => 'S',
                                    'label' => 'S',
                                    'color' => '#ff7f7f',
                                    'items' => [
                                        ['title' => 'Hunter x Hunter', 'image' => 'https://example.com/hxh.jpg'],
                                    ],
                                ],
                                [
                                    'id' => 'A',
                                    'label' => 'A',
                                    'color' => '#ffbf7f',
                                    'items' => [
                                        ['title' => 'Naruto', 'image' => ''],
                                    ],
                                ],
                            ],
                        ],
                        '2026-01-01 00:00:00',
                        '2026-01-01 00:00:00'
                    );
                }

                if ($id === 102) {
                    return new MediaTierList(
                        102,
                        'default',
                        5,
                        null,
                        'Private Draft List',
                        'private-draft-list',
                        null,
                        MediaVisibility::PRIVATE,
                        null,
                        null,
                        [
                            'rows' => [
                                [
                                    'id' => 'S',
                                    'label' => 'S',
                                    'color' => '#ff7f7f',
                                    'items' => [['title' => 'Secret Item']],
                                ],
                            ],
                        ],
                        '2026-01-01 00:00:00',
                        '2026-01-01 00:00:00'
                    );
                }

                return null;
            }

            public function findBySlug(string $slug, ?int $userId = null, string $tenantId = 'default'): ?MediaTierList
            {
                return null;
            }
            public function save(MediaTierList $tierList): int
            {
                return 1;
            }
            public function update(MediaTierList $tierList): bool
            {
                return true;
            }
            public function delete(int $id): bool
            {
                return true;
            }
            public function getUserTierLists(int $userId, string $tenantId = 'default', bool $includePrivate = false): array
            {
                return [];
            }
            public function getPublicTierLists(string $tenantId = 'default', int $page = 1, int $perPage = 20): array
            {
                return [];
            }
            public function countPublicTierLists(string $tenantId = 'default'): int
            {
                return 0;
            }
        };

        Container::getInstance()->instance(MediaTierListRepositoryInterface::class, $mockTierListRepo);

        $plugin = new TierListPlugin();

        $publicHtml = $plugin->renderContentBlock('tierlist', ['id' => '101'], '');
        self::assertStringContainsString('Top Shonen Tier List', $publicHtml);
        self::assertStringContainsString('Hunter x Hunter', $publicHtml);
        self::assertStringContainsString('Naruto', $publicHtml);
        self::assertStringContainsString('tier-label', $publicHtml);

        $privateBlockedHtml = $plugin->renderContentBlock('tierlist', ['id' => '102'], '', 99);
        self::assertStringContainsString('tierlist-private', $privateBlockedHtml);
        self::assertStringNotContainsString('Secret Item', $privateBlockedHtml);

        $privateAllowedHtml = $plugin->renderContentBlock('tierlist', ['id' => '102'], '', 5);
        self::assertStringContainsString('Private Draft List', $privateAllowedHtml);
        self::assertStringContainsString('Secret Item', $privateAllowedHtml);

        $inlineFallback = $plugin->renderContentBlock('tierlist', ['title' => 'My Inline List'], 'Tier list body');
        self::assertStringContainsString('My Inline List', $inlineFallback);

        $placeholder = $plugin->renderContentBlockPlaceholder('tierlist');
        self::assertStringContainsString('tierlist-placeholder', $placeholder);
    }

    public function testMiniReviewServiceAndPluginHandlesScoresAndSpoilers(): void
    {
        $repo = new class () implements MiniReviewRepositoryInterface {
            public array $reviews = [];
            private int $seq = 1;

            public function findById(int $id, string $tenantId = 'default'): ?array
            {
                return $this->reviews[$id] ?? null;
            }

            public function createReview(array $data): int
            {
                $id = $this->seq++;
                $data['id'] = $id;
                $this->reviews[$id] = $data;
                return $id;
            }

            public function updateReview(int $id, array $data, string $tenantId = 'default'): bool
            {
                if (isset($this->reviews[$id])) {
                    $this->reviews[$id] = array_merge($this->reviews[$id], $data);
                    return true;
                }
                return false;
            }

            public function deleteReview(int $id, string $tenantId = 'default'): bool
            {
                if (isset($this->reviews[$id])) {
                    unset($this->reviews[$id]);
                    return true;
                }
                return false;
            }
        };

        $progressPort = new class () implements UserProgressPort {
            public function getUserProgress(int $userId, int $mediaId, string $tenantId = 'default'): ?array
            {
                if ($userId === 10) {
                    return ['progress' => 12.0, 'status' => 'watching'];
                }
                if ($userId === 20) {
                    return ['progress' => 4.0, 'status' => 'watching'];
                }
                return null;
            }

            public function isUserAtOrBeyondEpisode(int $userId, int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool
            {
                $p = $this->getUserProgress($userId, $mediaId, $tenantId);
                return $p !== null && (float)$p['progress'] >= $episodeNumber;
            }

            public function isUserAtOrBeyondChapter(int $userId, int $mediaId, float $chapterNumber, string $tenantId = 'default'): bool
            {
                return true;
            }

            public function updateUserProgress(
                int $userId,
                int $mediaId,
                int $progress = 0,
                float|int|null $progressChapters = 0.0,
                int|string|null $progressVolumes = 0,
                ?float $score = null,
                ?string $status = null,
                ?string $notes = null,
                string $tenantId = 'default'
            ): bool {
                return true;
            }

            public function getWatchedEpisodesCount(int $userId, string $tenantId = 'default'): int
            {
                return 0;
            }

            public function getReadChaptersCount(int $userId, string $tenantId = 'default'): int
            {
                return 0;
            }
        };

        $service = new MiniReviewService($repo, $progressPort);
        Container::getInstance()->instance(MiniReviewService::class, $service);

        $reviewId = $service->createReview([
            'tenant_id' => 'default',
            'user_id' => 1,
            'media_id' => 500,
            'media_title' => 'Steins;Gate',
            'score' => 9.5,
            'summary' => 'Masterpiece sci-fi time travel story with unforgettable characters.',
            'pros_json' => json_encode(['Great plot twists', 'Emotional climax']),
            'cons_json' => json_encode(['Slow pacing in early episodes']),
            'spoiler_episode' => 8.0,
        ]);

        self::assertSame(1, $reviewId);

        $protectedView = $service->renderReviewCard($reviewId, 20);
        self::assertStringContainsString('Steins;Gate', $protectedView);
        self::assertStringContainsString('reveal-spoiler', $protectedView);
        self::assertStringNotContainsString('Emotional climax', $protectedView);

        $unlockedView = $service->renderReviewCard($reviewId, 10);
        self::assertStringContainsString('Steins;Gate', $unlockedView);
        self::assertStringContainsString('9.5', $unlockedView);
        self::assertStringContainsString('Great plot twists', $unlockedView);
        self::assertStringContainsString('Slow pacing in early episodes', $unlockedView);

        $plugin = new MiniReviewPlugin();
        $renderedFromPlugin = $plugin->renderContentBlock('minireview', ['id' => (string)$reviewId], '', 10);
        self::assertStringContainsString('Steins;Gate', $renderedFromPlugin);
        self::assertStringContainsString('Great plot twists', $renderedFromPlugin);

        $renderedInline = $plugin->renderContentBlock('minireview', [
            'series' => 'Attack on Titan',
            'score' => '9.8',
            'pros' => 'Animation & Story',
            'cons' => 'Dark themes',
        ], 'Epic narrative');

        self::assertStringContainsString('Attack on Titan', $renderedInline);
        self::assertStringContainsString('9.8', $renderedInline);
        self::assertStringContainsString('Animation &amp; Story', $renderedInline);
        self::assertStringContainsString('Epic narrative', $renderedInline);

        $placeholder = $plugin->renderContentBlockPlaceholder('minireview');
        self::assertStringContainsString('minireview-placeholder', $placeholder);
    }
}
