<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Commands\Reaction\ReactToPostCommand;
use App\Cqrs\Commands\Reaction\ReactToPostHandler;
use App\Domain\Entities\Post;
use App\Domain\Events\PostReactedEvent;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\Domain\Repositories\PostRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;

final class ReactToPostHandlerTest extends TestCase
{
    public function testReactToPostSuccessfullyDispatchesEvent(): void
    {
        $repo = $this->createMock(PostReactionRepositoryInterface::class);
        $repo->expects(self::once())
            ->method('addIfAbsent')
            ->with(1, 10, 5, 'love')
            ->willReturn(true);

        $postRepo = $this->createMock(PostRepositoryInterface::class);
        $post = new Post();
        $post->id = 10;
        $post->user_id = 99;
        $post->thread_id = 3;
        $postRepo->expects(self::once())
            ->method('find')
            ->with(10)
            ->willReturn($post);

        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with(self::callback(function (object $event): bool {
                return $event instanceof PostReactedEvent
                    && $event->postId === 10
                    && $event->userId === 5
                    && $event->reactionType === 'love'
                    && $event->authorId === 99;
            }));

        $tx = new class () implements TransactionManagerInterface {
            public function run(callable $operation): mixed
            {
                return $operation();
            }

            public function transactional(callable $operation): mixed
            {
                return $operation();
            }
        };

        $handler = new ReactToPostHandler($repo, $dispatcher, $tx, $postRepo);
        $result = $handler->handle(new ReactToPostCommand(10, 5, 'love'));

        self::assertTrue($result);
    }

    public function testInvalidReactionTypeThrowsValidationException(): void
    {
        $repo = $this->createMock(PostReactionRepositoryInterface::class);
        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $tx = new class () implements TransactionManagerInterface {
            public function run(callable $operation): mixed
            {
                return $operation();
            }

            public function transactional(callable $operation): mixed
            {
                return $operation();
            }
        };

        $handler = new ReactToPostHandler($repo, $dispatcher, $tx);

        $this->expectException(ValidationException::class);
        $handler->handle(new ReactToPostCommand(10, 5, 'invalid_type'));
    }

    public function testMissingPostThrowsNotFoundException(): void
    {
        $repo = $this->createMock(PostReactionRepositoryInterface::class);
        $postRepo = $this->createMock(PostRepositoryInterface::class);
        $postRepo->expects(self::once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $tx = new class () implements TransactionManagerInterface {
            public function run(callable $operation): mixed
            {
                return $operation();
            }

            public function transactional(callable $operation): mixed
            {
                return $operation();
            }
        };

        $handler = new ReactToPostHandler($repo, $dispatcher, $tx, $postRepo);

        $this->expectException(NotFoundException::class);
        $handler->handle(new ReactToPostCommand(999, 5, 'like'));
    }
}
