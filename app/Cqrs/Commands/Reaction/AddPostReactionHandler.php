<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Reaction;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Post;
use App\Domain\Enums\ReactionType;
use App\Domain\Events\PostReactionAdded;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;

final class AddPostReactionHandler implements CommandHandlerInterface
{
    public function __construct(
        private PostReactionRepositoryInterface $repository,
        private EntityStoreInterface $em,
        private ?RealtimeStreamProviderInterface $streamProvider = null
    ) {
    }

    public function handle(object $command): bool
    {
        assert($command instanceof AddPostReactionCommand);

        if (!ReactionType::isValid($command->reactionType)) {
            throw new ValidationException(['reaction_type' => __('reactions.errors.invalid_type')]);
        }

        $post = $this->em->find(Post::class, $command->postId);
        if (!$post instanceof Post) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $added = $this->repository->addIfAbsent(
            $command->tenantId,
            $command->postId,
            $command->userId,
            $command->reactionType
        );

        if ($added && $this->streamProvider !== null) {
            $channel = "thread_{$post->thread_id}";
            $this->streamProvider->broadcastEvent($channel, 'reaction.updated', [
                'post_id' => $command->postId,
                'reaction_type' => $command->reactionType,
                'action' => 'added',
                'user_id' => $command->userId,
            ]);
        }

        if ($added && $post->user_id !== $command->userId) {
            $notification = new \App\Domain\Entities\NotificationEntity();
            $notification->user_id = $post->user_id;
            $notification->type = 'post_reaction';
            $notification->data = (string)json_encode([
                'post_id' => $command->postId,
                'reactor_id' => $command->userId,
                'reaction_type' => $command->reactionType,
                'thread_id' => $post->thread_id,
            ], JSON_UNESCAPED_UNICODE);
            $this->em->save($notification);
        }

        return $added;
    }
}
