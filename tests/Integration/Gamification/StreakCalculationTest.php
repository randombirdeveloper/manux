<?php

declare(strict_types=1);

namespace Tests\Integration\Gamification;

use App\Database\Connection;
use App\Modules\Engagement\Application\Service\StreakService;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseStreakRepository;
use App\Shared\Infrastructure\Clock\SystemClock;
use PDO;
use PHPUnit\Framework\TestCase;

final class StreakCalculationTest extends TestCase
{
    private Connection $connection;
    private StreakService $service;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE user_streaks (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER UNIQUE, current_streak INTEGER DEFAULT 0, longest_streak INTEGER DEFAULT 0, last_activity_date TEXT)');

        $this->connection = new Connection($pdo);
        $this->service = new StreakService(
            new DatabaseStreakRepository($this->connection),
            new SystemClock()
        );
    }

    public function testConsecutiveDaysIncreasesStreak(): void
    {
        $res1 = $this->service->recordActivity(1, '2026-09-01');
        self::assertSame(1, $res1['current_streak']);

        $resSameDay = $this->service->recordActivity(1, '2026-09-01');
        self::assertSame(1, $resSameDay['current_streak']);

        $res2 = $this->service->recordActivity(1, '2026-09-02');
        self::assertSame(2, $res2['current_streak']);
        self::assertSame(2, $res2['longest_streak']);
    }

    public function testMissedDaysResetsStreakToOne(): void
    {
        $this->service->recordActivity(2, '2026-09-01');
        $this->service->recordActivity(2, '2026-09-02');

        $resMissed = $this->service->recordActivity(2, '2026-09-05', false);
        self::assertSame(1, $resMissed['current_streak']);
        self::assertSame(2, $resMissed['longest_streak']);
    }

    public function testStreakFreezeProtectsStreakOnOneMissedDay(): void
    {
        $this->service->recordActivity(3, '2026-09-01');
        $this->service->recordActivity(3, '2026-09-02');

        $resFreeze = $this->service->recordActivity(3, '2026-09-04', true);
        self::assertTrue($resFreeze['freeze_used']);
        self::assertSame(3, $resFreeze['current_streak']);
    }
}
