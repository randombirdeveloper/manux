<?php

declare(strict_types=1);

namespace Tests\Unit\Gamification;

use App\Domain\Entities\Badge;
use App\Gamification\BadgeEngine;
use App\Gamification\LevelEngine;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class LevelEngineTest extends TestCase
{
    public function testLevelCalculationFollowsThresholds(): void
    {
        $engine = new LevelEngine();

        self::assertSame(1, $engine->calculateLevel(0));
        self::assertSame(1, $engine->calculateLevel(49));
        self::assertSame(2, $engine->calculateLevel(50));
        self::assertSame(2, $engine->calculateLevel(149));
        self::assertSame(3, $engine->calculateLevel(150));
        self::assertSame(5, $engine->calculateLevel(500));
        self::assertSame(10, $engine->calculateLevel(5000));
    }

    public function testProgressCalculation(): void
    {
        $engine = new LevelEngine();
        $progress = $engine->getProgress(100);

        self::assertSame(2, $progress['level']);
        self::assertSame(100, $progress['xp']);
        self::assertSame(50, $progress['current_level_min']);
        self::assertSame(150, $progress['next_level_min']);
        self::assertSame(50, $progress['xp_needed']);
        self::assertSame(50.0, $progress['percentage']);
    }

    public function testBadgeEngineProgress(): void
    {
        $store = new FakeEntityStore();

        $b1 = new Badge();
        $b1->id = 1;
        $b1->name = 'Starter';
        $b1->min_reputation = 50;
        $store->save($b1);

        $b2 = new Badge();
        $b2->id = 2;
        $b2->name = 'Expert';
        $b2->min_reputation = 200;
        $store->save($b2);

        $badgeEngine = new BadgeEngine($store);
        $progressList = $badgeEngine->progress(10, 100);

        self::assertCount(2, $progressList);
        self::assertSame('Starter', $progressList[0]['name']);
        self::assertSame(50, $progressList[0]['current']);
        self::assertTrue($progressList[0]['is_unlocked']);

        self::assertSame('Expert', $progressList[1]['name']);
        self::assertSame(100, $progressList[1]['current']);
        self::assertSame(50.0, $progressList[1]['percentage']);
        self::assertFalse($progressList[1]['is_unlocked']);
    }
}
