<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Cqrs\Commands\Reaction\AddPostReactionCommand;
use App\Cqrs\Commands\Reaction\AddPostReactionHandler;
use App\Domain\Entities\Post;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ReactToPostHandlerTest extends TestCase
{
    public function testReactToPostSuccessfullyBroadcastsAndNotifies(): void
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

        $stream = $this->createMock(RealtimeStreamProviderInterface::class);
        $stream->expects(self::once())
            ->method('broadcastEvent')
            ->with('thread_3', 'reaction.updated', [
                'post_id' => 10,
                'reaction_type' => 'love',
                'action' => 'added',
                'user_id' => 5,
            ]);

        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects(self::once())
            ->method('save');

        $handler = new AddPostReactionHandler($repo, $postRepo, $stream, $notifications);
        $result = $handler->handle(new AddPostReactionCommand(1, 10, 5, 'love'));

        self::assertTrue($result);
    }

    public function testInvalidReactionTypeThrowsValidationException(): void
    {
        $repo = $this->createMock(PostReactionRepositoryInterface::class);
        $postRepo = $this->createMock(PostRepositoryInterface::class);

        $handler = new AddPostReactionHandler($repo, $postRepo);

        $this->expectException(ValidationException::class);
        $handler->handle(new AddPostReactionCommand(1, 10, 5, 'invalid_type'));
    }

    public function testMissingPostThrowsNotFoundException(): void
    {
        $repo = $this->createMock(PostReactionRepositoryInterface::class);
        $postRepo = $this->createMock(PostRepositoryInterface::class);
        $postRepo->expects(self::once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        $handler = new AddPostReactionHandler($repo, $postRepo);

        $this->expectException(NotFoundException::class);
        $handler->handle(new AddPostReactionCommand(1, 999, 5, 'like'));
    }
}
