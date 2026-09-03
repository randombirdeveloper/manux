<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Thread;
use App\Domain\Events\ThreadDeletedEvent;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;

final class DeleteThreadHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly PrincipalAuthorizationInterface $authorization,
        private readonly OutboxDispatcher $outbox,
        private readonly Translator $translator
    ) {
    }

    public function handle(object $command): Thread
    {
        assert($command instanceof DeleteThreadCommand);

        $thread = $this->entities->find(Thread::class, $command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException($this->translator->trans('messages.thread_not_found'));
        }

        if ($thread->user_id !== $command->user_id && !$this->authorization->allows($command->user_id, 'thread.delete_any')) {
            throw new ForbiddenException($this->translator->trans('errors.forbidden'));
        }

        $thread->deleted_at = date('Y-m-d H:i:s');
        $thread->updated_at = $thread->deleted_at;
        $this->entities->save($thread);
        $this->outbox->dispatch(new ThreadDeletedEvent((int)$thread->id, $command->user_id));

        return $thread;
    }
}
