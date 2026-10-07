<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Reaction;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Post;
use App\Domain\Enums\ReactionType;
use App\Domain\Events\PostReactedEvent;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\Domain\Repositories\PostRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

final class ReactToPostHandler implements CommandHandlerInterface
{
    public function __construct(
        private PostReactionRepositoryInterface $repository,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionManagerInterface $transactionManager,
        private ?PostRepositoryInterface $postRepository = null
    ) {
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof ReactToPostCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . ReactToPostCommand::class);
        }

        if (!ReactionType::isValid($command->reactionType)) {
            throw new ValidationException(['reaction_type' => __('reactions.errors.invalid_type')]);
        }

        $rawPost = $this->postRepository?->find($command->postId);
        $post = $rawPost instanceof Post ? $rawPost : null;
        if ($this->postRepository !== null && $post === null) {
            throw new NotFoundException(__('messages.not_found'));
        }

        return $this->transactionManager->run(function () use ($command, $post): bool {
            $added = $this->repository->addIfAbsent(
                $command->tenantId,
                $command->postId,
                $command->userId,
                $command->reactionType
            );

            if ($added) {
                $this->eventDispatcher->dispatch(new PostReactedEvent(
                    $command->postId,
                    $command->userId,
                    $command->reactionType,
                    $post?->user_id ?? 0,
                    $post?->thread_id ?? 0,
                    $command->tenantId
                ));
            }

            return $added;
        });
    }
}
