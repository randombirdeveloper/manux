<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\RecordThreadViewHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\ForbiddenException;
use App\Http\Controllers\Web\CategoryWebController;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerAuditLogRepository;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Search\SearchManager;
use App\Validation\Validator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthorization;

final class AccessMatrixBoundaryTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerThreadRepository $threadRepo;
    private EntityManagerPostRepository $postRepo;
    private EntityManagerUserRepository $userRepo;
    private EntityManagerCategoryRepository $categoryRepo;
    private FakeAuthorization $auth;
    private Translator $translator;
    private OutboxDispatcher $outbox;
    private Validator $validator;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $this->em = new EntityManager($connection);
        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $this->postRepo = new EntityManagerPostRepository($this->em);
        $this->userRepo = new EntityManagerUserRepository($this->em);
        $this->categoryRepo = new EntityManagerCategoryRepository($this->em);
        $this->auth = new FakeAuthorization();
        $this->translator = new Translator();
        $this->outbox = new OutboxDispatcher();
        $this->validator = new Validator();
    }

    public function testUserCannotUpdateAnotherUsersThreadWithoutPermission(): void
    {
        $category = new Category();
        $category->name = 'General';
        $category->slug = 'general';
        $this->categoryRepo->save($category);

        $owner = new User();
        $owner->username = 'author';
        $owner->email = 'author@example.com';
        $this->userRepo->save($owner);

        $thread = new Thread();
        $thread->category_id = (int)$category->id;
        $thread->user_id = (int)$owner->id;
        $thread->title = 'Original Title';
        $thread->slug = 'original-title';
        $thread->content = 'Original Content';
        $this->threadRepo->save($thread);

        $post = new Post();
        $post->thread_id = (int)$thread->id;
        $post->user_id = (int)$owner->id;
        $post->content = 'Original Content';
        $this->postRepo->save($post);

        $otherUserId = (int)$owner->id + 99;
        $this->auth->deny($otherUserId, 'thread.edit_any');

        $handler = new UpdateThreadHandler(
            $this->threadRepo,
            $this->validator,
            $this->auth,
            $this->outbox,
            $this->translator,
            new EntityManagerThreadPrefixRepository($this->em),
            $this->postRepo
        );

        $command = new UpdateThreadCommand(
            (int)$thread->id,
            $otherUserId,
            (int)$category->id,
            'Hijacked Title',
            'Hijacked Content',
            null,
            false,
            false
        );

        $this->expectException(ForbiddenException::class);
        $handler->handle($command);
    }

    public function testModeratorCanUpdateOthersThreadWithPermission(): void
    {
        $category = new Category();
        $category->name = 'General';
        $category->slug = 'general';
        $this->categoryRepo->save($category);

        $owner = new User();
        $owner->username = 'author2';
        $owner->email = 'author2@example.com';
        $this->userRepo->save($owner);

        $thread = new Thread();
        $thread->category_id = (int)$category->id;
        $thread->user_id = (int)$owner->id;
        $thread->title = 'Original Title 2';
        $thread->slug = 'original-title-2';
        $thread->content = 'Original Content 2';
        $this->threadRepo->save($thread);

        $post = new Post();
        $post->thread_id = (int)$thread->id;
        $post->user_id = (int)$owner->id;
        $post->content = 'Original Content 2';
        $this->postRepo->save($post);

        $moderatorId = 55;
        $this->auth->allow($moderatorId, 'thread.edit_any');

        $handler = new UpdateThreadHandler(
            $this->threadRepo,
            $this->validator,
            $this->auth,
            $this->outbox,
            $this->translator,
            new EntityManagerThreadPrefixRepository($this->em),
            $this->postRepo
        );

        $command = new UpdateThreadCommand(
            (int)$thread->id,
            $moderatorId,
            (int)$category->id,
            'Moderated Title',
            'Moderated Content',
            null,
            false,
            false
        );

        $updatedThread = $handler->handle($command);

        self::assertSame('Moderated Title', $updatedThread->title);
        self::assertSame('Moderated Content', $updatedThread->content);

        $firstPost = $this->postRepo->findByThread((int)$thread->id, 1, 0)[0];
        self::assertSame('Moderated Content', $firstPost->content);
    }

    public function testPinAndLockChangesRequireExplicitPermissions(): void
    {
        $category = new Category();
        $category->name = 'General';
        $category->slug = 'general';
        $this->categoryRepo->save($category);

        $owner = new User();
        $owner->username = 'author3';
        $owner->email = 'author3@example.com';
        $this->userRepo->save($owner);

        $thread = new Thread();
        $thread->category_id = (int)$category->id;
        $thread->user_id = (int)$owner->id;
        $thread->title = 'Title 3';
        $thread->slug = 'title-3';
        $thread->content = 'Content 3';
        $thread->is_pinned = false;
        $thread->is_locked = false;
        $this->threadRepo->save($thread);
        $this->auth->allow((int)$owner->id, 'thread.edit');
        $this->auth->deny((int)$owner->id, 'thread.pin');
        $this->auth->deny((int)$owner->id, 'thread.lock');

        $handler = new UpdateThreadHandler(
            $this->threadRepo,
            $this->validator,
            $this->auth,
            $this->outbox,
            $this->translator,
            new EntityManagerThreadPrefixRepository($this->em),
            $this->postRepo
        );

        $command = new UpdateThreadCommand(
            (int)$thread->id,
            (int)$owner->id,
            (int)$category->id,
            'Title 3 Updated',
            'Content 3 Updated',
            null,
            true,
            true
        );

        $result = $handler->handle($command);
        self::assertFalse((bool)$result->is_pinned);
        self::assertFalse((bool)$result->is_locked);

        $this->auth->allow((int)$owner->id, 'thread.pin');
        $this->auth->allow((int)$owner->id, 'thread.lock');

        $resultWithPerms = $handler->handle($command);
        self::assertTrue((bool)$resultWithPerms->is_pinned);
        self::assertTrue((bool)$resultWithPerms->is_locked);
    }

    public function testSearchSqlFallbackNeverExposesSensitiveUserFields(): void
    {
        $user = new User();
        $user->username = 'secretuser';
        $user->email = 'secret@example.com';
        $user->password_hash = '$2y$10$supersecretpasswordhash';
        $user->two_factor_secret = 'BASE32SECRETKEY';
        $this->userRepo->save($user);

        $searchManager = new SearchManager(
            driver: null,
            store: $this->em,
            fallbackToSql: true
        );

        $results = $searchManager->search('users', 'secretuser');

        self::assertNotEmpty($results);
        self::assertSame('secretuser', $results[0]['username']);
        self::assertArrayNotHasKey('password_hash', $results[0]);
        self::assertArrayNotHasKey('two_factor_secret', $results[0]);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testPrivateThreadAccessBoundaryEnforcesRoleAndOwnership(): void
    {
        $category = new Category();
        $category->name = 'Boundary General';
        $category->slug = 'boundary-general';
        $this->categoryRepo->save($category);

        $author = new User();
        $author->username = 'thread_author';
        $author->email = 'author_bound@example.com';
        $this->userRepo->save($author);
        $authorId = (int)$author->id;

        $thread = new Thread();
        $thread->category_id = (int)$category->id;
        $thread->user_id = $authorId;
        $thread->title = 'Restricted Confidential Thread';
        $thread->slug = 'restricted-confidential-thread';
        $thread->content = 'Restricted Content';
        $thread->is_private = true;
        $this->threadRepo->save($thread);
        $threadId = (int)$thread->id;

        $post = new Post();
        $post->thread_id = $threadId;
        $post->user_id = $authorId;
        $post->content = 'Restricted Content';
        $this->postRepo->save($post);

        $bus = new CommandBus(Container::getInstance(), new EntityManagerAuditLogRepository($this->em));
        $bus->register(RecordThreadViewCommand::class, new RecordThreadViewHandler($this->threadRepo, $this->translator));

        $controller = new ThreadWebController(
            threads: $this->threadRepo,
            translator: $this->translator,
            view: new TemplateEngine(),
            commandBus: $bus,
            posts: $this->postRepo,
            categories: $this->categoryRepo,
            authorization: $this->auth
        );

        $_SESSION = [];
        $guestReq = new Psr7Request('GET', "/threads/{$threadId}");
        $guestResp = $controller->show($guestReq, $threadId);
        self::assertSame(403, $guestResp->getStatusCode());

        $_SESSION['user_id'] = 999;
        $this->auth->deny(999, 'thread.manage');
        $outsiderReq = new Psr7Request('GET', "/threads/{$threadId}");
        $outsiderResp = $controller->show($outsiderReq, $threadId);
        self::assertSame(403, $outsiderResp->getStatusCode());

        $canonicalUrl = \App\Services\ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);

        $_SESSION['user_id'] = $authorId;
        $authorReq = new Psr7Request('GET', $canonicalPath);
        $authorResp = $controller->show($authorReq, $threadId);
        self::assertSame(200, $authorResp->getStatusCode());

        $_SESSION['user_id'] = 777;
        $this->auth->allow(777, 'thread.manage');
        $managerReq = new Psr7Request('GET', $canonicalPath);
        $managerResp = $controller->show($managerReq, $threadId);
        self::assertSame(200, $managerResp->getStatusCode());
    }

    public function testInactiveCategoryAccessBoundaryEnforcesManagementPermission(): void
    {
        $category = new Category();
        $category->name = 'Deactivated Category';
        $category->slug = 'deactivated-category';
        $category->is_active = false;
        $this->categoryRepo->save($category);

        $controller = new CategoryWebController(
            categories: $this->categoryRepo,
            threads: $this->threadRepo,
            translator: $this->translator,
            view: new TemplateEngine(),
            authorization: $this->auth
        );

        $_SESSION = [];
        $guestReq = new Psr7Request('GET', route_path('categories.show', ['slug' => 'deactivated-category']));
        $guestResp = $controller->show($guestReq, 'deactivated-category');
        self::assertSame(403, $guestResp->getStatusCode());

        $_SESSION['user_id'] = 123;
        $this->auth->deny(123, 'category.manage');
        $memberReq = new Psr7Request('GET', route_path('categories.show', ['slug' => 'deactivated-category']));
        $memberResp = $controller->show($memberReq, 'deactivated-category');
        self::assertSame(403, $memberResp->getStatusCode());

        $_SESSION['user_id'] = 456;
        $this->auth->allow(456, 'category.manage');
        $adminReq = new Psr7Request('GET', route_path('categories.show', ['slug' => 'deactivated-category']));
        $adminResp = $controller->show($adminReq, 'deactivated-category');
        self::assertSame(200, $adminResp->getStatusCode());
    }
}
