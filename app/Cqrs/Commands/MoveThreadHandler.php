<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Thread;
use App\Domain\Events\ThreadMovedEvent;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use InvalidArgumentException;

final class MoveThreadHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?OutboxDispatcher $outbox = null
    ) {
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof MoveThreadCommand) {
            throw new InvalidArgumentException('Expected instance of ' . MoveThreadCommand::class);
        }

        $thread = $this->threads->find($command->threadId);
        if (!$thread instanceof Thread) {
            throw new NotFoundException('Thread not found');
        }

        if ($thread->category_id === $command->targetCategoryId) {
            return $thread;
        }

        if ($this->categories !== null) {
            $category = $this->categories->find($command->targetCategoryId);
            if ($category === null) {
                throw new ValidationException(['category_id' => ['Target category not found']]);
            }
        }

        $sourceCategoryId = $thread->category_id;
        $thread->category_id = $command->targetCategoryId;
        $thread->updated_at = date('Y-m-d H:i:s');

        $this->threads->save($thread);

        if ($this->outbox !== null) {
            $this->outbox->dispatch(new ThreadMovedEvent(
                (int)$thread->id,
                $sourceCategoryId,
                $command->targetCategoryId,
                $command->actorUserId
            ));
        }

        return $thread;
    }
}
