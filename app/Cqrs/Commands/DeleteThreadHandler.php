<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Thread;
use App\Domain\Events\ThreadDeletedEvent;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

final class DeleteThreadHandler implements CommandHandlerInterface
{
    private readonly ThreadRepositoryInterface $threads;
    private readonly PrincipalAuthorizationInterface $authorization;
    private readonly OutboxDispatcher $outbox;
    private readonly Translator $translator;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?OutboxDispatcher $outbox = null,
        ?Translator $translator = null
    ) {
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
        $this->outbox = $outbox ?? (function_exists('app') && app()->has(OutboxDispatcher::class) ? app(OutboxDispatcher::class) : new OutboxDispatcher());
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof DeleteThreadCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . DeleteThreadCommand::class);
        }

        $thread = $this->threads->find($command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException($this->translator->trans('messages.thread_not_found'));
        }

        if ($this->authorization !== null) {
            if ($thread->user_id === $command->user_id) {
                if (!$this->authorization->allows($command->user_id, \App\Domain\Enums\SystemCapability::THREAD_DELETE) && !$this->authorization->allows($command->user_id, \App\Domain\Enums\SystemCapability::THREAD_DELETE_ANY)) {
                    throw new ForbiddenException($this->translator->trans('errors.forbidden'));
                }
            } else {
                if (!$this->authorization->allows($command->user_id, \App\Domain\Enums\SystemCapability::THREAD_DELETE_ANY) && !$this->authorization->allows($command->user_id, \App\Domain\Enums\SystemCapability::MODERATE_ALL)) {
                    throw new ForbiddenException($this->translator->trans('errors.forbidden'));
                }
            }
        }

        $thread->deleted_at = date('Y-m-d H:i:s');
        $thread->updated_at = $thread->deleted_at;
        $thread->slug = $thread->slug . '-deleted-' . (int)$thread->id . '-' . time();
        $this->threads->save($thread);
        $this->outbox->dispatch(new ThreadDeletedEvent((int)$thread->id, $command->user_id));

        return $thread;
    }
}
