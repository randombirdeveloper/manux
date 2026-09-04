<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Gamification\QuestService;
use App\Database\Connection;
use PDO;
use PHPUnit\Framework\TestCase;

final class QuestProgressionTest extends TestCase
{
    private Connection $connection;
    private QuestService $service;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, reputation INTEGER DEFAULT 0)');
        $pdo->exec('CREATE TABLE daily_quests (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, description TEXT, criteria_json TEXT, reward_points INTEGER, is_active INTEGER DEFAULT 1, created_at TEXT)');
        $pdo->exec('CREATE TABLE user_quest_progress (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, quest_id INTEGER, progress INTEGER DEFAULT 0, completed_at TEXT NULL, rewarded_at TEXT NULL, date TEXT)');

        $pdo->exec("INSERT INTO users (id, username, reputation) VALUES (10, 'quest_runner', 50)");
        $pdo->exec("INSERT INTO daily_quests (id, name, description, criteria_json, reward_points, is_active, created_at) VALUES (1, 'Create 2 Posts', 'Post twice', '{\"action\":\"post_created\",\"count\":2}', 25, 1, '2026-09-01 00:00:00')");

        $this->connection = new Connection($pdo);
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
