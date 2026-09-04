<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Gamification\LeaderboardQueryService;
use App\Database\Connection;
use App\Http\Controllers\Web\LeaderboardController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class LeaderboardPrivacyTest extends TestCase
{
    private Connection $connection;
    private LeaderboardQueryService $service;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, reputation INTEGER DEFAULT 0, leaderboard_opt_out INTEGER DEFAULT 0)');
        $pdo->exec("INSERT INTO users (id, username, reputation, leaderboard_opt_out) VALUES (1, 'public_star', 500, 0), (2, 'secret_pro', 1000, 1), (3, 'regular_user', 200, 0)");

        $this->connection = new Connection($pdo);
        $port = new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseLeaderboardQueryPort($this->connection);
        $this->service = new LeaderboardQueryService($port);
    }

    public function testOptOutUserIsMaskedInLeaderboard(): void
    {
        $leaderboard = $this->service->getLeaderboard('all_time', 10);

        self::assertCount(3, $leaderboard);
        self::assertSame(1, $leaderboard[0]['rank']);
        self::assertSame(1000, $leaderboard[0]['reputation']);
        self::assertTrue($leaderboard[0]['is_anonymous']);
        self::assertSame(0, $leaderboard[0]['user_id']);
        self::assertNotSame('secret_pro', $leaderboard[0]['username']);

        self::assertSame(2, $leaderboard[1]['rank']);
        self::assertSame('public_star', $leaderboard[1]['username']);
        self::assertFalse($leaderboard[1]['is_anonymous']);
    }

    public function testLeaderboardControllerRendersView(): void
    {
        $view = new class extends TemplateEngine {
            public function __construct()
            {
            }
            public function render(string $view, array $data = [], ?string $layout = null): string
            {
                return '<div>Leaderboard HTML</div>';
            }
        };

        $translator = new Translator('en');
        $controller = new LeaderboardController($this->service, $view, $translator);

        $request = new Psr7Request('GET', '/leaderboard');
        $response = $controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Leaderboard HTML', (string)$response->getBody());
    }
}
