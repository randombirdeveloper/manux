<?php

declare(strict_types=1);

namespace Tests\Integration\SocialSystem;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Domain\Entities\UserFriendship;
use App\Domain\Entities\UserPrivacySetting;
use App\Infrastructure\Persistence\EntityManagerProfileVisitorRepository;
use App\Infrastructure\Persistence\EntityManagerUserFollowRepository;
use App\Infrastructure\Persistence\EntityManagerUserFriendshipRepository;
use App\Infrastructure\Persistence\EntityManagerUserPrivacySettingRepository;
use PHPUnit\Framework\TestCase;

final class PdoSocialRepositoriesTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private EntityManagerUserFollowRepository $followRepo;
    private EntityManagerUserFriendshipRepository $friendRepo;
    private EntityManagerProfileVisitorRepository $visitorRepo;
    private EntityManagerUserPrivacySettingRepository $privacyRepo;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->followRepo = new EntityManagerUserFollowRepository($this->em);
        $this->friendRepo = new EntityManagerUserFriendshipRepository($this->em);
        $this->visitorRepo = new EntityManagerProfileVisitorRepository($this->em);
        $this->privacyRepo = new EntityManagerUserPrivacySettingRepository($this->em);

        $this->seedTestUsers();
    }

    private function seedTestUsers(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES
            (1, 'alice', 'alice@example.com', 'hash1', 1, datetime('now'), datetime('now')),
            (2, 'bob', 'bob@example.com', 'hash2', 1, datetime('now'), datetime('now')),
            (3, 'charlie', 'charlie@example.com', 'hash3', 1, datetime('now'), datetime('now')),
            (4, 'david', 'david@example.com', 'hash4', 1, datetime('now'), datetime('now'))");
    }

    public function testFollowAndUnfollowFlow(): void
    {
        $this->assertFalse($this->followRepo->isFollowing(1, 2));
        $this->assertSame(0, $this->followRepo->getFollowerCount(2));
        $this->assertSame(0, $this->followRepo->getFollowingCount(1));

        $followResult = $this->followRepo->follow(1, 2);
        $this->assertTrue($followResult);

        $this->assertTrue($this->followRepo->isFollowing(1, 2));
        $this->assertSame(1, $this->followRepo->getFollowerCount(2));
        $this->assertSame(1, $this->followRepo->getFollowingCount(1));

        $this->followRepo->follow(3, 2);
        $this->assertSame(2, $this->followRepo->getFollowerCount(2));

        $followers = $this->followRepo->getFollowers(2);
        $this->assertCount(2, $followers);
        $this->assertSame('alice', $followers[1]['username'] ?? $followers[0]['username']);

        $following = $this->followRepo->getFollowing(1);
        $this->assertCount(1, $following);
        $this->assertSame('bob', $following[0]['username']);

        $unfollowed = $this->followRepo->unfollow(1, 2);
        $this->assertTrue($unfollowed);
        $this->assertFalse($this->followRepo->isFollowing(1, 2));
        $this->assertSame(1, $this->followRepo->getFollowerCount(2));
    }

    public function testFriendshipFlowAndResendAfterRejection(): void
    {
        $this->assertFalse($this->friendRepo->areFriends(1, 2));
        $this->assertNull($this->friendRepo->getFriendshipStatus(1, 2));

        $req = $this->friendRepo->sendRequest(1, 2);
        $this->assertSame(UserFriendship::STATUS_PENDING, $req->status);
        $this->assertSame(1, $req->requester_id);
        $this->assertSame(2, $req->addressee_id);

        $pendingForBob = $this->friendRepo->getPendingRequests(2);
        $this->assertCount(1, $pendingForBob);
        $this->assertSame(1, (int)$pendingForBob[0]['user_id']);
        $this->assertSame('alice', $pendingForBob[0]['username']);

        $rejected = $this->friendRepo->rejectRequest((int)$req->id, 2);
        $this->assertNotNull($rejected);
        $this->assertSame(UserFriendship::STATUS_REJECTED, $rejected->status);
        $this->assertFalse($this->friendRepo->areFriends(1, 2));

        $pendingAfterReject = $this->friendRepo->getPendingRequests(2);
        $this->assertCount(0, $pendingAfterReject);

        $resend = $this->friendRepo->sendRequest(1, 2);
        $this->assertSame(UserFriendship::STATUS_PENDING, $resend->status);
        $this->assertSame((int)$req->id, (int)$resend->id);

        $accepted = $this->friendRepo->acceptRequest((int)$resend->id, 2);
        $this->assertNotNull($accepted);
        $this->assertSame(UserFriendship::STATUS_ACCEPTED, $accepted->status);

        $this->assertTrue($this->friendRepo->areFriends(1, 2));
        $this->assertTrue($this->friendRepo->areFriends(2, 1));
        $this->assertSame(1, $this->friendRepo->getFriendCount(1));
        $this->assertSame(1, $this->friendRepo->getFriendCount(2));

        $aliceFriends = $this->friendRepo->getFriends(1);
        $this->assertCount(1, $aliceFriends);
        $this->assertSame('bob', $aliceFriends[0]['username']);

        $bobFriends = $this->friendRepo->getFriends(2);
        $this->assertCount(1, $bobFriends);
        $this->assertSame('alice', $bobFriends[0]['username']);

        $removed = $this->friendRepo->removeFriend(1, 2);
        $this->assertTrue($removed);
        $this->assertFalse($this->friendRepo->areFriends(1, 2));
        $this->assertSame(0, $this->friendRepo->getFriendCount(1));
    }

    public function testProfileVisitorRepository(): void
    {
        $this->assertSame(0, $this->visitorRepo->getVisitorCount(1));

        $this->visitorRepo->recordVisit(1, 2);
        $this->assertSame(1, $this->visitorRepo->getVisitorCount(1));

        $this->visitorRepo->recordVisit(1, 3);
        $this->assertSame(2, $this->visitorRepo->getVisitorCount(1));

        $this->visitorRepo->recordVisit(1, 2);
        $this->assertSame(2, $this->visitorRepo->getVisitorCount(1));

        $this->visitorRepo->recordVisit(1, 1);
        $this->assertSame(2, $this->visitorRepo->getVisitorCount(1));

        $visitors = $this->visitorRepo->getRecentVisitors(1, 1);
        $this->assertCount(1, $visitors);

        $allVisitors = $this->visitorRepo->getRecentVisitors(1, 10);
        $this->assertCount(2, $allVisitors);
    }

    public function testUserPrivacySettingRepository(): void
    {
        $setting = $this->privacyRepo->getByUserId(1);
        $this->assertSame(1, $setting->user_id);
        $this->assertSame(UserPrivacySetting::PRIVACY_EVERYONE, $setting->dm_privacy);
        $this->assertSame(UserPrivacySetting::PRIVACY_EVERYONE, $setting->friends_visibility);

        $setting->dm_privacy = UserPrivacySetting::PRIVACY_FRIENDS;
        $setting->friends_visibility = UserPrivacySetting::PRIVACY_NOBODY;
        $setting->show_profile_visitors = 0;
        $this->privacyRepo->upsert($setting);

        $reloaded = $this->privacyRepo->getByUserId(1);
        $this->assertSame(UserPrivacySetting::PRIVACY_FRIENDS, $reloaded->dm_privacy);
        $this->assertSame(UserPrivacySetting::PRIVACY_NOBODY, $reloaded->friends_visibility);
        $this->assertSame(0, $reloaded->show_profile_visitors);
    }

    protected function tearDown(): void
    {
        \App\Settings\SettingsSchemaManager::$dbCache = null;
        \App\Core\Container::setInstance(null);
        parent::tearDown();
    }
}
