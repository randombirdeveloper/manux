<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Engagement\Application\Service\QuestService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use PHPUnit\Framework\TestCase;

final class QuestProgressionTest extends TestCase
{
    private Connection $connection;
    private QuestService $service;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $em = new EntityManager($this->connection);

        $now = '2026-09-01 00:00:00';
        $em->tableUpsert('users', ['id' => 10, 'username' => 'quest_runner', 'email' => 'quest@example.com', 'password_hash' => 'hash', 'reputation' => 50, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('daily_quests', ['id' => 1, 'name' => 'Create 2 Posts', 'description' => 'Post twice', 'criteria_json' => '{"action":"post_created","count":2}', 'reward_points' => 25, 'is_active' => 1, 'created_at' => $now], ['id']);

        $this->service = new QuestService(new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseQuestRepository($this->connection));
    }

    public function testRecordProgressIncrementsAndCompletesQuest(): void
    {
        $this->service->recordProgress(10, 'post_created', 1);
        $quests1 = $this->service->getUserQuests(10);
        self::assertCount(1, $quests1);
        self::assertSame(1, (int)$quests1[0]['progress']);
        self::assertSame(0, (int)$quests1[0]['is_completed']);

        $this->service->recordProgress(10, 'post_created', 1);
        $quests2 = $this->service->getUserQuests(10);
        self::assertSame(2, (int)$quests2[0]['progress']);
        self::assertSame(1, (int)$quests2[0]['is_completed']);
    }

    public function testClaimRewardAwardsPointsAndPreventsDoubleClaim(): void
    {
        $this->service->recordProgress(10, 'post_created', 2);

        $reward = $this->service->claimReward(10, 1);
        self::assertSame(25, $reward);

        $pdo = $this->connection->getPdo();
        $userRep = (int)$pdo->query('SELECT reputation FROM users WHERE id = 10')->fetchColumn();
        self::assertSame(75, $userRep);

        $doubleClaim = $this->service->claimReward(10, 1);
        self::assertSame(0, $doubleClaim);
    }
}
