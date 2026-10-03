<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Config;
use App\Core\Container;
use App\Core\FeatureFlagManager;
use App\Cqrs\Commands\CreatePostHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\InboundReplyApiController;
use App\Http\Psr7Request;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Services\InboundEmailTokenManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class InboundReplyWebhookTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private InboundEmailTokenManager $tokenManager;
    private FeatureFlagManager $featureFlags;
    private InboundReplyApiController $controller;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection = new Connection($pdo);

        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->em = new EntityManager($this->connection);
        $this->tokenManager = new InboundEmailTokenManager($this->em);
        $this->featureFlags = new FeatureFlagManager();

        $container = Container::getInstance();
        $container->instance(Connection::class, $this->connection);
        $container->instance(EntityManager::class, $this->em);

        $threadRepo = new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em);
        $postRepo = new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em);

        $container->instance(ThreadRepositoryInterface::class, $threadRepo);
        $container->instance(PostRepositoryInterface::class, $postRepo);

        $postHandler = new CreatePostHandler($postRepo, null, $threadRepo);
        $this->controller = new InboundReplyApiController($this->tokenManager, $postHandler, $this->featureFlags);

        $this->seedInitialData();
    }

    private function seedInitialData(): void
    {
        $user = new User();
        $user->username = 'reply_user';
        $user->email = 'reply@example.com';
        $user->password_hash = 'secret';
        $user->role_id = 1;
        $user->created_at = date('Y-m-d H:i:s');
        $user->updated_at = date('Y-m-d H:i:s');
        $this->em->save($user);

        $category = new Category();
        $category->name = 'General';
        $category->slug = 'general';
        $category->created_at = date('Y-m-d H:i:s');
        $category->updated_at = date('Y-m-d H:i:s');
        $this->em->save($category);

        $thread = new Thread();
        $thread->category_id = (int)$category->id;
        $thread->user_id = (int)$user->id;
        $thread->title = 'Email Reply Test Thread';
        $thread->slug = 'email-reply-test-thread';
        $thread->is_locked = false;
        $thread->is_pinned = false;
        $thread->created_at = date('Y-m-d H:i:s');
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);
    }

    public function testRejectsWhenFeatureFlagIsDisabled(): void
    {
        $this->featureFlags->setFlag('reply_by_email', false);

        $request = new Psr7Request('POST', '/api/v1/webhooks/inbound-reply', [], (string)json_encode([
            'token' => 'invalid_token',
            'content' => 'Test content',
        ]));

        $response = $this->controller->handle($request);
        self::assertSame(403, $response->getStatusCode());
    }

    public function testAcceptsValidInboundEmailReply(): void
    {
        $this->featureFlags->setFlag('reply_by_email', true);

        $token = $this->tokenManager->createToken(1, 1, 'default');
        $payload = [
            'message_id' => '<msg-001@mail.example.com>',
            'recipient' => 'reply+' . $token . '@forum.local',
            'sender' => 'reply@example.com',
            'text' => 'This is a valid response from an email client.',
        ];

        $request = new Psr7Request('POST', '/api/v1/webhooks/inbound-reply', [], (string)json_encode($payload));
        $response = $this->controller->handle($request);

        self::assertSame(202, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('accepted', $body['data']['status']);
        self::assertGreaterThan(0, $body['data']['post_id']);

        $post = $this->em->find(Post::class, (int)$body['data']['post_id']);
        self::assertNotNull($post);
        self::assertSame('This is a valid response from an email client.', $post->content);
        self::assertSame(1, (int)$post->thread_id);
        self::assertSame(1, (int)$post->user_id);
    }

    public function testDuplicateMessageIdIsHandledIdempotently(): void
    {
        $this->featureFlags->setFlag('reply_by_email', true);

        $token = $this->tokenManager->createToken(1, 1, 'default');
        $payload = [
            'message_id' => '<msg-idempotent-123@mail.example.com>',
            'token' => $token,
            'text' => 'First delivery attempt.',
        ];

        $request1 = new Psr7Request('POST', '/api/v1/webhooks/inbound-reply', [], (string)json_encode($payload));
        $response1 = $this->controller->handle($request1);
        self::assertSame(202, $response1->getStatusCode());

        $request2 = new Psr7Request('POST', '/api/v1/webhooks/inbound-reply', [], (string)json_encode($payload));
        $response2 = $this->controller->handle($request2);
        self::assertSame(202, $response2->getStatusCode());

        $body2 = json_decode((string)$response2->getBody(), true);
        self::assertSame('already_processed', $body2['data']['status']);
    }

    public function testRejectsInvalidOrUsedToken(): void
    {
        $this->featureFlags->setFlag('reply_by_email', true);

        $request = new Psr7Request('POST', '/api/v1/webhooks/inbound-reply', [], (string)json_encode([
            'token' => 'non_existent_token_12345',
            'text' => 'Reply content',
        ]));

        $response = $this->controller->handle($request);
        self::assertSame(422, $response->getStatusCode());
    }
}
