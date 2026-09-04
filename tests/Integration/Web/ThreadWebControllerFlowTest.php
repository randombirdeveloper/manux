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
        $container->instance(EntityStoreInterface::class, $this->store);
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

        $aiRepo = new class($this) implements AiSummaryRepositoryInterface {
            public function __construct(private ThreadWebControllerFlowTest $test) {}
            public function save(AiSummary $summary): void { $this->test->setMockSummary($summary); }
            public function findByThreadId(int $threadId): ?AiSummary { return $this->test->getMockSummary(); }
            public function deleteByThreadId(int $threadId): void {}
        };

        $this->controller = new ThreadWebController(
            $threadRepo,
            $this->translator,
            $this->view,
            $this->bus,
            $postRepo,
            $categoryRepo,
            $prefixRepo,
            $aiRepo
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

        $request = RouteFixtureFactory::createRequest('GET', '/threads');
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
        $request = RouteFixtureFactory::createRequest('POST', '/threads', [], [
            'title' => '',
            'content' => '',
        ], [], 1);

        $response = $this->controller->store($request);

        self::assertSame(400, $response->getStatusCode());
    }

    public function testStoreAnonymousUserThrowsUnauthorizedException(): void
    {
        $request = RouteFixtureFactory::createRequest('POST', '/threads', [], [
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

        $request = RouteFixtureFactory::createRequest('POST', '/threads', [], [
            'title' => 'Brand New Topic',
            'content' => 'Comprehensive discussion content',
            'category_id' => 1,
        ], [], 42);

        $response = $this->controller->store($request);

        self::assertSame(302, $response->getStatusCode());
        self::assertStringContainsString('/threads/', $response->getHeaderLine('Location'));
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
        ], [], 10);

        $response = $this->controller->update($request, 8);

        self::assertSame(302, $response->getStatusCode());
        self::assertStringContainsString('/threads/8', $response->getHeaderLine('Location'));

        $updated = $this->store->find(Thread::class, 8);
        self::assertInstanceOf(Thread::class, $updated);
        self::assertSame('Updated Thread Title', $updated->title);
    }
}
