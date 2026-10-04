<?php

declare(strict_types=1);

namespace Tests\Integration\Search;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\Search\DatabaseSearchService;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Modules\Discovery\Application\Service\SearchQueryService;
use App\Modules\Discovery\Infrastructure\Http\Controllers\SearchResultsController;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseSearchQueryPort;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class SearchResultsControllerIntegrationTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private SearchResultsController $controller;

    private \Tests\Support\TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        $this->lifecycle = new \Tests\Support\TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $providers = \App\Core\FileLoader::load('config.providers');
        foreach ($providers as $providerClass) {
            $provider = new $providerClass($container);
            $provider->register();
            $provider->boot();
        }

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $this->em = $container->has(EntityManager::class) ? $container->get(EntityManager::class) : new EntityManager($this->connection);

        $searchService = new DatabaseSearchService($this->connection);
        $port = new DatabaseSearchQueryPort($this->connection, null, $searchService);
        $queryService = new SearchQueryService($port);
        $view = new TemplateEngine();

        $this->controller = new SearchResultsController($queryService, $view);
    }

    public function testEmptyQueryReturns200InitialStateHtml(): void
    {
        $request = new Psr7Request('GET', route_path('search.results'), [], '', '1.1', ['tenant_id' => 1]);
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('search-page', $body);
        self::assertStringContainsString('search-form', $body);
        self::assertStringNotContainsString('search-pagination', $body);
    }

    public function testInvalidQueryFormatOrScopeReturns422(): void
    {
        $request = new Psr7Request('GET', route_path('search.results') . '?scope=malformed_scope', [], '', '1.1', ['tenant_id' => 1]);
        $response = $this->controller->index($request);

        self::assertSame(422, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('search-status-card', $body);
    }

    public function testInaccessibleThreadReturns404(): void
    {
        $request = new Psr7Request('GET', route_path('search.results') . '?q=test&scope=thread&thread_id=99999', [], '', '1.1', ['tenant_id' => 1]);
        $response = $this->controller->index($request);

        self::assertSame(404, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('search-status-card--danger', $body);
        self::assertStringContainsString('scope=forum', $body);
    }

    public function testPaginationWith45ResultsRenders3PagesHtmlAndRedirectsExcessivePage(): void
    {
        $tenantId = 101;
        $user = $this->createUser(10101, 'author_page_test');
        $cat = $this->createCategory(1011, 'Pagination Category', $tenantId);

        for ($i = 1; $i <= 45; $i++) {
            $this->createThread(11000 + $i, $cat->id, $user->id, "Pagination Needle Thread {$i}", "Body content {$i}", $tenantId);
        }

        $requestPage1 = new Psr7Request('GET', route_path('search.results') . '?q=Pagination+Needle&page=1', [], '', '1.1', ['tenant_id' => $tenantId]);
        $responsePage1 = $this->controller->index($requestPage1);
        self::assertSame(200, $responsePage1->getStatusCode());
        $body1 = (string)$responsePage1->getBody();
        self::assertStringContainsString('search-pagination', $body1);
        self::assertStringContainsString('page=2', $body1);
        self::assertStringContainsString('page=3', $body1);

        $requestPage99 = new Psr7Request('GET', route_path('search.results') . '?q=Pagination+Needle&page=99', [], '', '1.1', ['tenant_id' => $tenantId]);
        $responsePage99 = $this->controller->index($requestPage99);
        self::assertSame(302, $responsePage99->getStatusCode());
        $location = $responsePage99->getHeaderLine('Location');
        self::assertStringContainsString('page=3', $location);
    }

    public function testCategoryFilterAndSortContract(): void
    {
        $tenantId = 102;
        $user = $this->createUser(10201, 'author_cat_filter');
        $cat1 = $this->createCategory(1021, 'Alpha Category', $tenantId);
        $cat2 = $this->createCategory(1022, 'Beta Category', $tenantId);

        $this->createThread(12001, $cat1->id, $user->id, 'Common Keyword Alpha', 'Content in alpha', $tenantId);
        $this->createThread(12002, $cat2->id, $user->id, 'Common Keyword Beta', 'Content in beta', $tenantId);

        $requestAll = new Psr7Request('GET', route_path('search.results') . '?q=Common+Keyword', [], '', '1.1', ['tenant_id' => $tenantId]);
        $responseAll = $this->controller->index($requestAll);
        self::assertSame(200, $responseAll->getStatusCode());
        $bodyAll = (string)$responseAll->getBody();
        self::assertStringContainsString('Common Keyword Alpha', $bodyAll);
        self::assertStringContainsString('Common Keyword Beta', $bodyAll);

        $requestCat1 = new Psr7Request('GET', "/search?q=Common+Keyword&category_id={$cat1->id}", [], '', '1.1', ['tenant_id' => $tenantId]);
        $responseCat1 = $this->controller->index($requestCat1);
        self::assertSame(200, $responseCat1->getStatusCode());
        $bodyCat1 = (string)$responseCat1->getBody();
        self::assertStringContainsString('Common Keyword Alpha', $bodyCat1);
        self::assertStringNotContainsString('Common Keyword Beta', $bodyCat1);
    }

    public function testBatchReplyMatchesDifferentiateBetweenJumpToPostAndViewThread(): void
    {
        $tenantId = 103;
        $user = $this->createUser(10301, 'author_actions_test');
        $cat = $this->createCategory(1031, 'Action Category', $tenantId);

        $threadDirect = $this->createThread(13001, $cat->id, $user->id, 'Title Match Target Keyword', 'Body', $tenantId);

        $threadViaReply = $this->createThread(13002, $cat->id, $user->id, 'Neutral Thread Title', 'Unrelated body', $tenantId);
        $reply = $this->createPost(14001, $threadViaReply->id, $user->id, 'Here is Target Keyword inside a reply');

        $request = new Psr7Request('GET', route_path('search.results') . '?q=Target+Keyword', [], '', '1.1', ['tenant_id' => $tenantId]);
        $response = $this->controller->index($request);
        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('#post-' . $reply->id, $body);
        self::assertStringContainsString((string)$threadDirect->id, $body);
    }

    public function testAdvancedFiltersAndCardViewMode(): void
    {
        $tenantId = 104;
        $authorA = $this->createUser(10401, 'author_alice');
        $authorB = $this->createUser(10402, 'author_bob');
        $cat = $this->createCategory(1041, 'Filter Category', $tenantId);

        $this->createThread(14001, $cat->id, $authorA->id, 'Alice Filter Topic', 'Body text by alice', $tenantId);
        $this->createThread(14002, $cat->id, $authorB->id, 'Bob Filter Topic', 'Body text by bob', $tenantId);

        $requestAuthorA = new Psr7Request('GET', route_path('search.results') . '?q=Filter+Topic&author=alice&view=card', [], '', '1.1', ['tenant_id' => $tenantId]);
        $responseAuthorA = $this->controller->index($requestAuthorA);
        self::assertSame(200, $responseAuthorA->getStatusCode());
        $body = (string)$responseAuthorA->getBody();

        self::assertStringContainsString('Alice Filter Topic', $body);
        self::assertStringNotContainsString('Bob Filter Topic', $body);
        self::assertStringContainsString('search-results-list--card', $body);
    }

    public function testSearchWithBlogScopeReturns200(): void
    {
        $request = new Psr7Request('GET', route_path('search.results') . '?q=technology&scope=blog', [], '', '1.1', ['tenant_id' => 1]);
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('search-page', $body);
        self::assertStringContainsString('value="blog"', $body);
    }

    private function createUser(int $id, string $username): User
    {
        $user = new User();
        $user->id = $id;
        $user->username = $username;
        $user->email = "{$username}@example.test";
        $user->password_hash = 'secret_hash';
        $user->role_id = 1;
        $this->em->save($user);
        return $user;
    }

    private function createCategory(int $id, string $name, int $tenantId): Category
    {
        $cat = new Category();
        $cat->id = $id;
        $cat->name = $name;
        $cat->slug = "cat-{$id}";
        $cat->tenant_id = $tenantId;
        $cat->is_active = true;
        $this->em->save($cat);
        return $cat;
    }

    private function createThread(int $id, int $categoryId, int $userId, string $title, string $content, int $tenantId): Thread
    {
        $now = date('Y-m-d H:i:s');
        $thread = new Thread();
        $thread->id = $id;
        $thread->category_id = $categoryId;
        $thread->user_id = $userId;
        $thread->title = $title;
        $thread->slug = "thread-{$id}";
        $thread->content = $content;
        $thread->tenant_id = $tenantId;
        $thread->is_private = false;
        $thread->created_at = $now;
        $thread->updated_at = $now;
        $this->em->save($thread);
        return $thread;
    }

    private function createPost(int $id, int $threadId, int $userId, string $content): Post
    {
        $now = date('Y-m-d H:i:s');
        $post = new Post();
        $post->id = $id;
        $post->thread_id = $threadId;
        $post->user_id = $userId;
        $post->content = $content;
        $post->created_at = $now;
        $this->em->save($post);
        return $post;
    }
}
