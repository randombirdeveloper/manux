<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Thread;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

final class RecordThreadViewHandler implements CommandHandlerInterface
{
    private readonly ThreadRepositoryInterface $threads;
    private readonly Translator $translator;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?Translator $translator = null
    ) {
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof RecordThreadViewCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . RecordThreadViewCommand::class);
        }

        $thread = $command->thread ?? $this->threads->find((int)$command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException($this->translator->trans('messages.thread_not_found'));
        }

        $thread->views++;
        $this->threads->save($thread);

        return $thread;
    }
}
