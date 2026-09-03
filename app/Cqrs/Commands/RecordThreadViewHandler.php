<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Thread;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;

final class RecordThreadViewHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly Translator $translator
    ) {
    }

    public function handle(object $command): Thread
    {
        assert($command instanceof RecordThreadViewCommand);

        $thread = $this->entities->find(Thread::class, $command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException($this->translator->trans('messages.thread_not_found'));
        }

        $thread->views++;
        $this->entities->save($thread);

        return $thread;
    }
}
