<?php

declare(strict_types=1);

namespace Tests\Integration\SocialSystem;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Http\Controllers\Api\V1\DmChatApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerUserFriendshipRepository;
use App\Infrastructure\Persistence\EntityManagerUserPrivacySettingRepository;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use PHPUnit\Framework\TestCase;

final class DmPrivacyEnforcementTest extends TestCase
{
    private Container $container;
    private Connection $connection;
    private EntityManager $em;
    private DefaultDirectMessageManager $manager;
    private DmChatApiController $controller;
    private EntityManagerUserPrivacySettingRepository $privacyRepo;
    private EntityManagerUserFriendshipRepository $friendshipRepo;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $this->container->singleton(EntityStoreInterface::class, fn () => $this->em);

        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->privacyRepo = new EntityManagerUserPrivacySettingRepository($this->em);
        $this->friendshipRepo = new EntityManagerUserFriendshipRepository($this->em);
        $this->container->singleton(UserPrivacySettingRepositoryInterface::class, fn () => $this->privacyRepo);
        $this->container->singleton(UserFriendshipRepositoryInterface::class, fn () => $this->friendshipRepo);
        $this->container->singleton(EntityManagerUserPrivacySettingRepository::class, fn () => $this->privacyRepo);
        $this->container->singleton(EntityManagerUserFriendshipRepository::class, fn () => $this->friendshipRepo);

        $this->manager = new DefaultDirectMessageManager($this->connection, null, $this->em);
        $this->container->singleton(DirectMessageManagerInterface::class, fn () => $this->manager);

        $this->controller = new DmChatApiController($this->manager);

        $this->seedUsers();
    }

    private function seedUsers(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES
            (10, 'sender', 'sender@example.com', 'h1', 1, datetime('now'), datetime('now')),
            (20, 'recipient', 'recipient@example.com', 'h2', 1, datetime('now'), datetime('now'))");
    }

    public function testSendDmAllowedWhenPrivacyEveryone(): void
    {
        $privacy = $this->privacyRepo->getByUserId(20);
        $privacy->dm_privacy = UserPrivacySetting::PRIVACY_EVERYONE;
        $this->privacyRepo->upsert($privacy);

        $req = (new Psr7Request('POST', route_path('api.v1.post.dm.send'), [], json_encode([
            'recipient_id' => 20,
            'content' => 'Hello everyone privacy',
        ])))->withAttribute('auth_user_id', 10);

        $res = $this->controller->send($req);
        $this->assertSame(201, $res->getStatusCode());
    }

    public function testSendDmBlockedWhenPrivacyNobody(): void
    {
        $privacy = $this->privacyRepo->getByUserId(20);
        $privacy->dm_privacy = UserPrivacySetting::PRIVACY_NOBODY;
        $this->privacyRepo->upsert($privacy);

        $req = (new Psr7Request('POST', route_path('api.v1.post.dm.send'), [], json_encode([
            'recipient_id' => 20,
            'content' => 'Trying to message private user',
        ])))->withAttribute('auth_user_id', 10);

        $res = $this->controller->send($req);
        $this->assertSame(403, $res->getStatusCode());
    }

    public function testSendDmBlockedWhenPrivacyFriendsAndNotFriends(): void
    {
        $privacy = $this->privacyRepo->getByUserId(20);
        $privacy->dm_privacy = UserPrivacySetting::PRIVACY_FRIENDS;
        $this->privacyRepo->upsert($privacy);

        $req = (new Psr7Request('POST', route_path('api.v1.post.dm.send'), [], json_encode([
            'recipient_id' => 20,
            'content' => 'Not a friend yet',
        ])))->withAttribute('auth_user_id', 10);

        $res = $this->controller->send($req);
        $this->assertSame(403, $res->getStatusCode());
    }

    public function testSendDmAllowedWhenPrivacyFriendsAndAreFriends(): void
    {
        $privacy = $this->privacyRepo->getByUserId(20);
        $privacy->dm_privacy = UserPrivacySetting::PRIVACY_FRIENDS;
        $this->privacyRepo->upsert($privacy);

        $friendship = $this->friendshipRepo->sendRequest(10, 20);
        $this->friendshipRepo->acceptRequest((int)$friendship->id, 20);

        $req = (new Psr7Request('POST', route_path('api.v1.post.dm.send'), [], json_encode([
            'recipient_id' => 20,
            'content' => 'Hello my friend',
        ])))->withAttribute('auth_user_id', 10);

        $res = $this->controller->send($req);
        $this->assertSame(201, $res->getStatusCode());
    }

    protected function tearDown(): void
    {
        \App\Settings\SettingsSchemaManager::$dbCache = null;
        \App\Core\Container::setInstance(null);
        parent::tearDown();
    }
}
