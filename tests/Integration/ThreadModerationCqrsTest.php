<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cqrs\CommandBus;
use App\Cqrs\Commands\MergeThreadsCommand;
use App\Cqrs\Commands\MergeThreadsHandler;
use App\Cqrs\Commands\MoveThreadCommand;
use App\Cqrs\Commands\MoveThreadHandler;
use App\Cqrs\Commands\SplitThreadCommand;
use App\Cqrs\Commands\SplitThreadHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadRedirect;
use App\Exceptions\ValidationException;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRedirectRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use PHPUnit\Framework\TestCase;

final class ThreadModerationCqrsTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerThreadRepository $threadRepo;
    private EntityManagerPostRepository $postRepo;
    private EntityManagerCategoryRepository $categoryRepo;
    private EntityManagerThreadRedirectRepository $redirectRepo;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $this->postRepo = new EntityManagerPostRepository($this->em);
        $this->categoryRepo = new EntityManagerCategoryRepository($this->em);
        $this->redirectRepo = new EntityManagerThreadRedirectRepository($this->em);
    }

    public function testMoveThreadCommand(): void
    {
        $cat1 = new Category();
        $cat1->name = 'Category One';
        $cat1->slug = 'cat-1';
        $this->categoryRepo->save($cat1);

        $cat2 = new Category();
        $cat2->name = 'Category Two';
        $cat2->slug = 'cat-2';
        $this->categoryRepo->save($cat2);

        $thread = new Thread();
        $thread->category_id = (int)$cat1->id;
        $thread->title = 'Thread to Move';
        $thread->slug = 'thread-to-move';
        $thread->user_id = 1;
        $thread->version = 1;
        $this->threadRepo->save($thread);

        $bus = new CommandBus();
        $bus->register(MoveThreadCommand::class, new MoveThreadHandler($this->threadRepo, $this->categoryRepo));

        $cmd = new MoveThreadCommand((int)$thread->id, (int)$cat2->id, 1);
        $updated = $bus->dispatch($cmd);

        $this->assertSame((int)$cat2->id, $updated->category_id);
    }

    public function testSplitThreadCommand(): void
    {
        $cat = new Category();
        $cat->name = 'General';
        $cat->slug = 'general';
        $this->categoryRepo->save($cat);

        $thread = new Thread();
        $thread->category_id = (int)$cat->id;
        $thread->title = 'Original Large Thread';
        $thread->slug = 'original-large-thread';
        $thread->user_id = 1;
        $thread->version = 1;
        $this->threadRepo->save($thread);

        $post1 = new Post();
        $post1->thread_id = (int)$thread->id;
        $post1->user_id = 1;
        $post1->content = 'First post';
        $this->postRepo->save($post1);

        $post2 = new Post();
        $post2->thread_id = (int)$thread->id;
        $post2->user_id = 2;
        $post2->content = 'Second post to split';
        $this->postRepo->save($post2);

        $post3 = new Post();
        $post3->thread_id = (int)$thread->id;
        $post3->user_id = 3;
        $post3->content = 'Third post to split';
        $this->postRepo->save($post3);

        $bus = new CommandBus();
        $bus->register(SplitThreadCommand::class, new SplitThreadHandler($this->threadRepo, $this->postRepo));

        $cmd = new SplitThreadCommand((int)$thread->id, 'Splitted Discussion', (int)$cat->id, [(int)$post2->id, (int)$post3->id], 1);
        $newThread = $bus->dispatch($cmd);

        $this->assertInstanceOf(Thread::class, $newThread);
        $this->assertSame('Splitted Discussion', $newThread->title);
        $this->assertNotSame($thread->id, $newThread->id);

        $reloadedPost2 = $this->postRepo->find((int)$post2->id);
        $this->assertSame((int)$newThread->id, $reloadedPost2->thread_id);

        $reloadedPost1 = $this->postRepo->find((int)$post1->id);
        $this->assertSame((int)$thread->id, $reloadedPost1->thread_id);
    }

    public function testMergeThreadsCommand(): void
    {
        $cat = new Category();
        $cat->name = 'General';
        $cat->slug = 'general';
        $this->categoryRepo->save($cat);

        $threadSource = new Thread();
        $threadSource->category_id = (int)$cat->id;
        $threadSource->title = 'Duplicate Thread';
        $threadSource->slug = 'duplicate-thread';
        $threadSource->user_id = 1;
        $this->threadRepo->save($threadSource);

        $threadTarget = new Thread();
        $threadTarget->category_id = (int)$cat->id;
        $threadTarget->title = 'Primary Thread';
        $threadTarget->slug = 'primary-thread';
        $threadTarget->user_id = 2;
        $this->threadRepo->save($threadTarget);

        $postSource = new Post();
        $postSource->thread_id = (int)$threadSource->id;
        $postSource->user_id = 1;
        $postSource->content = 'Content from duplicate thread';
        $this->postRepo->save($postSource);

        $bus = new CommandBus();
        $bus->register(MergeThreadsCommand::class, new MergeThreadsHandler($this->threadRepo, $this->postRepo, $this->redirectRepo));

        $cmd = new MergeThreadsCommand((int)$threadSource->id, (int)$threadTarget->id, 1);
        $targetResult = $bus->dispatch($cmd);

        $this->assertSame($threadTarget->id, $targetResult->id);

        $reloadedSource = $this->threadRepo->find((int)$threadSource->id);
        $this->assertNotNull($reloadedSource->deleted_at);

        $reloadedPost = $this->postRepo->find((int)$postSource->id);
        $this->assertSame((int)$threadTarget->id, $reloadedPost->thread_id);

        $redirect = $this->redirectRepo->findBySource((int)$threadSource->id);
        $this->assertInstanceOf(ThreadRedirect::class, $redirect);
        $this->assertSame((int)$threadTarget->id, $redirect->target_thread_id);
    }

    public function testMergeSameThreadThrowsValidationException(): void
    {
        $bus = new CommandBus();
        $bus->register(MergeThreadsCommand::class, new MergeThreadsHandler($this->threadRepo, $this->postRepo, $this->redirectRepo));

        $this->expectException(ValidationException::class);
        $bus->dispatch(new MergeThreadsCommand(1, 1, 1));
    }
}
