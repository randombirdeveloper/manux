<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\SubCommunityApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseCommunityRepository;
use App\Services\CommunityService;
use PHPUnit\Framework\TestCase;

final class SubCommunityRoleHierarchyTest extends TestCase
{
    private EntityManager $em;
    private CommunityService $service;
    private SubCommunityApiController $controller;
    private User $leader;
    private User $member;
    private User $stranger;
    private int $communityId;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $repo = new DatabaseCommunityRepository($conn);
        $this->service = new CommunityService($repo);
        $this->controller = new SubCommunityApiController($this->service);

        $this->leader = new User(['username' => 'leader_user', 'email' => 'leader@example.com', 'password_hash' => 'hash']);
        $this->em->save($this->leader);

        $this->member = new User(['username' => 'member_user', 'email' => 'member@example.com', 'password_hash' => 'hash']);
        $this->em->save($this->member);

        $this->stranger = new User(['username' => 'stranger_user', 'email' => 'stranger@example.com', 'password_hash' => 'hash']);
        $this->em->save($this->stranger);

        $comm = $this->service->createCommunity((int)$this->leader->id, [
            'name' => 'Elite Squad',
            'slug' => 'elite-squad',
        ]);
        $this->communityId = (int)$comm['id'];

        $this->service->joinCommunity((int)$this->member->id, $this->communityId);
    }

    public function testLeaderCanPromoteMemberToModerator(): void
    {
        $req = (new Psr7Request('POST', "/api/v1/communities/{$this->communityId}/role", [], json_encode([
            'user_id' => $this->member->id,
            'role' => 'moderator',
        ])))
            ->withAttribute('auth_user_id', (int)$this->leader->id)
            ->withAttribute('id', $this->communityId)
            ->withAttribute('target_user_id', (int)$this->member->id);

        $resp = $this->controller->updateRole($req);
        $this->assertSame(200, $resp->getStatusCode());

        $memberships = $this->service->getUserMemberships((int)$this->member->id);
        $this->assertNotEmpty($memberships);
        $this->assertSame('moderator', $memberships[0]['role']);
    }

    public function testNonLeaderCannotChangeRoles(): void
    {
        $req = (new Psr7Request('POST', "/api/v1/communities/{$this->communityId}/role", [], json_encode([
            'user_id' => $this->member->id,
            'role' => 'moderator',
        ])))
            ->withAttribute('auth_user_id', (int)$this->stranger->id)
            ->withAttribute('id', $this->communityId)
            ->withAttribute('target_user_id', (int)$this->member->id);

        $resp = $this->controller->updateRole($req);
        $this->assertSame(403, $resp->getStatusCode());
    }

    public function testInvalidRoleReturnsValidationError(): void
    {
        $req = (new Psr7Request('POST', "/api/v1/communities/{$this->communityId}/role", [], json_encode([
            'user_id' => $this->member->id,
            'role' => 'super_god_admin',
        ])))
            ->withAttribute('auth_user_id', (int)$this->leader->id)
            ->withAttribute('id', $this->communityId)
            ->withAttribute('target_user_id', (int)$this->member->id);

        $resp = $this->controller->updateRole($req);
        $this->assertSame(422, $resp->getStatusCode());
    }
}
