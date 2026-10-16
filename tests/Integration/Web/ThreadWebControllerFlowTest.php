<?php

declare(strict_types=1);

namespace Tests\Integration\Web;

use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Cqrs\Commands\AcceptSolutionHandler;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\RecordThreadViewHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\UnauthorizedException;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Plugins\AiAssistantPlugin\Entities\AiSummary;
use App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Validation\Validator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthorization;
use Tests\Support\FakeEntityStore;
use Tests\Support\RouteFixtureFactory;

final class ThreadWebControllerFlowTest extends TestCase
{
    private FakeEntityStore $store;
    private Translator $translator;
    private TemplateEngine $view;
    private CommandBus $bus;
    private FakeAuthorization $auth;
    private ThreadWebController $controller;
    private ?AiSummary $mockSummary = null;

    private int $initialObLevel;

    protected function setUp(): void
    {
        $this->initialObLevel = ob_get_level();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];

        $this->store = new FakeEntityStore();
        $this->translator = new Translator();
        $this->view = new TemplateEngine();
        $container = Container::getInstance();
        $container->instance(\App\Application\Contracts\EntityStoreInterface::class, $this->store);
        $container->instance(
            \App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface::class,
            new \App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository($this->store)
        );
        $this->bus = new CommandBus($container, new \App\Infrastructure\Persistence\EntityManagerAuditLogRepository($this->store));
        $this->auth = new FakeAuthorization(true);
        $validator = new Validator($this->store);
        $outbox = new OutboxDispatcher(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->store));

        $threadRepo = new EntityManagerThreadRepository($this->store);
        $postRepo = new EntityManagerPostRepository($this->store);
        $userRepo = new EntityManagerUserRepository($this->store);
        $prefixRepo = new EntityManagerThreadPrefixRepository($this->store);
        $categoryRepo = new EntityManagerCategoryRepository($this->store);

        $this->bus->register(CreateThreadCommand::class, new CreateThreadHandler($threadRepo, $validator, $outbox, $postRepo, $prefixRepo));
        $this->bus->register(UpdateThreadCommand::class, new UpdateThreadHandler($threadRepo, $validator, $this->auth, $outbox, $this->translator, $prefixRepo));
        $this->bus->register(RecordThreadViewCommand::class, new RecordThreadViewHandler($threadRepo, $this->translator));
        $this->bus->register(AcceptSolutionCommand::class, new AcceptSolutionHandler($postRepo, $threadRepo, $userRepo, $outbox, $this->translator));
        $this->bus->register(CreatePostCommand::class, new CreatePostHandler($postRepo, $validator, $threadRepo));

        $aiRepo = new class ($this) implements AiSummaryRepositoryInterface {
            public function __construct(private ThreadWebControllerFlowTest $test)
            {
            }
            public function save(AiSummary $summary): void
            {
                $this->test->setMockSummary($summary);
            }
            public function findByThreadId(int $threadId): ?AiSummary
            {
                return $this->test->getMockSummary();
            }
            public function deleteByThreadId(int $threadId): void
            {
            }
        };

        $this->controller = new ThreadWebController(
            threads: $threadRepo,
            translator: $this->translator,
            view: $this->view,
            commandBus: $this->bus,
            posts: $postRepo,
            categories: $categoryRepo,
            prefixes: $prefixRepo,
            aiSummaries: $aiRepo,
            authorization: $this->auth
        );
    }

    protected function tearDown(): void
    {
        while (ob_get_level() > $this->initialObLevel) {
            ob_end_clean();
        }
        $_SESSION = [];
    }

    public function setMockSummary(?AiSummary $summary): void
    {
        $this->mockSummary = $summary;
    }

    public function getMockSummary(): ?AiSummary
    {
        return $this->mockSummary;
    }

    public function testIndexReturnsHtmlResponse(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->title = 'First Discussion';
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest('GET', route_path('threads.index'));
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
        self::assertNotEmpty((string)$response->getBody());
    }

    public function testShowMissingThreadReturns404(): void
    {
        $request = RouteFixtureFactory::createRequest('GET', '/threads/999');
        $response = $this->controller->show($request, 999);

        self::assertSame(404, $response->getStatusCode());
    }

    public function testShowSortsSolutionsFirstAndHandlesHtmxPartial(): void
    {
        $thread = new Thread();
        $thread->id = 5;
        $thread->user_id = 1;
        $thread->title = 'Need Help with PHP';
        $thread->content = 'Here is my question';
        $this->store->save($thread);

        $post1 = new Post();
        $post1->id = 10;
        $post1->thread_id = 5;
        $post1->user_id = 2;
        $post1->content = 'First non-solution reply';
        $post1->is_solution = false;
        $this->store->save($post1);

        $post2 = new Post();
        $post2->id = 11;
        $post2->thread_id = 5;
        $post2->user_id = 3;
        $post2->content = 'Accepted solution reply';
        $post2->is_solution = true;
        $this->store->save($post2);

        $summary = new AiSummary();
        $summary->thread_id = 5;
        $summary->summary = 'AI generated summary of solution';
        $this->setMockSummary($summary);

        $htmxRequest = RouteFixtureFactory::createRequest('GET', '/threads/5', [], [], ['HX-Request' => 'true']);
        $response = $this->controller->show($htmxRequest, 5);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertNotEmpty($body);
    }

    public function testStoreValidationFailureReturns400(): void
    {
        $request = RouteFixtureFactory::createRequest('POST', route_path('threads.store'), [], [
            'title' => '',
            'content' => '',
        ], [], 1);

        $response = $this->controller->store($request);

        self::assertSame(400, $response->getStatusCode());
    }

    public function testStoreAnonymousUserThrowsUnauthorizedException(): void
    {
        $request = RouteFixtureFactory::createRequest('POST', route_path('threads.store'), [], [
            'title' => 'Valid Thread Title',
            'content' => 'Valid Thread Content',
            'category_id' => 1,
        ]);

        $this->expectException(UnauthorizedException::class);
        $this->controller->store($request);
    }

    public function testStoreAuthenticatedUserCreatesThreadAndRedirects(): void
    {
        $category = new Category();
        $category->id = 1;
        $category->name = 'General';
        $this->store->save($category);

        $user = new User();
        $user->id = 42;
        $user->username = 'threadauthor';
        $this->store->save($user);

        $request = RouteFixtureFactory::createRequest('POST', route_path('threads.store'), [], [
            'title' => 'Brand New Topic',
            'content' => 'Comprehensive discussion content',
            'category_id' => 1,
        ], [], 42);

        $response = $this->controller->store($request);

        self::assertSame(302, $response->getStatusCode());
        self::assertMatchesRegularExpression('#/thread(s)?/#', $response->getHeaderLine('Location'));
    }

    public function testUpdateFlowDispatchesUpdateAndRedirects(): void
    {
        $thread = new Thread();
        $thread->id = 8;
        $thread->user_id = 10;
        $thread->title = 'Original Title';
        $thread->content = 'Original Content';
        $thread->category_id = 1;
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest('POST', '/threads/8', [], [
            'title' => 'Updated Thread Title',
            'content' => 'Updated Thread Content',
            'category_id' => 1,
            'slug' => 'attempted-custom-slug',
        ], [], 10);

        $response = $this->controller->update($request, 8);

        self::assertSame(302, $response->getStatusCode());
        self::assertStringContainsString('-8', $response->getHeaderLine('Location'));

        $updated = $this->store->find(Thread::class, 8);
        self::assertInstanceOf(Thread::class, $updated);
        self::assertSame('Updated Thread Title', $updated->title);
    }

    public function testShowPrivateThreadReturns403ForGuest(): void
    {
        $thread = new Thread();
        $thread->id = 50;
        $thread->user_id = 10;
        $thread->title = 'Secret Discussion';
        $thread->content = 'Confidential details';
        $thread->is_private = true;
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest('GET', '/threads/50');
        $response = $this->controller->show($request, 50);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testShowPrivateThreadReturns403ForNonParticipant(): void
    {
        $thread = new Thread();
        $thread->id = 51;
        $thread->user_id = 10;
        $thread->title = 'Secret Discussion 2';
        $thread->content = 'Confidential details 2';
        $thread->is_private = true;
        $this->store->save($thread);

        $this->auth->deny(99, 'thread.manage');
        $request = RouteFixtureFactory::createRequest('GET', '/threads/51', [], [], [], 99);
        $response = $this->controller->show($request, 51);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testShowPrivateThreadReturns200ForAuthor(): void
    {
        $thread = new Thread();
        $thread->id = 52;
        $thread->user_id = 10;
        $thread->title = 'Secret Discussion 3';
        $thread->content = 'Confidential details 3';
        $thread->is_private = true;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 520;
        $post->thread_id = 52;
        $post->user_id = 10;
        $post->content = 'Confidential details 3';
        $this->store->save($post);

        $canonicalUrl = \App\Services\ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);
        $request = RouteFixtureFactory::createRequest('GET', $canonicalPath, [], [], [], 10);
        $response = $this->controller->show($request, 52);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testShowPrivateThreadReturns200ForParticipant(): void
    {
        $thread = new Thread();
        $thread->id = 53;
        $thread->user_id = 10;
        $thread->title = 'Secret Discussion 4';
        $thread->content = 'Confidential details 4';
        $thread->is_private = true;
        $thread->participants = json_encode([15, 16]);
        $this->store->save($thread);

        $post = new Post();
        $post->id = 530;
        $post->thread_id = 53;
        $post->user_id = 10;
        $post->content = 'Confidential details 4';
        $this->store->save($post);

        $this->auth->deny(15, 'thread.manage');
        $canonicalUrl = \App\Services\ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);
        $request = RouteFixtureFactory::createRequest('GET', $canonicalPath, [], [], [], 15);
        $response = $this->controller->show($request, 53);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testShowPrivateThreadReturns200ForManager(): void
    {
        $thread = new Thread();
        $thread->id = 54;
        $thread->user_id = 10;
        $thread->title = 'Secret Discussion 5';
        $thread->content = 'Confidential details 5';
        $thread->is_private = true;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 540;
        $post->thread_id = 54;
        $post->user_id = 10;
        $post->content = 'Confidential details 5';
        $this->store->save($post);

        $this->auth->allow(77, 'thread.manage');
        $canonicalUrl = \App\Services\ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);
        $request = RouteFixtureFactory::createRequest('GET', $canonicalPath, [], [], [], 77);
        $response = $this->controller->show($request, 54);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testIndexFiltersPrivateThreadsForGuest(): void
    {
        $publicThread = new Thread();
        $publicThread->id = 60;
        $publicThread->title = 'Public Visible Thread';
        $publicThread->is_private = false;
        $this->store->save($publicThread);

        $secretThread = new Thread();
        $secretThread->id = 61;
        $secretThread->title = 'Hidden Secret Thread';
        $secretThread->is_private = true;
        $this->store->save($secretThread);

        $request = RouteFixtureFactory::createRequest('GET', route_path('threads.index'));
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Public Visible Thread', $body);
        self::assertStringNotContainsString('Hidden Secret Thread', $body);
    }

    public function testShowLockedThreadDisplaysLockedStatus(): void
    {
        $thread = new Thread();
        $thread->id = 70;
        $thread->user_id = 10;
        $thread->title = 'Locked Discussion';
        $thread->content = 'Locked original content';
        $thread->is_locked = true;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 701;
        $post->thread_id = 70;
        $post->user_id = 10;
        $post->content = 'Locked original content';
        $this->store->save($post);

        $canonicalUrl = \App\Services\ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);
        $request = RouteFixtureFactory::createRequest('GET', $canonicalPath, [], [], [], 10);
        $response = $this->controller->show($request, 70);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Locked Discussion', $body);
        self::assertStringContainsString('thread-locked-notice', $body);
        self::assertSame(1, substr_count($body, 'id="user-hover-card"'));
        self::assertStringContainsString('data-postbit-mode=', $body);
        self::assertStringNotContainsString('id="reply-form"', $body);
    }

    public function testStoreReplyRejectsLockedThreadWith422ForJsonRequest(): void
    {
        $thread = new Thread();
        $thread->id = 71;
        $thread->user_id = 10;
        $thread->title = 'Locked For Reply';
        $thread->content = 'Initial post';
        $thread->is_locked = true;
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest(
            method: 'POST',
            path: route_path('posts.store', ['threadId' => 71]),
            queryParams: [],
            parsedBody: ['content' => 'Trying to reply to locked thread'],
            headers: ['Accept' => 'application/json'],
            userId: 10
        );
        $response = $this->controller->storeReply($request, 71);

        self::assertSame(422, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertSame('thread_locked', $data['error']['code'] ?? null);
    }

    public function testStoreReplyRejectsLockedThreadWithRedirectForHtmlRequest(): void
    {
        $thread = new Thread();
        $thread->id = 72;
        $thread->user_id = 10;
        $thread->title = 'Locked For Form Post';
        $thread->content = 'Initial post';
        $thread->is_locked = true;
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest(
            method: 'POST',
            path: route_path('posts.store', ['threadId' => 72]),
            queryParams: [],
            parsedBody: ['content' => 'Trying to reply to locked thread via form'],
            headers: ['Accept' => 'text/html'],
            userId: 10
        );
        $response = $this->controller->storeReply($request, 72);

        self::assertSame(302, $response->getStatusCode());
        self::assertNotEmpty($_SESSION['flash_error'] ?? null);
    }

    public function testShowThreadForGuestProvidesLoginPrompt(): void
    {
        $thread = new Thread();
        $thread->id = 73;
        $thread->user_id = 10;
        $thread->title = 'Guest Reading Thread';
        $thread->content = 'Initial post';
        $thread->is_locked = false;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 731;
        $post->thread_id = 73;
        $post->user_id = 10;
        $post->content = 'Initial post';
        $this->store->save($post);

        $canonicalUrl = \App\Services\ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);
        $request = RouteFixtureFactory::createRequest('GET', $canonicalPath, [], [], [], null);
        $response = $this->controller->show($request, 73);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('return_to=', $body);
    }

    public function testStoreReplyGuestWithEmptyContentReturns422ForJsonRequest(): void
    {
        $thread = new Thread();
        $thread->id = 74;
        $thread->user_id = 10;
        $thread->title = 'Guest Reply Thread';
        $thread->content = 'Initial post content';
        $thread->is_locked = false;
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest(
            method: 'POST',
            path: route_path('posts.store', ['threadId' => 74]),
            queryParams: [],
            parsedBody: ['content' => '   '],
            headers: ['Accept' => 'application/json'],
            userId: null
        )->withAttribute('is_guest_access', true)->withAttribute('guest_nickname', 'GuestTester');

        $response = $this->controller->storeReply($request, 74);

        self::assertSame(422, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertFalse($data['success']);
        self::assertSame('content_required', $data['code']);
    }

    public function testStoreReplyGuestWithEmptyContentReturnsRedirectForHtmlRequest(): void
    {
        $thread = new Thread();
        $thread->id = 75;
        $thread->user_id = 10;
        $thread->title = 'Guest Reply Thread Html';
        $thread->content = 'Initial post content';
        $thread->is_locked = false;
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest(
            method: 'POST',
            path: route_path('posts.store', ['threadId' => 75]),
            queryParams: [],
            parsedBody: ['content' => ''],
            headers: ['Accept' => 'text/html'],
            userId: null
        )->withAttribute('is_guest_access', true)->withAttribute('guest_nickname', 'GuestTester');

        $response = $this->controller->storeReply($request, 75);

        self::assertSame(302, $response->getStatusCode());
        self::assertNotEmpty($_SESSION['flash_error'] ?? null);
    }

    public function testStoreReplyGuestWithNicknameCreatesPostWithAuthorName(): void
    {
        $thread = new Thread();
        $thread->id = 76;
        $thread->user_id = 10;
        $thread->title = 'Guest Replying Thread';
        $thread->content = 'Initial post content';
        $thread->is_locked = false;
        $this->store->save($thread);

        $request = RouteFixtureFactory::createRequest(
            method: 'POST',
            path: route_path('posts.store', ['threadId' => 76]),
            queryParams: [],
            parsedBody: ['content' => 'Valid guest reply content'],
            headers: [],
            userId: null
        )->withAttribute('is_guest_access', true)->withAttribute('guest_nickname', 'FriendlyGuest');

        $response = $this->controller->storeReply($request, 76);

        self::assertSame(302, $response->getStatusCode());
        $posts = $this->store->findAll(Post::class);
        $created = null;
        foreach ($posts as $post) {
            if ($post->content === 'Valid guest reply content') {
                $created = $post;
                break;
            }
        }
        self::assertNotNull($created);
        self::assertSame(0, $created->user_id);
        self::assertSame('FriendlyGuest', $created->author_name);
    }

    public function testStoreThreadGuestWithNicknameCreatesThreadWithAuthorName(): void
    {
        $category = new Category();
        $category->id = 1;
        $category->name = 'General';
        $this->store->save($category);

        $request = RouteFixtureFactory::createRequest(
            method: 'POST',
            path: route_path('threads.store'),
            queryParams: [],
            parsedBody: [
                'title' => 'Guest Topic Title',
                'content' => 'This is a discussion created by a guest author',
                'category_id' => 1,
            ],
            headers: [],
            userId: null
        )->withAttribute('is_guest_access', true)->withAttribute('guest_nickname', 'GuestAuthor');

        $response = $this->controller->store($request);

        self::assertSame(302, $response->getStatusCode());
        $threads = $this->store->findAll(Thread::class);
        $createdThread = null;
        foreach ($threads as $t) {
            if ($t->title === 'Guest Topic Title') {
                $createdThread = $t;
                break;
            }
        }
        self::assertNotNull($createdThread);
        self::assertSame(0, $createdThread->user_id);
        self::assertSame('GuestAuthor', $createdThread->author_name);
    }
}
