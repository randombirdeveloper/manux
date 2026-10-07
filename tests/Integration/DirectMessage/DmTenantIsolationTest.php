<?php

declare(strict_types=1);

namespace Tests\Integration\DirectMessage;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\TenantMembership;
use App\Http\Controllers\Api\V1\DmChatApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use PHPUnit\Framework\TestCase;

final class DmTenantIsolationTest extends TestCase
{
    private Container $container;
    private EntityStoreInterface $em;
    private DefaultDirectMessageManager $manager;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $this->em = new EntityManager($connection);
        $this->container->singleton(EntityStoreInterface::class, fn () => $this->em);

        $this->manager = new DefaultDirectMessageManager($connection, null, $this->em);
        $this->container->singleton(DirectMessageManagerInterface::class, fn () => $this->manager);
    }

    public function testUsersCanHaveSeparateConversationsPerTenant(): void
    {
        $tenant1 = 801;
        $tenant2 = 802;
        $userA = 811;
        $userB = 812;

        $this->createMembership($tenant1, $userA);
        $this->createMembership($tenant1, $userB);
        $this->createMembership($tenant2, $userA);
        $this->createMembership($tenant2, $userB);

        $sendResultTenant1 = $this->manager->sendMessage($userA, $userB, 0, 'Hello in Community 1', $tenant1);
        self::assertArrayHasKey('conversation_id', $sendResultTenant1);
        $cId1 = (int)$sendResultTenant1['conversation_id'];
        self::assertGreaterThan(0, $cId1);

        $sendResultTenant2 = $this->manager->sendMessage($userA, $userB, 0, 'Hello in Community 2', $tenant2);
        self::assertArrayHasKey('conversation_id', $sendResultTenant2);
        $cId2 = (int)$sendResultTenant2['conversation_id'];
        self::assertGreaterThan(0, $cId2);

        self::assertNotSame($cId1, $cId2);

        $messagesCrossTenant = $this->manager->getMessages($cId1, $userA, 50, $tenant2);
        self::assertSame([], $messagesCrossTenant);

        $messagesSameTenant = $this->manager->getMessages($cId1, $userA, 50, $tenant1);
        self::assertCount(1, $messagesSameTenant);

        $sendReuseTenant1 = $this->manager->sendMessage($userA, $userB, 0, 'Follow up in Community 1', $tenant1);
        self::assertSame($cId1, (int)$sendReuseTenant1['conversation_id']);

        $sendReuseTenant2 = $this->manager->sendMessage($userB, $userA, 0, 'Follow up in Community 2', $tenant2);
        self::assertSame($cId2, (int)$sendReuseTenant2['conversation_id']);
    }

    public function testGlobalContextDoesNotReuseTenantSpecificConversation(): void
    {
        $tenant = 803;
        $userA = 813;
        $userB = 814;

        $this->createMembership($tenant, $userA);
        $this->createMembership($tenant, $userB);

        $tenantSend = $this->manager->sendMessage($userA, $userB, 0, 'Tenant Message', $tenant);
        $tenantCid = (int)$tenantSend['conversation_id'];

        $globalSend = $this->manager->sendMessage($userA, $userB, 0, 'Global Message', 0);
        $globalCid = (int)$globalSend['conversation_id'];

        self::assertNotSame($tenantCid, $globalCid);

        $globalMessagesFromTenantContext = $this->manager->getMessages($globalCid, $userA, 50, $tenant);
        self::assertSame([], $globalMessagesFromTenantContext);

        $tenantMessagesFromGlobalContext = $this->manager->getMessages($tenantCid, $userA, 50, 0);
        self::assertSame([], $tenantMessagesFromGlobalContext);
    }

    public function testIsTenantAllowedDefensiveChecks(): void
    {
        $tenant = 804;
        $userA = 815;
        $userB = 816;

        $this->createMembership($tenant, $userA);
        $this->createMembership($tenant, $userB);

        $send = $this->manager->sendMessage($userA, $userB, 0, 'Testing Defensive Checks', $tenant);
        $cId = (int)$send['conversation_id'];

        self::assertFalse($this->manager->isTenantAllowed(0, $tenant));
        self::assertFalse($this->manager->isTenantAllowed(0, 0));
        self::assertFalse($this->manager->isTenantAllowed($cId, 0));
        self::assertFalse($this->manager->isTenantAllowed($cId, 9999));
        self::assertTrue($this->manager->isTenantAllowed($cId, $tenant));

        $globalSend = $this->manager->sendMessage($userA, $userB, 0, 'Testing Global Checks', 0);
        $globalCid = (int)$globalSend['conversation_id'];

        self::assertTrue($this->manager->isTenantAllowed($globalCid, 0));
        self::assertFalse($this->manager->isTenantAllowed($globalCid, $tenant));
    }

    public function testGetConversationsFiltersStrictlyByTenant(): void
    {
        $tenant1 = 805;
        $tenant2 = 806;
        $userA = 817;
        $userB = 818;
        $userC = 819;

        $this->createMembership($tenant1, $userA);
        $this->createMembership($tenant1, $userB);
        $this->createMembership($tenant2, $userA);
        $this->createMembership($tenant2, $userC);

        $this->manager->sendMessage($userA, $userB, 0, 'T1 conversation', $tenant1);
        $this->manager->sendMessage($userA, $userC, 0, 'T2 conversation', $tenant2);

        $convsTenant1 = $this->manager->getConversations($userA, 20, $tenant1);
        self::assertCount(1, $convsTenant1);

        $convsTenant2 = $this->manager->getConversations($userA, 20, $tenant2);
        self::assertCount(1, $convsTenant2);

        self::assertNotSame($convsTenant1[0]['id'], $convsTenant2[0]['id']);

        $convsGlobal = $this->manager->getConversations($userA, 20, 0);
        self::assertCount(0, $convsGlobal);
    }

    public function testApiControllerEnforcesTenantIsolation(): void
    {
        $controller = new DmChatApiController($this->manager);
        $tenant1 = 807;
        $tenant2 = 808;
        $userA = 820;
        $userB = 821;

        $this->createMembership($tenant1, $userA);
        $this->createMembership($tenant1, $userB);

        $sendResult = $this->manager->sendMessage($userA, $userB, 0, 'Tenant isolated chat message', $tenant1);
        self::assertArrayHasKey('conversation_id', $sendResult);
        $cId = (int)$sendResult['conversation_id'];

        $wrongTenantReq = (new Psr7Request('GET', route_path('api.v1.get.dm.messages.id', ['id' => $cId])))
            ->withAttribute('auth_user_id', $userA)
            ->withAttribute('tenant_id', $tenant2);

        $wrongTenantResp = $controller->messages($wrongTenantReq, $cId);
        self::assertSame(403, $wrongTenantResp->getStatusCode());

        $correctTenantReq = (new Psr7Request('GET', route_path('api.v1.get.dm.messages.id', ['id' => $cId])))
            ->withAttribute('auth_user_id', $userA)
            ->withAttribute('tenant_id', $tenant1);

        $correctTenantResp = $controller->messages($correctTenantReq, $cId);
        self::assertSame(200, $correctTenantResp->getStatusCode());
        $correctPayload = json_decode((string)$correctTenantResp->getBody(), true);
        self::assertNotEmpty($correctPayload['data']['messages'] ?? []);
    }

    private function createMembership(int $tenantId, int $userId): void
    {
        $membership = new TenantMembership();
        $membership->tenant_id = $tenantId;
        $membership->user_id = $userId;
        $membership->role_id = 1;
        $membership->setStatus(\App\Domain\Enums\TenantMembershipStatus::ACTIVE);
        $this->em->save($membership);
    }
}
