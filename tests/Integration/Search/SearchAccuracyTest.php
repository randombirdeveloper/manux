<?php

declare(strict_types=1);

namespace Tests\Integration\Search;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Discovery\Application\Service\SearchQueryService;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseSearchQueryPort;
use PHPUnit\Framework\TestCase;

final class SearchAccuracyTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseSearchQueryPort $port;
    private SearchQueryService $service;

    private \Tests\Support\TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        $this->lifecycle = new \Tests\Support\TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $this->em = $container->has(EntityManager::class) ? $container->get(EntityManager::class) : new EntityManager($this->connection);
        $this->port = new DatabaseSearchQueryPort($this->connection);
        $this->service = new SearchQueryService($this->port);
    }

    public function testSearchThreadCalculatesPageUsingThreadPostsPerPage(): void
    {
        $tenantId = 91;
        $user = $this->createUser(9101, 'author_thread_search');
        $category = $this->createCategory(911, 'General Search Cat', $tenantId);
        $thread = $this->createThread(9101, $category->id, $user->id, 'Thread for Sequence Test', 'Body', $tenantId);

        $targetPostId = 0;
        for ($i = 1; $i <= 25; $i++) {
            $isTarget = $i === 15;
            $body = $isTarget ? 'This is needle_seq_alpha matching post' : "Filler reply {$i}";
            $post = $this->createPost(9200 + $i, $thread->id, $user->id, $body);
            if ($isTarget) {
                $targetPostId = (int)$post->id;
            }
        }

        $resultCustomPerPage = $this->port->searchThread(
            threadId: (int)$thread->id,
            query: 'needle_seq_alpha',
            tenantId: $tenantId,
            userId: (int)$user->id,
            page: 1,
            perPage: 20,
            threadPostsPerPage: 10
        );

        self::assertCount(1, $resultCustomPerPage['results']);
        $itemCustom = $resultCustomPerPage['results'][0];
        self::assertSame(15, $itemCustom['post_number']);
        self::assertStringContainsString('page=2#post-' . $targetPostId, $itemCustom['target_url']);

        $resultStandardPerPage = $this->port->searchThread(
            threadId: (int)$thread->id,
            query: 'needle_seq_alpha',
            tenantId: $tenantId,
            userId: (int)$user->id,
            page: 1,
            perPage: 20,
            threadPostsPerPage: 20
        );

        self::assertCount(1, $resultStandardPerPage['results']);
        $itemStandard = $resultStandardPerPage['results'][0];
        self::assertSame(15, $itemStandard['post_number']);
        self::assertStringContainsString('page=1#post-' . $targetPostId, $itemStandard['target_url']);
    }

    public function testSearchForumDirectlyLinksToMatchingReplyPost(): void
    {
        $tenantId = 92;
        $user = $this->createUser(9201, 'author_forum_needle');
        $category = $this->createCategory(912, 'Forum Search Category', $tenantId);
        $thread = $this->createThread(9202, $category->id, $user->id, 'Thread Title Without Keyword', 'Content without search term', $tenantId);

        $replyPost = $this->createPost(9301, $thread->id, $user->id, 'Here is unique_forum_needle_bravo inside reply post');

        $searchResult = $this->port->searchForum(
            query: 'unique_forum_needle_bravo',
            tenantId: $tenantId,
            userId: (int)$user->id,
            page: 1,
            perPage: 20,
            threadPostsPerPage: 10
        );

        self::assertCount(1, $searchResult['results']);
        $item = $searchResult['results'][0];
        self::assertSame('thread', $item['type']);
        self::assertSame((int)$replyPost->id, $item['matching_post_id']);
        self::assertStringContainsString('#post-' . $replyPost->id, $item['target_url']);
        self::assertStringContainsString('unique_forum_needle_bravo', $item['snippet']);
    }

    public function testSearchThreadWithInvalidThreadIdReturnsWarning(): void
    {
        $tenantId = 93;
        $user = $this->createUser(9301, 'author_scope_warning');
        $category = $this->createCategory(913, 'Scope Warning Category', $tenantId);
        $this->createThread(9302, $category->id, $user->id, 'Scope Warning Thread', 'Hello world in thread body', $tenantId);

        $responseNull = $this->service->search(
            query: 'Hello',
            scope: 'thread',
            threadId: null,
            tenantId: $tenantId,
            userId: (int)$user->id
        );

        self::assertSame('forum', $responseNull['scope']);
        self::assertArrayHasKey('warning', $responseNull);
        self::assertSame('invalid_thread_scope', $responseNull['warning']);

        $responseZero = $this->service->search(
            query: 'Hello',
            scope: 'thread',
            threadId: 0,
            tenantId: $tenantId,
            userId: (int)$user->id
        );

        self::assertSame('forum', $responseZero['scope']);
        self::assertSame('invalid_thread_scope', $responseZero['warning']);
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
