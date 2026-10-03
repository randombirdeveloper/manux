<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\SeasonHubPlugin\Controllers\SeasonHubApiController;
use App\Plugins\SeasonHubPlugin\Services\ScheduleExportService;
use App\Plugins\SeasonHubPlugin\Services\SeasonHubService;
use PHPUnit\Framework\TestCase;

final class SeasonHubApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private SeasonHubApiController $controller;
    private SeasonHubService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/132_create_season_hub_tables.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM user_anime_watchlist WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM anime_airing_schedules WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM anime_seasons WHERE tenant_id = 'default'");

        $repo = new \App\Plugins\SeasonHubPlugin\Infrastructure\Persistence\SeasonHubRepository($this->connection);
        $this->service = new SeasonHubService($repo);
        $exportService = new ScheduleExportService($repo);
        $this->controller = new SeasonHubApiController($this->service, $exportService);

    }

    public function testCurrentSeasonEndpoint(): void
    {
        $this->service->createSeason([
            'year' => 2026,
            'season_name' => 'spring',
            'title' => 'Spring 2026',
            'is_current' => 1,
        ], 'default');

        $request = (new Psr7Request('GET', '/api/v1/season-hub/current'))
            ->withAttribute('tenant_id', 'default');

        $response = $this->controller->current($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame('Spring 2026', $body['data']['title']);
    }

    public function testScheduleEndpoint(): void
    {
        $season = $this->service->createSeason([
            'year' => 2026,
            'season_name' => 'spring',
            'title' => 'Spring 2026',
            'is_current' => 1,
        ], 'default');

        $this->service->addSchedule((int)$season['id'], [
            'title' => 'Attack on Titan Final',
            'broadcast_day' => 'sunday',
        ], 'default');

        $request = (new Psr7Request('GET', '/api/v1/season-hub/schedule'))
            ->withAttribute('tenant_id', 'default')
            ->withQueryParams(['season_id' => (string)$season['id']]);

        $response = $this->controller->schedule($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertArrayHasKey('schedule', $body['data']);
        self::assertNotEmpty($body['data']['schedule']['sunday']);
    }

    public function testCalendarIcsEndpoint(): void
    {
        $season = $this->service->createSeason([
            'year' => 2026,
            'season_name' => 'spring',
            'title' => 'Spring 2026',
            'is_current' => 1,
        ], 'default');

        $this->service->addSchedule((int)$season['id'], [
            'title' => 'Bleach TYBW Part 3',
            'broadcast_day' => 'saturday',
            'broadcast_time' => '23:00',
        ], 'default');

        $request = (new Psr7Request('GET', '/api/v1/season-hub/calendar.ics'))
            ->withAttribute('tenant_id', 'default')
            ->withQueryParams(['season_id' => (string)$season['id']]);

        $response = $this->controller->calendarIcs($request);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/calendar', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('Bleach TYBW Part 3', (string)$response->getBody());
    }

    public function testWatchlistEndpoints(): void
    {
        $season = $this->service->createSeason([
            'year' => 2026,
            'season_name' => 'spring',
            'title' => 'Spring 2026',
            'is_current' => 1,
        ], 'default');

        $schedule = $this->service->addSchedule((int)$season['id'], [
            'title' => 'My Hero Academia Season 8',
            'broadcast_day' => 'saturday',
        ], 'default');

        $postRequest = (new Psr7Request('POST', '/api/v1/season-hub/watchlist'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'schedule_id' => (int)$schedule['id'],
                'status' => 'watching',
                'progress_episode' => 5,
                'score' => 8,
            ]);

        $postResponse = $this->controller->updateWatchlist($postRequest);
        self::assertSame(200, $postResponse->getStatusCode());

        $getRequest = (new Psr7Request('GET', '/api/v1/season-hub/watchlist'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default');

        $getResponse = $this->controller->getWatchlist($getRequest);
        self::assertSame(200, $getResponse->getStatusCode());

        $body = json_decode((string)$getResponse->getBody(), true);
        self::assertTrue($body['success']);
        self::assertCount(1, $body['data']['watchlist']);
        self::assertSame('My Hero Academia Season 8', $body['data']['watchlist'][0]['title']);
    }
}
