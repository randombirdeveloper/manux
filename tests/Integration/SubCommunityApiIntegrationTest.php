<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Controllers\Api\V1\SubCommunityApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseCommunityRepository;
use App\Services\CommunityService;
use PHPUnit\Framework\TestCase;

final class SubCommunityApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private SubCommunityApiController $controller;
    private CommunityService $service;

    private \Tests\Support\TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lifecycle = new \Tests\Support\TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = \App\Core\Container::getInstance() ?? new \App\Core\Container();
        \App\Core\Container::setInstance($container);

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/138_create_sub_communities_tables.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM faction_reputation_logs WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM community_memberships WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM sub_communities WHERE tenant_id = 'default'");

        $repo = new DatabaseCommunityRepository($this->connection);
        $this->service = new CommunityService($repo);
        $this->controller = new SubCommunityApiController($this->service);
    }

    public function testCreateAndShowCommunity(): void
    {
        $createReq = (new Psr7Request('POST', '/api/v1/communities'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'name' => 'Akatsuki',
                'slug' => 'akatsuki',
                'description' => 'Secret ninja clan',
                'faction_type' => 'clan',
            ]);

        $createRes = $this->controller->create($createReq);
        self::assertSame(200, $createRes->getStatusCode());
        $createBody = json_decode((string)$createRes->getBody(), true);
        self::assertTrue($createBody['success']);
        $commId = (int)$createBody['data']['community']['id'];

        $showReq = (new Psr7Request('GET', '/api/v1/communities/' . $commId))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $commId);

        $showRes = $this->controller->show($showReq);
        self::assertSame(200, $showRes->getStatusCode());
        $showBody = json_decode((string)$showRes->getBody(), true);
        self::assertSame('Akatsuki', $showBody['data']['community']['name']);
    }

    public function testJoinLeaveAndReputation(): void
    {
        $em = new \App\Database\EntityManager($this->connection);
        $memberRole = $em->findOneBy(\App\Domain\Entities\Role::class, ['code' => 'member'])
            ?? $em->findOneBy(\App\Domain\Entities\Role::class, ['slug' => 'member']);
        $memberRoleId = (int)($memberRole?->id ?? 4);

        $testMember = $em->findOneBy(\App\Domain\Entities\User::class, ['username' => 'subcomm_member']);
        if ($testMember === null) {
            $testMember = new \App\Domain\Entities\User();
            $testMember->username = 'subcomm_member';
            $testMember->email = 'subcomm_member@forum.local';
            $testMember->password_hash = password_hash('secret123', PASSWORD_ARGON2ID);
            $testMember->role_id = $memberRoleId;
            $em->persist($testMember);
            $em->flush();
        } else {
            $testMember->role_id = $memberRoleId;
            $em->persist($testMember);
            $em->flush();
        }
        $memberId = (int)$testMember->id;

        $comm = $this->service->createCommunity(1, [
            'name' => 'Gotei 13',
            'slug' => 'gotei-13',
            'faction_type' => 'shinigami',
        ], 'default');
        $commId = (int)$comm['id'];

        $joinReq = (new Psr7Request('POST', '/api/v1/communities/' . $commId . '/join'))
            ->withAttribute('auth_user_id', $memberId)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $commId);

        $joinRes = $this->controller->join($joinReq);
        self::assertSame(200, $joinRes->getStatusCode());

        $unauthorizedRepReq = (new Psr7Request('POST', '/api/v1/communities/' . $commId . '/reputation'))
            ->withAttribute('auth_user_id', $memberId)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $commId)
            ->withParsedBody([
                'user_id' => $memberId,
                'points' => 50,
                'reason' => 'Self award',
            ]);
        $unauthorizedRes = $this->controller->awardReputation($unauthorizedRepReq);
        self::assertSame(403, $unauthorizedRes->getStatusCode());

        $repReq = (new Psr7Request('POST', '/api/v1/communities/' . $commId . '/reputation'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $commId)
            ->withParsedBody([
                'user_id' => $memberId,
                'points' => 50,
                'reason' => 'Defeated hollow',
            ]);

        $repRes = $this->controller->awardReputation($repReq);
        self::assertSame(200, $repRes->getStatusCode());

        $leaderboardReq = (new Psr7Request('GET', '/api/v1/communities/leaderboard'))
            ->withAttribute('tenant_id', 'default');

        $leaderboardRes = $this->controller->leaderboard($leaderboardReq);
        self::assertSame(200, $leaderboardRes->getStatusCode());
        $lbBody = json_decode((string)$leaderboardRes->getBody(), true);
        self::assertCount(1, $lbBody['data']['leaderboard']);
        self::assertSame(50, (int)$lbBody['data']['leaderboard'][0]['reputation_points']);

        $leaveReq = (new Psr7Request('POST', '/api/v1/communities/' . $commId . '/leave'))
            ->withAttribute('auth_user_id', $memberId)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $commId);

        $leaveRes = $this->controller->leave($leaveReq);
        self::assertSame(200, $leaveRes->getStatusCode());
    }
}
