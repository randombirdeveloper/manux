<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Config;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Controllers\Api\V1\PostReactionApiController;
use App\Http\Psr7Request;
use App\Http\Router;
use App\I18n\Translator;
use App\Modules\Engagement\Infrastructure\Persistence\DatabasePostReactionRepository;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class PostReactionHttpDispatchTest extends TestCase
{
    private Connection $connection;
    private DatabasePostReactionRepository $repository;
    private FakeEntityStore $store;
    private Router $router;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabasePostReactionRepository($this->connection);
        $this->store = new FakeEntityStore();
        $translator = new Translator('en');

        $thread = new Thread();
        $thread->id = 1;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 10;
        $post->thread_id = 1;
        $post->user_id = 5;
        $this->store->save($post);

        $postRepo = new EntityManagerPostRepository($this->store);
        $notifRepo = new EntityManagerNotificationRepository($this->store);
        $controller = new PostReactionApiController(
            $this->repository,
            $translator,
            null,
            null,
            $postRepo,
            $notifRepo
        );

        $this->router = new Router();
        $this->router->put('/api/v1/posts/{id}/reactions/{type}', [$controller, 'add']);
        $this->router->delete('/api/v1/posts/{id}/reactions/{type}', [$controller, 'remove']);
        $this->router->get('/api/v1/posts/{id}/reactions', [$controller, 'summary']);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
        $_SESSION['user_id'] = 42;
        Config::set('features.reactions.enabled', true);
    }

    public function testRouterDispatchesPutReactionSuccessfullyWithIdParameter(): void
    {
        $request = new Psr7Request('PUT', '/api/v1/posts/10/reactions/like');
        $response = $this->router->handle($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame(1, $body['data']['summary']['total']);
        self::assertSame(10, $body['data']['summary']['post_id']);
    }

    public function testDoubleReactionAdditionIsIdempotent(): void
    {
        $request1 = new Psr7Request('PUT', '/api/v1/posts/10/reactions/like');
        $response1 = $this->router->handle($request1);
        self::assertSame(200, $response1->getStatusCode());

        $request2 = new Psr7Request('PUT', '/api/v1/posts/10/reactions/like');
        $response2 = $this->router->handle($request2);
        self::assertSame(200, $response2->getStatusCode());

        $body = json_decode((string)$response2->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame(1, $body['data']['summary']['total']);
    }

    public function testRouterDispatchesDeleteReactionReturning204(): void
    {
        $putRequest = new Psr7Request('PUT', '/api/v1/posts/10/reactions/like');
        $this->router->handle($putRequest);

        $deleteRequest = new Psr7Request('DELETE', '/api/v1/posts/10/reactions/like');
        $response = $this->router->handle($deleteRequest);

        self::assertSame(204, $response->getStatusCode());
        self::assertEmpty((string)$response->getBody());
    }

    public function testRouterDispatchesSummaryGetRequest(): void
    {
        $putRequest = new Psr7Request('PUT', '/api/v1/posts/10/reactions/like');
        $this->router->handle($putRequest);

        $summaryRequest = new Psr7Request('GET', '/api/v1/posts/10/reactions');
        $response = $this->router->handle($summaryRequest);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(1, $body['data']['summary']['total']);
    }

    public function testGuestUserReceives401OnReactionAdd(): void
    {
        unset($_SESSION['user_id']);

        $request = new Psr7Request('PUT', '/api/v1/posts/10/reactions/like');
        $response = $this->router->handle($request);

        self::assertSame(401, $response->getStatusCode());
    }
}
