<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseCommunityRepository;
use App\Services\CommunityService;
use PHPUnit\Framework\TestCase;

final class CommunityServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private CommunityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/138_create_sub_communities_tables.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM faction_reputation_logs WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM community_memberships WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM sub_communities WHERE tenant_id = 'default'");

        $repo = new DatabaseCommunityRepository($this->connection);
        $this->service = new CommunityService($repo);
    }

    public function testCreateCommunityAndAddLeader(): void
    {
        $comm = $this->service->createCommunity(1, [
            'name' => 'Straw Hat Pirates',
            'slug' => 'straw-hat-pirates',
            'description' => 'A pirate crew from the East Blue.',
            'faction_type' => 'pirates',
        ], 'default');

        self::assertGreaterThan(0, $comm['id']);
        self::assertSame('Straw Hat Pirates', $comm['name']);
        self::assertSame('straw-hat-pirates', $comm['slug']);
        self::assertSame(1, $comm['member_count']);

        $memberships = $this->service->getUserMemberships(1, 'default');
        self::assertCount(1, $memberships);
        self::assertSame('leader', $memberships[0]['role']);
    }

    public function testJoinAndLeaveCommunity(): void
    {
        $comm = $this->service->createCommunity(1, [
            'name' => 'Survey Corps',
            'slug' => 'survey-corps',
            'faction_type' => 'military',
        ], 'default');
        $commId = (int)$comm['id'];

        $joined = $this->service->joinCommunity(2, $commId, 'default');
        self::assertTrue($joined);

        $updated = $this->service->getCommunity($commId, 'default');
        self::assertSame(2, (int)$updated['member_count']);

        $left = $this->service->leaveCommunity(2, $commId, 'default');
        self::assertTrue($left);

        $afterLeave = $this->service->getCommunity($commId, 'default');
        self::assertSame(1, (int)$afterLeave['member_count']);
    }

    public function testAwardReputationAndLeaderboard(): void
    {
        $commA = $this->service->createCommunity(1, ['name' => 'Guild Fairy Tail', 'slug' => 'fairy-tail', 'faction_type' => 'guild'], 'default');
        $commB = $this->service->createCommunity(2, ['name' => 'Guild Sabertooth', 'slug' => 'sabertooth', 'faction_type' => 'guild'], 'default');

        $this->service->awardReputation((int)$commA['id'], 1, 150, 'Completed S-Class Quest', 'default');
        $this->service->awardReputation((int)$commB['id'], 2, 80, 'Won tournament round', 'default');

        $leaderboard = $this->service->getLeaderboard('guild', 'default', 10);
        self::assertCount(2, $leaderboard);
        self::assertSame('Guild Fairy Tail', $leaderboard[0]['name']);
        self::assertSame(150, (int)$leaderboard[0]['reputation_points']);
        self::assertSame('Guild Sabertooth', $leaderboard[1]['name']);
        self::assertSame(80, (int)$leaderboard[1]['reputation_points']);
    }
}
