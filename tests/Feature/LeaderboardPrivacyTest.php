<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Engagement\Application\Service\LeaderboardQueryService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Web\LeaderboardController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class LeaderboardPrivacyTest extends TestCase
{
    private Connection $connection;
    private LeaderboardQueryService $service;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $em = new EntityManager($this->connection);

        $now = '2026-09-01 12:00:00';
        $em->tableUpsert('users', ['id' => 1, 'username' => 'public_star', 'email' => 'star@example.com', 'password_hash' => 'hash', 'reputation' => 500, 'leaderboard_opt_out' => 0, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('users', ['id' => 2, 'username' => 'secret_pro', 'email' => 'secret@example.com', 'password_hash' => 'hash', 'reputation' => 1000, 'leaderboard_opt_out' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('users', ['id' => 3, 'username' => 'regular_user', 'email' => 'reg@example.com', 'password_hash' => 'hash', 'reputation' => 200, 'leaderboard_opt_out' => 0, 'created_at' => $now, 'updated_at' => $now], ['id']);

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
        $view = new class () extends TemplateEngine {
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

        $request = new Psr7Request('GET', route_path('leaderboard.index'));
        $response = $controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Leaderboard HTML', (string)$response->getBody());
    }
}
