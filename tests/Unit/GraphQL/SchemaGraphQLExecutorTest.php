<?php

declare(strict_types=1);

namespace Tests\Unit\GraphQL;

use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Manux\Extension\GraphQLApi\SchemaGraphQLExecutor;
use App\Http\Psr7Request;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class SchemaGraphQLExecutorTest extends TestCase
{
    public function testResolvesThreadsQuery(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->title = 'Test GraphQL Thread';
        $thread->slug = 'test-graphql-thread';
        $thread->views = 10;
        $thread->category_id = 2;
        $thread->user_id = 5;
        $thread->created_at = '2026-10-03 12:00:00';

        $threadsRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadsRepo->method('findBy')->willReturn([$thread]);

        $executor = new SchemaGraphQLExecutor(
            threads: $threadsRepo,
            translator: new Translator()
        );

        $request = new Psr7Request('POST', '/api/graphql');
        $query = '{ threads(page: 1, perPage: 10) { id title slug views } }';

        $result = $executor->execute($query, [], $request);

        self::assertArrayHasKey('threads', $result);
        self::assertCount(1, $result['threads']);
        self::assertSame('1', $result['threads'][0]['id']);
        self::assertSame('Test GraphQL Thread', $result['threads'][0]['title']);
    }

    public function testResolvesSingleThreadQuery(): void
    {
        $thread = new Thread();
        $thread->id = 42;
        $thread->title = 'Single Thread';
        $thread->slug = 'single-thread';
        $thread->content = 'Thread content body';
        $thread->views = 99;
        $thread->category_id = 1;
        $thread->user_id = 3;
        $thread->created_at = '2026-10-03 14:00:00';

        $threadsRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadsRepo->method('find')->with(42)->willReturn($thread);

        $executor = new SchemaGraphQLExecutor(
            threads: $threadsRepo,
            translator: new Translator()
        );

        $request = new Psr7Request('POST', '/api/graphql');
        $query = '{ thread(id: 42) { id title content views } }';

        $result = $executor->execute($query, [], $request);

        self::assertArrayHasKey('thread', $result);
        self::assertSame('42', $result['thread']['id']);
        self::assertSame('Single Thread', $result['thread']['title']);
        self::assertSame('Thread content body', $result['thread']['content']);
    }

    public function testResolvesCategoriesQuery(): void
    {
        $category = new Category();
        $category->id = 1;
        $category->name = 'General';
        $category->slug = 'general';
        $category->is_active = true;
        $category->description = 'General discussion';

        $categoriesRepo = $this->createMock(CategoryRepositoryInterface::class);
        $categoriesRepo->method('findAll')->willReturn([$category]);

        $executor = new SchemaGraphQLExecutor(
            categories: $categoriesRepo,
            translator: new Translator()
        );

        $request = new Psr7Request('POST', '/api/graphql');
        $query = '{ categories { id name slug } }';

        $result = $executor->execute($query, [], $request);

        self::assertArrayHasKey('categories', $result);
        self::assertCount(1, $result['categories']);
        self::assertSame('General', $result['categories'][0]['name']);
    }

    public function testResolvesMeQuery(): void
    {
        $user = new User();
        $user->id = 7;
        $user->username = 'tester';
        $user->email = 'tester@example.com';
        $user->role_id = 2;
        $user->reputation = 150;
        $user->created_at = '2026-09-01 10:00:00';

        $usersRepo = $this->createMock(UserRepositoryInterface::class);
        $usersRepo->method('find')->with(7)->willReturn($user);

        $executor = new SchemaGraphQLExecutor(
            users: $usersRepo,
            translator: new Translator()
        );

        $request = (new Psr7Request('POST', '/api/graphql'))->withAttribute('user_id', 7);
        $query = '{ me { id username email reputation } }';

        $result = $executor->execute($query, [], $request);

        self::assertArrayHasKey('me', $result);
        self::assertSame('tester', $result['me']['username']);
        self::assertSame(150, $result['me']['reputation']);
    }

    public function testExecutesCreateThreadMutation(): void
    {
        $threadsRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadsRepo->method('save')->willReturnCallback(static function (Thread $t): void {
            $t->id = 100;
        });

        $executor = new SchemaGraphQLExecutor(
            threads: $threadsRepo,
            translator: new Translator()
        );

        $request = (new Psr7Request('POST', '/api/graphql'))->withAttribute('user_id', 1);
        $mutation = 'mutation { createThread(title: "New Mutation Thread", content: "Content body", categoryId: 1) { id title } }';

        $result = $executor->execute($mutation, [], $request);

        self::assertArrayHasKey('createThread', $result);
        self::assertSame('100', $result['createThread']['id']);
        self::assertSame('New Mutation Thread', $result['createThread']['title']);
    }
}
