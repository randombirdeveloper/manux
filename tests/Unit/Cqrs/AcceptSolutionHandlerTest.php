<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Cqrs\Commands\AcceptSolutionHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class AcceptSolutionHandlerTest extends TestCase
{
    private FakeEntityStore $store;
    private OutboxDispatcher $outbox;
    private Translator $translator;
    private AcceptSolutionHandler $handler;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $this->outbox = new OutboxDispatcher(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->store));
        $this->translator = new Translator();
        $posts = new EntityManagerPostRepository($this->store);
        $threads = new EntityManagerThreadRepository($this->store);
        $users = new EntityManagerUserRepository($this->store);
        $this->handler = new AcceptSolutionHandler($posts, $threads, $users, $this->outbox, $this->translator, 15);
    }

    public function testMissingThreadOrPostThrowsNotFoundException(): void
    {
        $this->expectException(NotFoundException::class);

        $command = new AcceptSolutionCommand(10, 20, 1);
        $this->handler->handle($command);
    }

    public function testPostBelongingToDifferentThreadThrowsNotFoundException(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->user_id = 10;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 5;
        $post->thread_id = 999;
        $post->user_id = 20;
        $this->store->save($post);

        $this->expectException(NotFoundException::class);

        $command = new AcceptSolutionCommand(1, 5, 10);
        $this->handler->handle($command);
    }

    public function testNonOwnerCannotAcceptSolution(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->user_id = 10;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 5;
        $post->thread_id = 1;
        $post->user_id = 20;
        $this->store->save($post);

        $this->expectException(ForbiddenException::class);

        $command = new AcceptSolutionCommand(1, 5, 999);
        $this->handler->handle($command);
    }

    public function testAcceptSolutionRemovesPreviousSolutionAndAwardsReputation(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->user_id = 10;
        $this->store->save($thread);

        $author1 = new User();
        $author1->id = 20;
        $author1->reputation = 50;
        $this->store->save($author1);

        $author2 = new User();
        $author2->id = 30;
        $author2->reputation = 100;
        $this->store->save($author2);

        $oldSolution = new Post();
        $oldSolution->id = 101;
        $oldSolution->thread_id = 1;
        $oldSolution->user_id = 20;
        $oldSolution->is_solution = true;
        $this->store->save($oldSolution);

        $newSolution = new Post();
        $newSolution->id = 102;
        $newSolution->thread_id = 1;
        $newSolution->user_id = 30;
        $newSolution->is_solution = false;
        $this->store->save($newSolution);

        $command = new AcceptSolutionCommand(1, 102, 10);
        $result = $this->handler->handle($command);

        self::assertSame(102, $result->id);
        self::assertTrue((bool)$result->is_solution);

        $refreshedOld = $this->store->find(Post::class, 101);
        self::assertInstanceOf(Post::class, $refreshedOld);
        self::assertFalse((bool)$refreshedOld->is_solution);

        $refreshedAuthor2 = $this->store->find(User::class, 30);
        self::assertInstanceOf(User::class, $refreshedAuthor2);
        self::assertSame(115, $refreshedAuthor2->reputation);

        $messages = $this->store->findAll(OutboxMessage::class);
        self::assertCount(1, $messages);
        self::assertSame('App\Domain\Events\SolutionAcceptedEvent', $messages[0]->event_name);
        self::assertStringContainsString('"threadId":1', $messages[0]->payload);
        self::assertStringContainsString('"postId":102', $messages[0]->payload);
        self::assertStringContainsString('"acceptedBy":10', $messages[0]->payload);
        self::assertStringContainsString('"answerAuthorId":30', $messages[0]->payload);
    }

    public function testIdempotencyWhenAlreadySolutionDoesNotDuplicateReputation(): void
    {
        $thread = new Thread();
        $thread->id = 1;
        $thread->user_id = 10;
        $this->store->save($thread);

        $author = new User();
        $author->id = 30;
        $author->reputation = 100;
        $this->store->save($author);

        $post = new Post();
        $post->id = 102;
        $post->thread_id = 1;
        $post->user_id = 30;
        $post->is_solution = true;
        $this->store->save($post);

        $command = new AcceptSolutionCommand(1, 102, 10);
        $this->handler->handle($command);

        $refreshedAuthor = $this->store->find(User::class, 30);
        self::assertInstanceOf(User::class, $refreshedAuthor);
        self::assertSame(100, $refreshedAuthor->reputation);
    }

    public function testQaModeRejectsNonQaCategory(): void
    {
        $category = new \App\Domain\Entities\Category();
        $category->id = 7;
        $category->is_qa_mode = false;
        $this->store->save($category);

        $catRepo = new \App\Infrastructure\Persistence\EntityManagerCategoryRepository($this->store);
        $posts = new EntityManagerPostRepository($this->store);
        $threads = new EntityManagerThreadRepository($this->store);
        $users = new EntityManagerUserRepository($this->store);
        $qaHandler = new AcceptSolutionHandler($posts, $threads, $users, $this->outbox, $this->translator, 15, $catRepo);

        $thread = new Thread();
        $thread->id = 100;
        $thread->category_id = 7;
        $thread->user_id = 10;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 500;
        $post->thread_id = 100;
        $post->user_id = 20;
        $this->store->save($post);

        $this->expectException(ForbiddenException::class);
        $qaHandler->handle(new AcceptSolutionCommand(100, 500, 10));
    }

    public function testQaModeAllowsQaCategory(): void
    {
        $category = new \App\Domain\Entities\Category();
        $category->id = 8;
        $category->is_qa_mode = true;
        $this->store->save($category);

        $catRepo = new \App\Infrastructure\Persistence\EntityManagerCategoryRepository($this->store);
        $posts = new EntityManagerPostRepository($this->store);
        $threads = new EntityManagerThreadRepository($this->store);
        $users = new EntityManagerUserRepository($this->store);
        $qaHandler = new AcceptSolutionHandler($posts, $threads, $users, $this->outbox, $this->translator, 15, $catRepo);

        $thread = new Thread();
        $thread->id = 101;
        $thread->category_id = 8;
        $thread->user_id = 10;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 501;
        $post->thread_id = 101;
        $post->user_id = 20;
        $this->store->save($post);

        $user = new User();
        $user->id = 20;
        $user->reputation = 0;
        $this->store->save($user);

        $result = $qaHandler->handle(new AcceptSolutionCommand(101, 501, 10));
        self::assertTrue($result->is_solution);
    }
}
