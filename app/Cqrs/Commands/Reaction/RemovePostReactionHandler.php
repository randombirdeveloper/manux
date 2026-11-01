<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Reaction;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Post;
use App\Domain\Enums\ReactionType;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;

final class RemovePostReactionHandler implements CommandHandlerInterface
{
    public function __construct(
        private PostReactionRepositoryInterface $repository,
        private PostRepositoryInterface $posts,
        private ?RealtimeStreamProviderInterface $streamProvider = null
    ) {
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof RemovePostReactionCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . RemovePostReactionCommand::class);
        }

        if (!ReactionType::isValid($command->reactionType)) {
            throw new ValidationException(['reaction_type' => __('reactions.errors.invalid_type')]);
        }

        $post = $this->posts->find($command->postId);
        if (!$post instanceof Post) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $removed = $this->repository->remove(
            $command->tenantId,
            $command->postId,
            $command->userId,
            $command->reactionType
        );

        if ($removed && $this->streamProvider !== null) {
            try {
                $channel = "thread_{$post->thread_id}";
                $this->streamProvider->broadcastEvent($channel, 'reaction.updated', [
                    'post_id' => $command->postId,
                    'reaction_type' => $command->reactionType,
                    'action' => 'removed',
                    'user_id' => $command->userId,
                ]);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $removed;
    }
}
