<?php

declare(strict_types=1);

namespace Tests\Integration\SocialSystem;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Domain\Entities\UserFriendship;
use App\Domain\Entities\UserPrivacySetting;
use App\Http\Controllers\Api\V1\SocialApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerSettingsRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Persistence\EntityManagerProfileVisitorRepository;
use App\Infrastructure\Persistence\EntityManagerUserFollowRepository;
use App\Infrastructure\Persistence\EntityManagerUserFriendshipRepository;
use App\Infrastructure\Persistence\EntityManagerUserPrivacySettingRepository;
use PHPUnit\Framework\TestCase;

final class SocialApiControllerTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private SocialApiController $controller;
    private EntityManagerUserFollowRepository $followRepo;
    private EntityManagerUserFriendshipRepository $friendRepo;
    private EntityManagerProfileVisitorRepository $visitorRepo;
    private EntityManagerUserPrivacySettingRepository $privacyRepo;
    private EntityManagerUserRepository $userRepo;
    private EntityManagerNotificationRepository $notificationRepo;
    private EntityManagerSettingsRepository $settingsRepo;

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
        $this->userRepo = new EntityManagerUserRepository($this->em);
        $this->notificationRepo = new EntityManagerNotificationRepository($this->em);
        $this->settingsRepo = new EntityManagerSettingsRepository($this->em);
        $translator = new Translator();

        $this->controller = new SocialApiController(
            $this->followRepo,
            $this->friendRepo,
            $this->visitorRepo,
            $this->privacyRepo,
            $this->userRepo,
            $this->notificationRepo,
            $this->settingsRepo,
            $translator
        );

        $this->seedUsers();
    }

    private function seedUsers(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES
            (1, 'alice', 'alice@example.com', 'h1', 1, datetime('now'), datetime('now')),
            (2, 'bob', 'bob@example.com', 'h2', 1, datetime('now'), datetime('now')),
            (3, 'charlie', 'charlie@example.com', 'h3', 1, datetime('now'), datetime('now'))");
    }

    public function testFollowAndUnfollowEndpoints(): void
    {
        $req = (new Psr7Request('POST', route_path('api.v1.post.social.follow', ['id' => 2])))->withAttribute('auth_user_id', 1);
        $res = $this->controller->follow($req, 2);
        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $data = $body['data'] ?? $body;
        $this->assertTrue($body['success']);
        $this->assertTrue($data['following']);
        $this->assertSame(1, $data['follower_count']);

        $reqFollowers = (new Psr7Request('GET', route_path('api.v1.get.social.followers', ['id' => 2])));
        $resFollowers = $this->controller->followers($reqFollowers, 2);
        $this->assertSame(200, $resFollowers->getStatusCode());
        $bodyFollowers = json_decode((string)$resFollowers->getBody(), true);
        $dataFollowers = $bodyFollowers['data'] ?? $bodyFollowers;
        $this->assertSame(1, $dataFollowers['count']);

        $reqFollowing = (new Psr7Request('GET', route_path('api.v1.get.social.following', ['id' => 1])));
        $resFollowing = $this->controller->following($reqFollowing, 1);
        $this->assertSame(200, $resFollowing->getStatusCode());
        $bodyFollowing = json_decode((string)$resFollowing->getBody(), true);
        $dataFollowing = $bodyFollowing['data'] ?? $bodyFollowing;
        $this->assertSame(1, $dataFollowing['count']);

        $reqUnfollow = (new Psr7Request('POST', route_path('api.v1.post.social.unfollow', ['id' => 2])))->withAttribute('auth_user_id', 1);
        $resUnfollow = $this->controller->unfollow($reqUnfollow, 2);
        $this->assertSame(200, $resUnfollow->getStatusCode());
        $bodyUnfollow = json_decode((string)$resUnfollow->getBody(), true);
        $dataUnfollow = $bodyUnfollow['data'] ?? $bodyUnfollow;
        $this->assertTrue($bodyUnfollow['success']);
        $this->assertFalse($dataUnfollow['following']);
        $this->assertSame(0, $dataUnfollow['follower_count']);
    }

    public function testFriendRequestRejectResendAndAcceptFlow(): void
    {
        $reqSend = (new Psr7Request('POST', route_path('api.v1.post.social.friend_request', ['id' => 2])))->withAttribute('auth_user_id', 1);
        $resSend = $this->controller->sendFriendRequest($reqSend, 2);
        $this->assertSame(200, $resSend->getStatusCode());
        $bodySend = json_decode((string)$resSend->getBody(), true);
        $dataSend = $bodySend['data'] ?? $bodySend;
        $this->assertTrue($bodySend['success']);
        $this->assertSame(UserFriendship::STATUS_PENDING, $dataSend['status']);

        $reqPending = (new Psr7Request('GET', '/api/v1/social/friend-requests'))->withAttribute('auth_user_id', 2);
        $resPending = $this->controller->pendingRequests($reqPending);
        $this->assertSame(200, $resPending->getStatusCode());
        $bodyPending = json_decode((string)$resPending->getBody(), true);
        $dataPending = $bodyPending['data'] ?? $bodyPending;
        $this->assertSame(1, $dataPending['count']);
        $requestId = (int)$dataPending['requests'][0]['request_id'];

        $reqReject = (new Psr7Request('POST', route_path('api.v1.post.social.friend_reject', ['id' => $requestId])))->withAttribute('auth_user_id', 2);
        $resReject = $this->controller->rejectFriendRequest($reqReject, $requestId);
        $this->assertSame(200, $resReject->getStatusCode());
        $bodyReject = json_decode((string)$resReject->getBody(), true);
        $this->assertTrue($bodyReject['success']);

        $notificationsForAlice = $this->notificationRepo->findUnreadByUser(1);
        $this->assertCount(0, $notificationsForAlice);

        $resResend = $this->controller->sendFriendRequest($reqSend, 2);
        $this->assertSame(200, $resResend->getStatusCode());
        $bodyResend = json_decode((string)$resResend->getBody(), true);
        $dataResend = $bodyResend['data'] ?? $bodyResend;
        $this->assertTrue($bodyResend['success']);
        $this->assertSame(UserFriendship::STATUS_PENDING, $dataResend['status']);

        $resPendingAfterResend = $this->controller->pendingRequests($reqPending);
        $bodyPendingAfterResend = json_decode((string)$resPendingAfterResend->getBody(), true);
        $dataPendingAfterResend = $bodyPendingAfterResend['data'] ?? $bodyPendingAfterResend;
        $this->assertSame(1, $dataPendingAfterResend['count']);
        $newRequestId = (int)$dataPendingAfterResend['requests'][0]['request_id'];

        $reqAccept = (new Psr7Request('POST', route_path('api.v1.post.social.friend_accept', ['id' => $newRequestId])))->withAttribute('auth_user_id', 2);
        $resAccept = $this->controller->acceptFriendRequest($reqAccept, $newRequestId);
        $this->assertSame(200, $resAccept->getStatusCode());
        $bodyAccept = json_decode((string)$resAccept->getBody(), true);
        $this->assertTrue($bodyAccept['success']);

        $notificationsAfterAccept = $this->notificationRepo->findUnreadByUser(1);
        $this->assertCount(1, $notificationsAfterAccept);
        $this->assertSame('friend_request_accepted', $notificationsAfterAccept[0]->type);

        $reqFriends = (new Psr7Request('GET', route_path('api.v1.get.social.friends', ['id' => 2])))->withAttribute('auth_user_id', 1);
        $resFriends = $this->controller->friends($reqFriends, 2);
        $this->assertSame(200, $resFriends->getStatusCode());
        $bodyFriends = json_decode((string)$resFriends->getBody(), true);
        $dataFriends = $bodyFriends['data'] ?? $bodyFriends;
        $this->assertFalse($dataFriends['hidden']);
        $this->assertSame(1, $dataFriends['count']);

        $reqRemove = (new Psr7Request('POST', route_path('api.v1.post.social.friend_remove', ['id' => 2])))->withAttribute('auth_user_id', 1);
        $resRemove = $this->controller->removeFriend($reqRemove, 2);
        $this->assertSame(200, $resRemove->getStatusCode());
        $bodyRemove = json_decode((string)$resRemove->getBody(), true);
        $this->assertTrue($bodyRemove['success']);
    }

    public function testFriendsPrivacyEndpoint(): void
    {
        $privacy = $this->privacyRepo->getByUserId(2);
        $privacy->friends_visibility = UserPrivacySetting::PRIVACY_NOBODY;
        $this->privacyRepo->upsert($privacy);

        $req = (new Psr7Request('GET', route_path('api.v1.get.social.friends', ['id' => 2])))->withAttribute('auth_user_id', 3);
        $res = $this->controller->friends($req, 2);
        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $data = $body['data'] ?? $body;
        $this->assertTrue($data['hidden']);
        $this->assertSame(0, $data['count']);
        $this->assertSame([], $data['friends']);
    }

    public function testPrivacyAndBirthdayUpdateEndpoints(): void
    {
        $reqGet = (new Psr7Request('GET', route_path('api.v1.post.social.privacy')))->withAttribute('auth_user_id', 1);
        $resGet = $this->controller->getPrivacy($reqGet);
        $this->assertSame(200, $resGet->getStatusCode());
        $bodyGet = json_decode((string)$resGet->getBody(), true);
        $dataGet = $bodyGet['data'] ?? $bodyGet;
        $this->assertSame(UserPrivacySetting::PRIVACY_EVERYONE, $dataGet['dm_privacy']);

        $reqUpdate = (new Psr7Request('POST', route_path('api.v1.post.social.privacy'), [], json_encode([
            'dm_privacy' => UserPrivacySetting::PRIVACY_FRIENDS,
            'friends_visibility' => UserPrivacySetting::PRIVACY_NOBODY,
            'birthday_visibility' => UserPrivacySetting::PRIVACY_FRIENDS,
            'show_profile_visitors' => 0,
        ])))->withAttribute('auth_user_id', 1);

        $resUpdate = $this->controller->updatePrivacy($reqUpdate);
        $this->assertSame(200, $resUpdate->getStatusCode());
        $bodyUpdate = json_decode((string)$resUpdate->getBody(), true);
        $dataUpdate = $bodyUpdate['data'] ?? $bodyUpdate;
        $this->assertTrue($bodyUpdate['success']);
        $this->assertSame(UserPrivacySetting::PRIVACY_FRIENDS, $dataUpdate['settings']['dm_privacy']);

        $reqBirthday = (new Psr7Request('POST', route_path('api.v1.post.social.birthday'), [], json_encode([
            'birthday' => '1995-08-20',
        ])))->withAttribute('auth_user_id', 1);

        $resBirthday = $this->controller->updateBirthday($reqBirthday);
        $this->assertSame(200, $resBirthday->getStatusCode());
        $bodyBirthday = json_decode((string)$resBirthday->getBody(), true);
        $dataBirthday = $bodyBirthday['data'] ?? $bodyBirthday;
        $this->assertTrue($bodyBirthday['success']);
        $this->assertSame('1995-08-20', $dataBirthday['birthday']);

        $user = $this->userRepo->find(1);
        $this->assertNotNull($user);
        $this->assertSame('1995-08-20', $user->birthday);
    }

    public function testVisitorsEndpoint(): void
    {
        $this->visitorRepo->recordVisit(1, 2);
        $this->visitorRepo->recordVisit(1, 3);

        $req = new Psr7Request('GET', route_path('api.v1.get.social.visitors', ['id' => 1]));
        $res = $this->controller->visitors($req, 1);
        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $data = $body['data'] ?? $body;
        $this->assertSame(2, $data['count']);
        $this->assertCount(2, $data['visitors']);
    }

    public function testUpdateCoverPresetAndFallback(): void
    {
        $req = (new Psr7Request('PUT', route_path('api.v1.put.social.cover'), [], json_encode([
            'cover_type' => 'gradient',
            'cover_gradient' => 'cyber_neon',
        ])))->withAttribute('auth_user_id', 1);

        $res = $this->controller->updateCover($req);
        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $data = $body['data'] ?? $body;
        $this->assertTrue($body['success']);
        $this->assertSame('gradient', $data['cover_type']);
        $this->assertSame('cyber_neon', $data['cover_gradient']);

        $user = $this->userRepo->find(1);
        $this->assertNotNull($user);
        $this->assertSame('gradient', $user->cover_type);
        $this->assertSame('cyber_neon', $user->cover_gradient);

        $reqFallback = (new Psr7Request('PUT', route_path('api.v1.put.social.cover'), [], json_encode([
            'cover_type' => 'gradient',
            'cover_gradient' => 'invalid_gradient_key',
        ])))->withAttribute('auth_user_id', 1);

        $resFallback = $this->controller->updateCover($reqFallback);
        $this->assertSame(200, $resFallback->getStatusCode());
        $bodyFallback = json_decode((string)$resFallback->getBody(), true);
        $dataFallback = $bodyFallback['data'] ?? $bodyFallback;
        $this->assertSame('sunset_blaze', $dataFallback['cover_gradient']);
    }

    public function testUploadAvatarSavesOnlyFilename(): void
    {
        $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $req = (new Psr7Request('POST', route_path('api.v1.post.social.avatar.upload'), [], json_encode([
            'content_base64' => $pngBase64,
            'filename' => 'avatar.png',
        ])))->withAttribute('auth_user_id', 1);

        $res = $this->controller->uploadAvatar($req);
        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $data = $body['data'] ?? $body;
        $this->assertTrue($body['success']);
        $this->assertNotEmpty($data['filename']);
        $this->assertStringNotContainsString('/', $data['filename']);
        $this->assertStringNotContainsString('\\', $data['filename']);
        $this->assertSame('/uploads/users/avatars/' . $data['filename'], $data['avatar_url']);

        $user = $this->userRepo->find(1);
        $this->assertNotNull($user);
        $this->assertSame($data['filename'], $user->avatar);
        $this->assertStringNotContainsString('uploads', $user->avatar);
    }

    public function testUploadCoverImageSavesOnlyFilename(): void
    {
        $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $req = (new Psr7Request('POST', route_path('api.v1.post.social.cover.upload'), [], json_encode([
            'content_base64' => $pngBase64,
            'filename' => 'cover.png',
        ])))->withAttribute('auth_user_id', 1);

        $res = $this->controller->uploadCoverImage($req);
        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $data = $body['data'] ?? $body;
        $this->assertTrue($body['success']);
        $this->assertSame('image', $data['cover_type']);
        $this->assertNotEmpty($data['filename']);
        $this->assertStringNotContainsString('/', $data['filename']);
        $this->assertStringNotContainsString('\\', $data['filename']);
        $this->assertSame('/uploads/users/covers/' . $data['filename'], $data['cover_url']);

        $user = $this->userRepo->find(1);
        $this->assertNotNull($user);
        $this->assertSame('image', $user->cover_type);
        $this->assertSame($data['filename'], $user->cover_image);
        $this->assertStringNotContainsString('uploads', $user->cover_image);
    }

    public function testRelationshipEndpoint(): void
    {
        $reqSelf = (new Psr7Request('GET', '/api/v1/social/relationship/1'))->withAttribute('auth_user_id', 1);
        $resSelf = $this->controller->relationship($reqSelf, 1);
        $this->assertSame(200, $resSelf->getStatusCode());
        $bodySelf = json_decode((string)$resSelf->getBody(), true);
        $dataSelf = $bodySelf['data'] ?? $bodySelf;
        $this->assertFalse($dataSelf['following']);
        $this->assertSame('unavailable', $dataSelf['friendship_state']);
        $this->assertNull($dataSelf['request_id']);

        $reqInitial = (new Psr7Request('GET', '/api/v1/social/relationship/2'))->withAttribute('auth_user_id', 1);
        $resInitial = $this->controller->relationship($reqInitial, 2);
        $this->assertSame(200, $resInitial->getStatusCode());
        $bodyInitial = json_decode((string)$resInitial->getBody(), true);
        $dataInitial = $bodyInitial['data'] ?? $bodyInitial;
        $this->assertFalse($dataInitial['following']);
        $this->assertSame('none', $dataInitial['friendship_state']);
        $this->assertNull($dataInitial['request_id']);

        $reqFollow = (new Psr7Request('POST', route_path('api.v1.post.social.follow', ['id' => 2])))->withAttribute('auth_user_id', 1);
        $this->controller->follow($reqFollow, 2);

        $resFollowed = $this->controller->relationship($reqInitial, 2);
        $bodyFollowed = json_decode((string)$resFollowed->getBody(), true);
        $dataFollowed = $bodyFollowed['data'] ?? $bodyFollowed;
        $this->assertTrue($dataFollowed['following']);
        $this->assertSame('none', $dataFollowed['friendship_state']);

        $reqSendFriend = (new Psr7Request('POST', route_path('api.v1.post.social.friend_request', ['id' => 2])))->withAttribute('auth_user_id', 1);
        $this->controller->sendFriendRequest($reqSendFriend, 2);

        $resOutgoing = $this->controller->relationship($reqInitial, 2);
        $bodyOutgoing = json_decode((string)$resOutgoing->getBody(), true);
        $dataOutgoing = $bodyOutgoing['data'] ?? $bodyOutgoing;
        $this->assertTrue($dataOutgoing['following']);
        $this->assertSame('outgoing_pending', $dataOutgoing['friendship_state']);
        $this->assertNotNull($dataOutgoing['request_id']);
        $createdRequestId = (int)$dataOutgoing['request_id'];

        $reqIncoming = (new Psr7Request('GET', '/api/v1/social/relationship/1'))->withAttribute('auth_user_id', 2);
        $resIncoming = $this->controller->relationship($reqIncoming, 1);
        $bodyIncoming = json_decode((string)$resIncoming->getBody(), true);
        $dataIncoming = $bodyIncoming['data'] ?? $bodyIncoming;
        $this->assertFalse($dataIncoming['following']);
        $this->assertSame('incoming_pending', $dataIncoming['friendship_state']);
        $this->assertSame($createdRequestId, $dataIncoming['request_id']);

        $reqAccept = (new Psr7Request('POST', route_path('api.v1.post.social.friend_accept', ['id' => $createdRequestId])))->withAttribute('auth_user_id', 2);
        $this->controller->acceptFriendRequest($reqAccept, $createdRequestId);

        $resFriendsAlice = $this->controller->relationship($reqInitial, 2);
        $bodyFriendsAlice = json_decode((string)$resFriendsAlice->getBody(), true);
        $dataFriendsAlice = $bodyFriendsAlice['data'] ?? $bodyFriendsAlice;
        $this->assertSame('friends', $dataFriendsAlice['friendship_state']);
        $this->assertNull($dataFriendsAlice['request_id']);

        $resFriendsBob = $this->controller->relationship($reqIncoming, 1);
        $bodyFriendsBob = json_decode((string)$resFriendsBob->getBody(), true);
        $dataFriendsBob = $bodyFriendsBob['data'] ?? $bodyFriendsBob;
        $this->assertSame('friends', $dataFriendsBob['friendship_state']);

        $reqNotFound = (new Psr7Request('GET', '/api/v1/social/relationship/9999'))->withAttribute('auth_user_id', 1);
        $resNotFound = $this->controller->relationship($reqNotFound, 9999);
        $this->assertSame(404, $resNotFound->getStatusCode());

        $reqInvalid = (new Psr7Request('GET', '/api/v1/social/relationship/0'))->withAttribute('auth_user_id', 1);
        $resInvalid = $this->controller->relationship($reqInvalid, 0);
        $this->assertSame(400, $resInvalid->getStatusCode());
    }

    protected function tearDown(): void
    {
        \App\Settings\SettingsSchemaManager::$dbCache = null;
        \App\Core\Container::setInstance(null);
        parent::tearDown();
    }
}
