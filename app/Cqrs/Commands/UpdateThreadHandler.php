<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Events\ThreadUpdatedEvent;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Validation\Validator;

final class UpdateThreadHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly Validator $validator,
        private readonly PrincipalAuthorizationInterface $authorization,
        private readonly OutboxDispatcher $outbox,
        private readonly Translator $translator
    ) {
    }

    public function handle(object $command): Thread
    {
        assert($command instanceof UpdateThreadCommand);

        $this->validate($command);
        $thread = $this->findThread($command->thread_id);
        $this->authorize($thread, $command->user_id);
        $this->applyChanges($thread, $command);
        $this->entities->save($thread);
        $this->outbox->dispatch(new ThreadUpdatedEvent((int)$thread->id, $command->user_id));

        return $thread;
    }

    private function validate(UpdateThreadCommand $command): void
    {
        $errors = $this->validator->validate([
            'title' => $command->title,
            'content' => $command->content,
            'category_id' => $command->category_id,
        ], [
            'title' => 'required|min:3|max:255',
            'content' => 'required|min:5',
            'category_id' => 'required',
        ]);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }

    private function findThread(int $threadId): Thread
    {
        $thread = $this->entities->find(Thread::class, $threadId);
        if (!$thread instanceof Thread) {
            throw new NotFoundException($this->translator->trans('messages.thread_not_found'));
        }

        return $thread;
    }

    private function authorize(Thread $thread, int $userId): void
    {
        if ($thread->user_id !== $userId && !$this->authorization->allows($userId, 'thread.edit_any')) {
            throw new ForbiddenException($this->translator->trans('errors.forbidden'));
        }
    }

    private function applyChanges(Thread $thread, UpdateThreadCommand $command): void
    {
        $thread->title = htmlspecialchars($command->title, ENT_QUOTES, 'UTF-8');
        $thread->content = htmlspecialchars($command->content, ENT_QUOTES, 'UTF-8');
        $thread->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->title), '-'));
        $thread->category_id = $command->category_id;
        $thread->prefix_id = $command->prefix_id;
        $thread->is_pinned = $command->is_pinned;
        $thread->is_locked = $command->is_locked;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->applyPrefixRules($thread);
    }

    private function applyPrefixRules(Thread $thread): void
    {
        if ($thread->prefix_id === null || $thread->prefix_id < 1) {
            return;
        }

        $prefix = $this->entities->find(ThreadPrefix::class, $thread->prefix_id);
        if (!$prefix instanceof ThreadPrefix) {
            return;
        }

        $thread->is_locked = $thread->is_locked || (bool)$prefix->auto_lock;
        $thread->is_pinned = $thread->is_pinned || (bool)$prefix->auto_pin;
    }
}
