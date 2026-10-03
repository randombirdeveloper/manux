<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Plugins\SeasonHubPlugin\Infrastructure\Persistence\SeasonHubRepository;
use App\Plugins\SeasonHubPlugin\Services\ScheduleExportService;
use App\Plugins\SeasonHubPlugin\Services\SeasonHubService;
use PHPUnit\Framework\TestCase;

final class SeasonHubServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private SeasonHubService $seasonService;
    private ScheduleExportService $exportService;
    private SeasonHubRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/132_create_season_hub_tables.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM user_anime_watchlist WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM anime_airing_schedules WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM anime_seasons WHERE tenant_id = 'default'");

        $this->repository = new SeasonHubRepository($this->connection);
        $this->seasonService = new SeasonHubService($this->repository);
        $this->exportService = new ScheduleExportService($this->repository);
    }

    public function testCreateSeasonAndRetrieveCurrent(): void
    {
        $season = $this->seasonService->createSeason([
            'year' => 2026,
            'season_name' => 'spring',
            'title' => 'Spring 2026',
            'is_current' => 1,
        ], 'default');

        self::assertGreaterThan(0, $season['id']);
        self::assertSame('Spring 2026', $season['title']);

        $current = $this->seasonService->getCurrentSeason('default');
        self::assertNotNull($current);
        self::assertSame(2026, (int)$current['year']);
        self::assertSame('spring', $current['season_name']);
    }

    public function testAddScheduleAndGroupingByDay(): void
    {
        $season = $this->seasonService->createSeason([
            'year' => 2026,
            'season_name' => 'fall',
            'title' => 'Fall 2026',
            'is_current' => 1,
        ], 'default');
        $seasonId = (int)$season['id'];

        $this->seasonService->addSchedule($seasonId, [
            'title' => 'Sousou no Frieren Season 2',
            'broadcast_day' => 'friday',
            'broadcast_time' => '23:00',
        ], 'default');

        $this->seasonService->addSchedule($seasonId, [
            'title' => 'Jujutsu Kaisen Season 3',
            'broadcast_day' => 'thursday',
            'broadcast_time' => '23:56',
        ], 'default');

        $byDay = $this->seasonService->getScheduleByDay($seasonId, 'default');
        self::assertCount(1, $byDay['friday']);
        self::assertSame('Sousou no Frieren Season 2', $byDay['friday'][0]['title']);
        self::assertCount(1, $byDay['thursday']);
        self::assertSame('Jujutsu Kaisen Season 3', $byDay['thursday'][0]['title']);
    }

    public function testWatchlistManagementAndIcsExport(): void
    {
        $season = $this->seasonService->createSeason(['year' => 2026, 'season_name' => 'summer'], 'default');
        $seasonId = (int)$season['id'];

        $schedule = $this->seasonService->addSchedule($seasonId, [
            'title' => 'Chainsaw Man Reze Arc',
            'broadcast_day' => 'saturday',
            'broadcast_time' => '00:00',
        ], 'default');
        $scheduleId = (int)$schedule['id'];

        $entry = $this->seasonService->updateUserWatchStatus(
            userId: 42,
            scheduleId: $scheduleId,
            status: 'watching',
            progress: 3,
            score: 9,
            notes: 'Peak animation',
            tenantId: 'default'
        );

        self::assertGreaterThan(0, $entry['id']);
        self::assertSame('watching', $entry['watch_status']);

        $watchlist = $this->seasonService->getUserWatchlist(42, null, 'default');
        self::assertCount(1, $watchlist);
        self::assertSame('Chainsaw Man Reze Arc', $watchlist[0]['title']);

        $ics = $this->exportService->exportIcsCalendar($seasonId, 42, 'default');
        self::assertStringContainsString('BEGIN:VCALENDAR', $ics);
        self::assertStringContainsString('SUMMARY:Chainsaw Man Reze Arc', $ics);
        self::assertStringContainsString('END:VCALENDAR', $ics);
    }
}
