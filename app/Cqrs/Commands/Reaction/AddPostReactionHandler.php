<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Reaction;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\Post;
use App\Domain\Enums\ReactionType;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;

final class AddPostReactionHandler implements CommandHandlerInterface
{
    public function __construct(
        private PostReactionRepositoryInterface $repository,
        private PostRepositoryInterface $posts,
        private ?RealtimeStreamProviderInterface $streamProvider = null,
        private ?NotificationRepositoryInterface $notifications = null
    ) {
        $this->notifications = $notifications ?? (function_exists('app') && app()->has(NotificationRepositoryInterface::class) ? app(NotificationRepositoryInterface::class) : null);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof AddPostReactionCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . AddPostReactionCommand::class);
        }

        if (!ReactionType::isValid($command->reactionType)) {
            throw new ValidationException(['reaction_type' => __('reactions.errors.invalid_type')]);
        }

        $post = $this->posts->find($command->postId);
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
            try {
                $channel = "thread_{$post->thread_id}";
                $this->streamProvider->broadcastEvent($channel, 'reaction.updated', [
                    'post_id' => $command->postId,
                    'reaction_type' => $command->reactionType,
                    'action' => 'added',
                    'user_id' => $command->userId,
                ]);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        if ($added && $post->user_id !== $command->userId && $this->notifications !== null) {
            try {
                $notification = new NotificationEntity();
                $notification->user_id = $post->user_id;
                $notification->type = 'post_reaction';
                $notification->data = (string)json_encode([
                    'post_id' => $command->postId,
                    'reactor_id' => $command->userId,
                    'reaction_type' => $command->reactionType,
                    'thread_id' => $post->thread_id,
                ], JSON_UNESCAPED_UNICODE);
                $this->notifications->save($notification);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $added;
    }
}
