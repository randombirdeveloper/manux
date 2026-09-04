<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Cqrs\Commands\AcceptSolutionHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\ForbiddenException;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class AcceptSolutionPointsTest extends TestCase
{
    private FakeEntityStore $store;
    private AcceptSolutionHandler $handler;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();

        $threadOwner = new User();
        $threadOwner->id = 1;
        $threadOwner->reputation = 10;
        $this->store->save($threadOwner);

        $solver = new User();
        $solver->id = 2;
        $solver->reputation = 20;
        $this->store->save($solver);

        $thread = new Thread();
        $thread->id = 100;
        $thread->user_id = 1;
        $this->store->save($thread);

        $post = new Post();
        $post->id = 500;
        $post->thread_id = 100;
        $post->user_id = 2;
        $post->is_solution = false;
        $this->store->save($post);

        $outbox = $this->createMock(OutboxDispatcher::class);
        $translator = new Translator('en');

        $posts = new EntityManagerPostRepository($this->store);
        $threads = new EntityManagerThreadRepository($this->store);
        $users = new EntityManagerUserRepository($this->store);
        $this->handler = new AcceptSolutionHandler($posts, $threads, $users, $outbox, $translator, 15);
    }

    public function testAcceptSolutionAwards15PointsToSolverAnd2PointsToSelector(): void
    {
        $command = new AcceptSolutionCommand(100, 500, 1);
        $post = $this->handler->handle($command);

        self::assertTrue($post->is_solution);

        $solver = $this->store->find(User::class, 2);
        self::assertInstanceOf(User::class, $solver);
        self::assertSame(35, $solver->reputation);

        $selector = $this->store->find(User::class, 1);
        self::assertInstanceOf(User::class, $selector);
        self::assertSame(12, $selector->reputation);
    }

    public function testNonOwnerAndNonModeratorCannotAcceptSolution(): void
    {
        $this->expectException(ForbiddenException::class);
        $command = new AcceptSolutionCommand(100, 500, 99, false);
        $this->handler->handle($command);
    }

    public function testModeratorCanAcceptSolution(): void
    {
        $command = new AcceptSolutionCommand(100, 500, 99, true);
        $post = $this->handler->handle($command);

        self::assertTrue($post->is_solution);
    }
}
