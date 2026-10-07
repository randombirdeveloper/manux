<?php

declare(strict_types=1);

namespace Tests\Integration\DirectMessage;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\DmConversation;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\TenantMembership;
use App\Domain\Entities\UserBlock;
use App\Http\Controllers\Api\V1\DmChatApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use PHPUnit\Framework\TestCase;

final class DmAuthorizationTest extends TestCase
{
    private Container $container;
    private EntityStoreInterface $em;
    private DefaultDirectMessageManager $manager;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $connection = new Connection();
        $this->em = new EntityManager($connection);
        $this->container->singleton(EntityStoreInterface::class, fn () => $this->em);

        $this->manager = new DefaultDirectMessageManager($connection, null, $this->em);
        $this->container->singleton(DirectMessageManagerInterface::class, fn () => $this->manager);
    }

    public function testNonParticipantCannotReadMessages(): void
    {
        $sendResult = $this->manager->sendMessage(101, 102, 0, 'Secret conversation between 101 and 102');
        self::assertArrayHasKey('conversation_id', $sendResult);
        $cId = (int)$sendResult['conversation_id'];
        self::assertGreaterThan(0, $cId);

        $messagesForParticipant = $this->manager->getMessages($cId, 101);
        self::assertNotEmpty($messagesForParticipant);

        $messagesForOutsider = $this->manager->getMessages($cId, 999);
        self::assertSame([], $messagesForOutsider);
    }

    public function testNonParticipantCannotMarkAsRead(): void
    {
        $sendResult = $this->manager->sendMessage(201, 202, 0, 'Unread message for 202');
        $cId = (int)$sendResult['conversation_id'];

        $outsiderRead = $this->manager->markAsRead($cId, 888);
        self::assertFalse($outsiderRead);

        $participantRead = $this->manager->markAsRead($cId, 202);
        self::assertTrue($participantRead);
    }

    public function testBlockedUserCannotSendMessage(): void
    {
        $blocker = 301;
        $blocked = 302;

        $block = new UserBlock();
        $block->blocker_id = $blocker;
        $block->blocked_id = $blocked;
        $block->created_at = date('Y-m-d H:i:s');
        $this->em->save($block);

        $resultFromBlocked = $this->manager->sendMessage($blocked, $blocker, 0, 'Trying to reach blocker');
        self::assertSame(['error' => 'plugins.direct_message.user_blocked'], $resultFromBlocked);

        $resultFromBlocker = $this->manager->sendMessage($blocker, $blocked, 0, 'Blocker reaching out');
        self::assertSame(['error' => 'plugins.direct_message.user_blocked'], $resultFromBlocker);
    }

    public function testCrossTenantAccessIsPrevented(): void
    {
        $tenant1 = 10;
        $tenant2 = 20;

        $membership1 = new TenantMembership();
        $membership1->tenant_id = $tenant1;
        $membership1->user_id = 401;
        $membership1->role_id = 1;
        $membership1->setStatus(\App\Domain\Enums\TenantMembershipStatus::ACTIVE);
        $this->em->save($membership1);

        $membership2 = new TenantMembership();
        $membership2->tenant_id = $tenant1;
        $membership2->user_id = 402;
        $membership2->role_id = 1;
        $membership2->setStatus(\App\Domain\Enums\TenantMembershipStatus::ACTIVE);
        $this->em->save($membership2);

        $membershipForeign = new TenantMembership();
        $membershipForeign->tenant_id = $tenant2;
        $membershipForeign->user_id = 403;
        $membershipForeign->role_id = 1;
        $membershipForeign->setStatus(\App\Domain\Enums\TenantMembershipStatus::ACTIVE);
        $this->em->save($membershipForeign);

        $sendCrossTenant = $this->manager->sendMessage(401, 403, 0, 'Cross tenant message', $tenant1);
        self::assertSame(['error' => 'plugins.direct_message.unauthorized'], $sendCrossTenant);

        $sendSameTenant = $this->manager->sendMessage(401, 402, 0, 'Tenant isolated chat', $tenant1);
        self::assertArrayHasKey('conversation_id', $sendSameTenant);
        $cId = (int)$sendSameTenant['conversation_id'];

        $messagesDifferentTenant = $this->manager->getMessages($cId, 401, 50, $tenant2);
        self::assertSame([], $messagesDifferentTenant);

        $messagesCorrectTenant = $this->manager->getMessages($cId, 401, 50, $tenant1);
        self::assertNotEmpty($messagesCorrectTenant);
    }

    public function testApiControllerEnforcesParticipantAuthorization(): void
    {
        $controller = new DmChatApiController($this->manager);

        $sendResult = $this->manager->sendMessage(501, 502, 0, 'API auth test message');
        $cId = (int)$sendResult['conversation_id'];

        $outsiderReq = (new Psr7Request('GET', route_path('api.v1.get.dm.messages.id', ['id' => $cId])))->withAttribute('auth_user_id', 999);
        $outsiderResp = $controller->messages($outsiderReq, $cId);
        self::assertSame(403, $outsiderResp->getStatusCode());

        $outsiderReadReq = (new Psr7Request('POST', route_path('api.v1.post.dm.read.id', ['id' => $cId])))->withAttribute('auth_user_id', 999);
        $outsiderReadResp = $controller->read($outsiderReadReq, $cId);
        self::assertSame(403, $outsiderReadResp->getStatusCode());

        $memberReq = (new Psr7Request('GET', route_path('api.v1.get.dm.messages.id', ['id' => $cId])))->withAttribute('auth_user_id', 501);
        $memberResp = $controller->messages($memberReq, $cId);
        self::assertSame(200, $memberResp->getStatusCode());
    }

    public function testApiControllerEnforcesBlockOnSend(): void
    {
        $controller = new DmChatApiController($this->manager);

        $block = new UserBlock();
        $block->blocker_id = 602;
        $block->blocked_id = 601;
        $block->created_at = date('Y-m-d H:i:s');
        $this->em->save($block);

        $req = (new Psr7Request('POST', route_path('api.v1.post.dm.send'), [], json_encode([
            'recipient_id' => 602,
            'content' => 'Hello should be blocked',
        ])))->withAttribute('auth_user_id', 601);

        $resp = $controller->send($req);
        self::assertSame(422, $resp->getStatusCode());
        $body = json_decode((string)$resp->getBody(), true);
        $expected = __('plugins.direct_message.user_blocked');
        $actual = $body['message'] ?? $body['error']['message'] ?? $body['error'][0] ?? $body['error'] ?? '';
        self::assertSame($expected, $actual);
    }

    public function testBatchedGetConversationsReturnsCorrectStructureAndCounts(): void
    {
        $res1 = $this->manager->sendMessage(701, 702, 0, 'Hi 702 from 701');
        self::assertArrayHasKey('conversation_id', $res1);

        $res2 = $this->manager->sendMessage(703, 701, 0, 'Hi 701 from 703');
        self::assertArrayHasKey('conversation_id', $res2);

        $convs = $this->manager->getConversations(701);
        self::assertCount(2, $convs);

        foreach ($convs as $conv) {
            self::assertArrayHasKey('id', $conv);
            self::assertArrayHasKey('title', $conv);
            self::assertArrayHasKey('last_message', $conv);
            self::assertArrayHasKey('updated_at', $conv);
            self::assertArrayHasKey('recipient', $conv);
            self::assertArrayHasKey('unread_count', $conv);
            self::assertIsArray($conv['recipient']);
        }

        $c2Id = (int)$res2['conversation_id'];
        $found = null;
        foreach ($convs as $c) {
            if ($c['id'] === $c2Id) {
                $found = $c;
                break;
            }
        }
        self::assertNotNull($found);
        self::assertSame(1, $found['unread_count']);
        self::assertSame('Hi 701 from 703', $found['last_message']);
    }
}
