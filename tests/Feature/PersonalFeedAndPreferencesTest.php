<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\PersonalFeedApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseCommunityFeatureRepository;
use App\Infrastructure\Persistence\DatabaseUserPreferenceRepository;
use App\Modules\Discovery\Application\Service\PersonalFeedQueryService;
use PDO;
use PHPUnit\Framework\TestCase;

final class PersonalFeedAndPreferencesTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseCommunityFeatureRepository $featureRepo;
    private DatabaseUserPreferenceRepository $prefRepo;
    private PersonalFeedQueryService $feedService;
    private PersonalFeedApiController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection();
        $this->em = new EntityManager($this->connection);
        $this->featureRepo = new DatabaseCommunityFeatureRepository($this->connection);
        $this->prefRepo = new DatabaseUserPreferenceRepository($this->connection);
        $this->feedService = new PersonalFeedQueryService($this->connection, $this->featureRepo);
        $this->controller = new PersonalFeedApiController($this->feedService, $this->prefRepo);
    }

    private function createTestUser(int $id, string $username, string $tenantId = '1'): User
    {
        $user = new User();
        $user->id = $id;
        $user->username = $username;
        $user->email = "{$username}@example.com";
        $user->password_hash = 'secret_hash';
        $user->tenant_id = $tenantId;
        $user->role = 'member';
        $this->em->save($user);
        return $user;
    }

    private function createTestThread(int $id, int $authorId, string $title, string $tenantId = '1'): Thread
    {
        $cat = new Category();
        $cat->id = 7001;
        $cat->name = 'General Feed Cat';
        $cat->slug = 'general-feed-cat';
        $cat->tenant_id = (int)$tenantId;
        $this->em->save($cat);

        $thread = new Thread();
        $thread->id = $id;
        $thread->user_id = $authorId;
        $thread->category_id = $cat->id;
        $thread->title = $title;
        $thread->slug = 'thread-' . $id;
        $thread->created_at = date('Y-m-d H:i:s');
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);
        return $thread;
    }

    public function testPersonalFeedIsDisabledByDefaultAndReturns403(): void
    {
        $user = $this->createTestUser(401, 'user401', '10');

        $request = (new Psr7Request('GET', '/api/v1/feed/personal'))
            ->withAttribute('tenant_id', '10')
            ->withAttribute('auth_user_id', $user->id);

        $response = $this->controller->index($request);
        self::assertSame(403, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        self::assertFalse($payload['success']);
        self::assertSame('feature_disabled', $payload['error']);
    }

    public function testPersonalFeedReturnsPopulatedItemsWhenFeatureEnabled(): void
    {
        $tenantId = '20';
        $this->featureRepo->setFeature('personal_feed', true, $tenantId);
        self::assertTrue($this->featureRepo->isEnabled('personal_feed', $tenantId));

        $user = $this->createTestUser(402, 'user402', $tenantId);
        $author = $this->createTestUser(403, 'author403', $tenantId);

        $thread1 = $this->createTestThread(801, $author->id, 'Continue Reading Thread', $tenantId);
        $thread2 = $this->createTestThread(802, $author->id, 'Subscribed Topic Thread', $tenantId);

        $pdo = $this->connection->getPdo();
        $pdo->prepare(
            'INSERT INTO read_positions (user_id, thread_id, tenant_id, last_read_post_id, updated_at)
             VALUES (:u, :t, :ten, 1, :dt)'
        )->execute([
            ':u' => $user->id,
            ':t' => $thread1->id,
            ':ten' => $tenantId,
            ':dt' => date('Y-m-d H:i:s'),
        ]);

        $pdo->prepare(
            'INSERT INTO thread_subscriptions (tenant_id, user_id, thread_id, created_at)
             VALUES (:ten, :u, :t, :dt)'
        )->execute([
            ':ten' => $tenantId,
            ':u' => $user->id,
            ':t' => $thread2->id,
            ':dt' => date('Y-m-d H:i:s'),
        ]);

        $request = (new Psr7Request('GET', '/api/v1/feed/personal'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);

        $response = $this->controller->index($request);
        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertIsArray($payload['data']['items']);
        self::assertCount(2, $payload['data']['items']);

        $reasons = array_column($payload['data']['items'], 'feed_reason');
        self::assertContains('continue_reading', $reasons);
        self::assertContains('subscribed_topic', $reasons);
    }

    public function testUserPreferencesDefaultAndConcurrentUpdate(): void
    {
        $user = $this->createTestUser(404, 'user404', '30');

        $getReq = (new Psr7Request('GET', '/api/v1/user/preferences'))
            ->withAttribute('tenant_id', '30')
            ->withAttribute('auth_user_id', $user->id);

        $getResp = $this->controller->getPreferences($getReq);
        self::assertSame(200, $getResp->getStatusCode());
        $getPayload = json_decode((string)$getResp->getBody(), true);
        self::assertSame('community', $getPayload['data']['default_feed_tab']);
        self::assertSame(1, (int)$getPayload['data']['revision']);

        $updateReq = (new Psr7Request('PUT', '/api/v1/user/preferences/feed-tab'))
            ->withAttribute('tenant_id', '30')
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'default_feed_tab' => 'personal',
                'revision' => 1,
            ]);

        $updateResp = $this->controller->updateFeedTabPreference($updateReq);
        self::assertSame(200, $updateResp->getStatusCode());
        $updatePayload = json_decode((string)$updateResp->getBody(), true);
        self::assertTrue($updatePayload['success']);
        self::assertSame('personal', $updatePayload['data']['preferences']['default_feed_tab']);
        self::assertSame(2, (int)$updatePayload['data']['preferences']['revision']);

        $conflictReq = (new Psr7Request('PUT', '/api/v1/user/preferences/feed-tab'))
            ->withAttribute('tenant_id', '30')
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'default_feed_tab' => 'community',
                'revision' => 1,
            ]);

        $conflictResp = $this->controller->updateFeedTabPreference($conflictReq);
        self::assertSame(409, $conflictResp->getStatusCode());
        $conflictPayload = json_decode((string)$conflictResp->getBody(), true);
        self::assertFalse($conflictPayload['success']);
        self::assertSame('revision_conflict', $conflictPayload['error']);
        self::assertSame(2, (int)$conflictPayload['data']['current_preferences']['revision']);

        $invalidReq = (new Psr7Request('PUT', '/api/v1/user/preferences/feed-tab'))
            ->withAttribute('tenant_id', '30')
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'default_feed_tab' => 'unsupported_tab',
            ]);

        $invalidResp = $this->controller->updateFeedTabPreference($invalidReq);
        self::assertSame(422, $invalidResp->getStatusCode());
    }
}
