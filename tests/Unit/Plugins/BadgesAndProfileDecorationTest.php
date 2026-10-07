<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Modules\Experience\Domain\Repository\ProfileDecorationRepositoryInterface;
use App\Plugins\BadgePlugin\Domain\BadgeRule;
use App\Plugins\BadgePlugin\Services\BadgeRecalculationService;
use App\Plugins\BadgePlugin\Services\BadgeRuleEvaluator;
use App\Plugins\Ports\UserProgressPort;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ProfileDecorationPlugin\Entities\ThemePackage;
use App\Plugins\ProfileDecorationPlugin\Services\DecorationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BadgesAndProfileDecorationTest extends TestCase
{
    public function testBadgeRuleValidationAndSerialization(): void
    {
        $rule = new BadgeRule(BadgeRule::TYPE_EPISODES_WATCHED, 50.0, null, 'Watch 50 anime episodes');
        self::assertSame('episodes_watched', $rule->getType());
        self::assertSame(50.0, $rule->getThreshold());
        self::assertSame('Watch 50 anime episodes', $rule->getDescription());

        $arr = $rule->toArray();
        self::assertSame('episodes_watched', $arr['type']);
        self::assertSame(50.0, $arr['threshold']);

        $restored = BadgeRule::fromArray($arr);
        self::assertSame($rule->getType(), $restored->getType());
        self::assertSame($rule->getThreshold(), $restored->getThreshold());

        $this->expectException(InvalidArgumentException::class);
        new BadgeRule('invalid_metric_type', 10.0);
    }

    public function testBadgeRuleNegativeThresholdThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BadgeRule(BadgeRule::TYPE_REPUTATION, -5.0);
    }

    public function testBadgeRuleEvaluatorWithPortAndContext(): void
    {
        $progressPort = new class () implements UserProgressPort {
            public function getUserProgress(int $userId, int $mediaId, string $tenantId = 'default'): ?array
            {
                return null;
            }
            public function isUserAtOrBeyondEpisode(int $userId, int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function isUserAtOrBeyondChapter(int $userId, int $mediaId, float $chapterNumber, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function updateUserProgress(int $userId, int $mediaId, int $progress = 0, float|int|null $progressChapters = 0.0, int|string|null $progressVolumes = 0, ?float $score = null, ?string $status = null, ?string $notes = null, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function getWatchedEpisodesCount(int $userId, string $tenantId = 'default'): int
            {
                return 120;
            }
            public function getReadChaptersCount(int $userId, string $tenantId = 'default'): int
            {
                return 450;
            }
        };

        $evaluator = new BadgeRuleEvaluator($progressPort);

        $epRule = new BadgeRule(BadgeRule::TYPE_EPISODES_WATCHED, 100.0);
        $epResult = $evaluator->evaluate($epRule, 1);
        self::assertTrue($epResult['is_eligible']);
        self::assertSame(120.0, $epResult['current_value']);
        self::assertSame(100.0, $epResult['percentage']);

        $chapRule = new BadgeRule(BadgeRule::TYPE_CHAPTERS_READ, 500.0);
        $chapResult = $evaluator->evaluate($chapRule, 1);
        self::assertFalse($chapResult['is_eligible']);
        self::assertSame(450.0, $chapResult['current_value']);
        self::assertSame(90.0, $chapResult['percentage']);

        $genreRule = new BadgeRule(BadgeRule::TYPE_GENRE_COUNT, 10.0, 'Cyberpunk');
        $genreResult = $evaluator->evaluate($genreRule, 1, [
            'genres' => ['Cyberpunk' => 15, 'Fantasy' => 5],
        ]);
        self::assertTrue($genreResult['is_eligible']);
        self::assertSame(15.0, $genreResult['current_value']);

        $customRule = new BadgeRule(BadgeRule::TYPE_CUSTOM, 5.0, 'versus_wins');
        $customResult = $evaluator->evaluate($customRule, 1, [
            'custom' => ['versus_wins' => 7],
        ]);
        self::assertTrue($customResult['is_eligible']);
    }

    public function testBadgeRecalculationServiceAwardsAndLogs(): void
    {
        $evaluator = new BadgeRuleEvaluator();
        $service = new BadgeRecalculationService($evaluator);

        $badges = [
            [
                'id' => 1,
                'name' => 'Lore Scholar',
                'rules' => [
                    ['type' => 'lore_approved', 'threshold' => 3.0],
                    ['type' => 'reputation', 'threshold' => 50.0],
                ],
            ],
            [
                'id' => 2,
                'name' => 'Anime Veteran',
                'rules' => [
                    ['type' => 'episodes_watched', 'threshold' => 200.0],
                ],
            ],
            [
                'id' => 3,
                'name' => 'Novice Poster',
                'rules' => [
                    ['type' => 'reputation', 'threshold' => 10.0],
                ],
            ],
        ];

        $context = [
            'lore_approved' => 5,
            'reputation' => 100,
            'episodes_watched' => 50,
        ];

        $result = $service->recalculateForUser(42, $badges, [3], $context);

        self::assertSame(42, $result['user_id']);
        self::assertSame(1, $result['awarded_count']);
        self::assertSame(1, $result['newly_awarded'][0]['badge_id']);
        self::assertSame('Lore Scholar', $result['newly_awarded'][0]['badge_name']);

        self::assertSame('already_awarded', $result['evaluation_log'][3]['status']);
        self::assertSame('ineligible', $result['evaluation_log'][2]['status']);
        self::assertSame('eligible', $result['evaluation_log'][1]['status']);
    }

    public function testDecorationServiceFrameAuthorizationAndThemeEquipping(): void
    {
        $mockRepo = new class () implements ProfileDecorationRepositoryInterface {
            public array $frames = [];
            public array $equippedFrames = [];
            public array $banners = [];

            public function findAllFrames(): array
            {
                return array_values($this->frames);
            }
            public function findActiveFrames(): array
            {
                return array_values($this->frames);
            }
            public function findFrameById(int $id): ?AvatarFrame
            {
                return $this->frames[$id] ?? null;
            }
            public function equipFrame(int $userId, ?int $frameId): bool
            {
                $this->equippedFrames[$userId] = $frameId;
                return true;
            }
            public function setBanner(int $userId, string $bannerUrl): bool
            {
                $this->banners[$userId] = $bannerUrl;
                return true;
            }
            public function saveFrame(AvatarFrame $frame): void
            {
                if ($frame->id !== null) {
                    $this->frames[$frame->id] = $frame;
                }
            }
            public function deleteFrame(AvatarFrame $frame): void
            {
                if ($frame->id !== null) {
                    unset($this->frames[$frame->id]);
                }
            }
        };

        $frameBronze = new AvatarFrame();
        $frameBronze->id = 1;
        $frameBronze->name = 'Bronze Ring';
        $frameBronze->min_reputation = 0;
        $frameBronze->is_active = true;

        $frameLegend = new AvatarFrame();
        $frameLegend->id = 2;
        $frameLegend->name = 'Legendary Gold';
        $frameLegend->min_reputation = 500;
        $frameLegend->is_active = true;

        $mockRepo->frames[1] = $frameBronze;
        $mockRepo->frames[2] = $frameLegend;

        $service = new DecorationService($mockRepo);

        $availableForLowRep = $service->getAvailableFrames(100);
        self::assertCount(1, $availableForLowRep);
        self::assertSame('Bronze Ring', $availableForLowRep[0]->name);

        $availableForHighRep = $service->getAvailableFrames(600);
        self::assertCount(2, $availableForHighRep);

        $canEquipLegendLow = $service->canEquipFrame(10, 2, ['reputation' => 100]);
        self::assertFalse($canEquipLegendLow);

        $equippedLow = $service->equipFrame(10, 2, ['reputation' => 100]);
        self::assertFalse($equippedLow);

        $equippedHigh = $service->equipFrame(10, 2, ['reputation' => 600]);
        self::assertTrue($equippedHigh);
        self::assertSame(2, $mockRepo->equippedFrames[10]);

        $cyberTheme = new ThemePackage(
            slug: 'cyberpunk-neon',
            name: 'Cyberpunk Neon Theme',
            avatarFrameId: 1,
            bannerUrl: 'https://example.com/neon-banner.jpg',
            primaryColor: '#00ffcc',
            accentColor: '#ff0055',
            glowEffect: '0 0 15px rgba(0,255,204,0.6)',
            minReputation: 200,
            requiredBadgeId: 15
        );
        $service->registerTheme($cyberTheme);

        $canEquipThemeUnqualified = $service->canEquipTheme(10, 'cyberpunk-neon', ['reputation' => 50, 'badges' => []]);
        self::assertFalse($canEquipThemeUnqualified);

        $canEquipThemeQualified = $service->canEquipTheme(10, 'cyberpunk-neon', ['reputation' => 300, 'badges' => [15]]);
        self::assertTrue($canEquipThemeQualified);

        $equippedTheme = $service->equipTheme(10, 'cyberpunk-neon', ['reputation' => 300, 'badges' => [15]]);
        self::assertTrue($equippedTheme);
        self::assertSame('cyberpunk-neon', $service->getUserTheme(10));
        self::assertSame('https://example.com/neon-banner.jpg', $mockRepo->banners[10]);

        $styles = $service->renderThemeStyles('cyberpunk-neon');
        self::assertStringContainsString('--theme-accent-primary: #00ffcc;', $styles);
        self::assertStringContainsString('--theme-accent-secondary: #ff0055;', $styles);
        self::assertStringContainsString('data-theme="cyberpunk-neon"', $styles);
    }
}
