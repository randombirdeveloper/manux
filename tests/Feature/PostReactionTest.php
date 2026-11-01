<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Config;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Http\Controllers\Api\V1\PostReactionApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Modules\Engagement\Infrastructure\Persistence\DatabasePostReactionRepository;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class PostReactionTest extends TestCase
{
    private Connection $connection;
    private PostReactionRepositoryInterface $repository;
    private FakeEntityStore $store;
    private Translator $translator;
    private PostReactionApiController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabasePostReactionRepository($this->connection);
        $this->store = new FakeEntityStore();
        $this->translator = new Translator('en');

        $thread = new Thread();
        $thread->id = 1;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 10;
        $post->thread_id = 1;
        $post->user_id = 5;
        $this->store->save($post);

        $post2 = new Post();
        $post2->id = 20;
        $post2->thread_id = 1;
        $post2->user_id = 6;
        $this->store->save($post2);

        $postRepo = new EntityManagerPostRepository($this->store);
        $notifRepo = new EntityManagerNotificationRepository($this->store);
        $this->controller = new PostReactionApiController(
            $this->repository,
            $this->translator,
            null,
            null,
            $postRepo,
            $notifRepo
        );

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
        $_SESSION['user_id'] = 42;
        Config::set('features.reactions.enabled', true);
    }

    public function testAddReactionSuccessfully(): void
    {
        $request = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'like']));
        $response = $this->controller->add($request, 10, 'like');

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame(1, $body['data']['summary']['total']);
        self::assertSame('like', $body['data']['summary']['reactions'][0]['type']);
        self::assertTrue($body['data']['summary']['reactions'][0]['reacted_by_me']);
    }

    public function testAddMultipleDifferentReactionsOnSamePost(): void
    {
        $request1 = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'like']));
        $this->controller->add($request1, 10, 'like');

        $request2 = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'love']));
        $response = $this->controller->add($request2, 10, 'love');

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(2, $body['data']['summary']['total']);
        self::assertCount(2, $body['data']['summary']['reactions']);
    }

    public function testAddDuplicateReactionIsIdempotent(): void
    {
        $request1 = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'funny']));
        $this->controller->add($request1, 10, 'funny');

        $request2 = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'funny']));
        $response = $this->controller->add($request2, 10, 'funny');

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(1, $body['data']['summary']['total']);
    }

    public function testRemoveReactionReturns204(): void
    {
        $addRequest = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'support']));
        $this->controller->add($addRequest, 10, 'support');

        $delRequest = new Psr7Request('DELETE', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'support']));
        $response = $this->controller->remove($delRequest, 10, 'support');

        self::assertSame(204, $response->getStatusCode());

        $summaryRequest = new Psr7Request('GET', route_path('api.v1.get.posts.id.reactions', ['id' => 10]));
        $summaryResponse = $this->controller->summary($summaryRequest, 10);
        $body = json_decode((string)$summaryResponse->getBody(), true);
        self::assertSame(0, $body['data']['summary']['total']);
    }

    public function testRemoveReactionIsIdempotentEvenIfNotFound(): void
    {
        $delRequest = new Psr7Request('DELETE', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'celebrate']));
        $response = $this->controller->remove($delRequest, 10, 'celebrate');

        self::assertSame(204, $response->getStatusCode());
    }

    public function testInvalidReactionTypeReturns422(): void
    {
        $request = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'invalid_type']));
        $response = $this->controller->add($request, 10, 'invalid_type');

        self::assertSame(422, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertFalse($body['success']);
    }

    public function testReactionOnNonExistentPostReturns404(): void
    {
        $request = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 9999, 'type' => 'like']));
        $response = $this->controller->add($request, 9999, 'like');

        self::assertSame(404, $response->getStatusCode());
    }

    public function testBatchSummariesForPosts(): void
    {
        $this->repository->addIfAbsent(1, 10, 42, 'like');
        $this->repository->addIfAbsent(1, 10, 99, 'like');
        $this->repository->addIfAbsent(1, 20, 42, 'love');

        $summaries = $this->repository->summariesForPosts(1, [10, 20], 42);

        self::assertCount(2, $summaries);
        self::assertSame(2, $summaries[10]['total']);
        self::assertTrue($summaries[10]['reactions'][0]['reacted_by_me']);
        self::assertSame(1, $summaries[20]['total']);
        self::assertTrue($summaries[20]['reactions'][0]['reacted_by_me']);
    }

    public function testDisabledFeatureFlagReturns410(): void
    {
        Config::set('features.reactions.enabled', false);

        $request = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'like']));
        $response = $this->controller->add($request, 10, 'like');

        self::assertSame(410, $response->getStatusCode());
    }

    public function testReactionDoesNotAffectAuthorReputation(): void
    {
        $author = new \App\Domain\Entities\User();
        $author->id = 5;
        $author->reputation = 100;
        $this->store->save($author);

        $request = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'celebrate']));
        $response = $this->controller->add($request, 10, 'celebrate');

        self::assertSame(200, $response->getStatusCode());

        $savedAuthor = $this->store->find(\App\Domain\Entities\User::class, 5);
        self::assertInstanceOf(\App\Domain\Entities\User::class, $savedAuthor);
        self::assertSame(100, $savedAuthor->reputation);
    }

    public function testReactorsKeysetPagination(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT OR IGNORE INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES
            (101, 'user101', 'u101@ex.com', 'h', 1, '2026-09-01 10:00:00', '2026-09-01 10:00:00'),
            (102, 'user102', 'u102@ex.com', 'h', 1, '2026-09-01 10:00:00', '2026-09-01 10:00:00'),
            (103, 'user103', 'u103@ex.com', 'h', 1, '2026-09-01 10:00:00', '2026-09-01 10:00:00')");

        $this->repository->addIfAbsent(1, 10, 101, 'like');
        $this->repository->addIfAbsent(1, 10, 102, 'love');
        $this->repository->addIfAbsent(1, 10, 103, 'funny');

        $firstPage = $this->repository->reactors(1, 10, null, 2);
        self::assertCount(2, $firstPage);

        $lastItem = $firstPage[1];
        $secondPage = $this->repository->reactors(1, 10, null, 2, (string)$lastItem['created_at'], (int)$lastItem['id']);
        self::assertCount(1, $secondPage);
        self::assertNotSame($firstPage[0]['user_id'], $secondPage[0]['user_id']);
        self::assertNotSame($firstPage[1]['user_id'], $secondPage[0]['user_id']);
    }

    public function testSelfReactionDoesNotCreateNotification(): void
    {
        $_SESSION['user_id'] = 5;
        $request = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'like']));
        $response = $this->controller->add($request, 10, 'like');

        self::assertSame(200, $response->getStatusCode());

        $notifications = $this->store->findBy(\App\Domain\Entities\NotificationEntity::class, ['user_id' => 5]);
        self::assertEmpty($notifications);
    }

    public function testOtherUserReactionCreatesNotification(): void
    {
        $_SESSION['user_id'] = 42;
        $request = new Psr7Request('PUT', route_path('api.v1.delete.posts.id.reactions.type', ['id' => 10, 'type' => 'love']));
        $response = $this->controller->add($request, 10, 'love');

        self::assertSame(200, $response->getStatusCode());

        $notifications = $this->store->findBy(\App\Domain\Entities\NotificationEntity::class, ['user_id' => 5]);
        self::assertCount(1, $notifications);
        self::assertSame('post_reaction', $notifications[0]->type);
    }
}
