<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Moderation\Services\AppealService;
use PHPUnit\Framework\TestCase;

final class AppealServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private AppealService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/136_create_moderation_appeals_table.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM moderation_appeals WHERE tenant_id = 'default'");

        $repo = new \App\Infrastructure\Persistence\DatabaseModerationRepository($this->connection);
        $this->service = new AppealService($repo);

    }

    public function testCreateAppealAndRetrieveUserAppeals(): void
    {
        $appeal = $this->service->createAppeal(1, 'post', 101, 'My comment was a spoiler tagged discussion', 12, 'default');

        self::assertGreaterThan(0, $appeal['id']);
        self::assertSame('post', $appeal['target_type']);
        self::assertSame(101, $appeal['target_id']);
        self::assertSame('pending', $appeal['status']);

        $userAppeals = $this->service->getUserAppeals(1, 'default');
        self::assertCount(1, $userAppeals);
        self::assertSame(101, (int)$userAppeals[0]['target_id']);
    }

    public function testReviewAppealDecision(): void
    {
        $appeal = $this->service->createAppeal(2, 'post', 202, 'Unfair warning given', null, 'default');
        $appealId = (int)$appeal['id'];

        $pending = $this->service->getPendingAppeals('default');
        self::assertCount(1, $pending);

        $reviewed = $this->service->reviewAppeal($appealId, 'approved', 'Overturned false positive', 99, 'default');
        self::assertTrue($reviewed);

        $afterReview = $this->service->getPendingAppeals('default');
        self::assertEmpty($afterReview);
    }
}
