<?php

declare(strict_types=1);

namespace Tests\Integration\DirectMessage;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\DmConversation;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\Role;
use App\Domain\Entities\SystemSetting;
use App\Domain\Entities\User;
use App\Domain\Entities\UserPrivacySetting;
use App\Http\Controllers\Api\V1\DmChatApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerUserPrivacySettingRepository;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class DirectMessageEnhancementsTest extends TestCase
{
    private Container $container;
    private EntityStoreInterface $em;
    private DefaultRealtimeStreamProvider $streamProvider;
    private DefaultDirectMessageManager $manager;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $this->em = new EntityManager($connection);
        $this->container->singleton(EntityStoreInterface::class, fn () => $this->em);

        $this->streamProvider = new DefaultRealtimeStreamProvider($this->em);
        $this->container->singleton(RealtimeStreamProviderInterface::class, fn () => $this->streamProvider);

        SettingsSchemaManager::$dbCache = null;
        $settingsRepo = new \App\Infrastructure\Persistence\EntityManagerSettingsRepository($this->em);
        $this->container->singleton(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class, fn () => $settingsRepo);
        $schemaManager = new SettingsSchemaManager($settingsRepo);
        $this->container->singleton(SettingsSchemaManager::class, fn () => $schemaManager);

        $this->manager = new DefaultDirectMessageManager($connection, $this->streamProvider, $this->em);
        $this->container->singleton(DirectMessageManagerInterface::class, fn () => $this->manager);
    }

    public function testSoftDeleteReplacesBodyAndBlocksUnauthorized(): void
    {
        $sendRes = $this->manager->sendMessage(1001, 1002, 0, 'Original message content');
        self::assertArrayHasKey('message_id', $sendRes);
        $msgId = (int)$sendRes['message_id'];
        $convId = (int)$sendRes['conversation_id'];

        $unauthorized = $this->manager->deleteMessage($msgId, 1002);
        self::assertFalse($unauthorized);

        $success = $this->manager->deleteMessage($msgId, 1001);
        self::assertTrue($success);

        $messages = $this->manager->getMessages($convId, 1001);
        self::assertCount(1, $messages);
        self::assertTrue($messages[0]['is_deleted']);
        self::assertSame((string)__('messages.dm_deleted'), $messages[0]['body']);
    }

    public function testTypingAndConversationStatus(): void
    {
        $sendRes = $this->manager->sendMessage(2001, 2002, 0, 'Hi there');
        $convId = (int)$sendRes['conversation_id'];

        $statusBefore = $this->manager->getConversationStatus($convId, 2002);
        self::assertFalse($statusBefore['is_typing']);

        $this->manager->setTyping($convId, 2001, true);
        $statusWhileTyping = $this->manager->getConversationStatus($convId, 2002);
        self::assertTrue($statusWhileTyping['is_typing']);
        self::assertSame(2001, $statusWhileTyping['typing_user_id']);

        $this->manager->setTyping($convId, 2001, false);
        $statusAfter = $this->manager->getConversationStatus($convId, 2002);
        self::assertFalse($statusAfter['is_typing']);
    }

    public function testMarkSeenAndDoubleCheckStatus(): void
    {
        $sendRes = $this->manager->sendMessage(3001, 3002, 0, 'Status tracking test');
        $convId = (int)$sendRes['conversation_id'];
        $msgId = (int)$sendRes['message_id'];

        $messagesInitial = $this->manager->getMessages($convId, 3001);
        self::assertSame('delivered', $messagesInitial[0]['status']);
        self::assertFalse($messagesInitial[0]['is_read']);

        $seenSuccess = $this->manager->markSeen($convId, 3002, $msgId);
        self::assertTrue($seenSuccess);

        $messagesAfter = $this->manager->getMessages($convId, 3001);
        self::assertSame('read', $messagesAfter[0]['status']);
        self::assertTrue($messagesAfter[0]['is_read']);

        $status = $this->manager->getConversationStatus($convId, 3001);
        self::assertSame($msgId, $status['other_last_seen_message_id']);
    }

    public function testRoleBasedLimitsEnforced(): void
    {
        $role = new Role();
        $role->name = 'Limited Role';
        $role->slug = 'limited-role';
        $role->max_dm_messages = 2;
        $role->max_dm_conversations = 1;
        $this->em->save($role);
        $roleId = (int)$role->id;

        $userA = new User();
        $userA->username = 'limita';
        $userA->email = 'limita@example.com';
        $userA->role_id = $roleId;
        $this->em->save($userA);
        $uAId = (int)$userA->id;

        $res1 = $this->manager->sendMessage($uAId, 4002, 0, 'First message');
        self::assertArrayHasKey('conversation_id', $res1);
        $conv1 = (int)$res1['conversation_id'];

        $res2 = $this->manager->sendMessage($uAId, 4003, 0, 'New conv attempt');
        self::assertSame(['error' => 'messages.dm_limit_conversations_exceeded'], $res2);

        $res3 = $this->manager->sendMessage($uAId, 4002, $conv1, 'Second message');
        self::assertArrayHasKey('message_id', $res3);

        $res4 = $this->manager->sendMessage($uAId, 4002, $conv1, 'Third message exceeds');
        self::assertSame(['error' => 'messages.dm_limit_messages_exceeded'], $res4);
    }

    public function testAdminDefaultPrivacyFallbackWhenNobody(): void
    {
        $schemaManager = $this->container->get(SettingsSchemaManager::class);
        $schemaManager->updateSetting('dm_default_privacy', 'nobody');

        $repo = new EntityManagerUserPrivacySettingRepository($this->em);
        $privacy = $repo->getByUserId(5002);
        self::assertSame('nobody', $privacy->dm_privacy);

        $this->container->singleton(\App\Domain\Repositories\UserPrivacySettingRepositoryInterface::class, fn () => $repo);

        $sendResult = $this->manager->sendMessage(5001, 5002, 0, 'Blocked by default privacy');
        self::assertSame(['error' => 'messages.dm_privacy_blocked'], $sendResult);
    }

    public function testApiControllerEnhancedEndpoints(): void
    {
        $controller = new DmChatApiController($this->manager);

        $sendRes = $this->manager->sendMessage(6001, 6002, 0, 'API endpoint test');
        $cId = (int)$sendRes['conversation_id'];
        $msgId = (int)$sendRes['message_id'];

        $typingReq = (new Psr7Request('POST', "/api/v1/dm/typing/{$cId}", [], json_encode(['is_typing' => true])))->withAttribute('auth_user_id', 6001);
        $typingResp = $controller->typing($typingReq, $cId);
        self::assertSame(200, $typingResp->getStatusCode());

        $statusReq = (new Psr7Request('GET', "/api/v1/dm/status/{$cId}"))->withAttribute('auth_user_id', 6002);
        $statusResp = $controller->status($statusReq, $cId);
        self::assertSame(200, $statusResp->getStatusCode());
        $statusData = json_decode((string)$statusResp->getBody(), true);
        self::assertTrue($statusData['data']['is_typing']);

        $seenReq = (new Psr7Request('POST', "/api/v1/dm/seen/{$cId}", [], json_encode(['last_seen_message_id' => $msgId])))->withAttribute('auth_user_id', 6002);
        $seenResp = $controller->seen($seenReq, $cId);
        self::assertSame(200, $seenResp->getStatusCode());

        $delReq = (new Psr7Request('POST', "/api/v1/dm/delete/{$msgId}"))->withAttribute('auth_user_id', 6001);
        $delResp = $controller->delete($delReq, $msgId);
        self::assertSame(200, $delResp->getStatusCode());
    }

    protected function tearDown(): void
    {
        $schemaManager = $this->container->has(SettingsSchemaManager::class) ? $this->container->get(SettingsSchemaManager::class) : new SettingsSchemaManager();
        $schemaManager->updateSetting('dm_default_privacy', 'everyone');
        SettingsSchemaManager::$dbCache = null;
        Container::setInstance(null);
        parent::tearDown();
    }
}
