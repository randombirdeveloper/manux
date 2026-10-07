<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Events\ThreadUpdatedEvent;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Validation\Validator;

final class UpdateThreadHandler implements CommandHandlerInterface
{
    private readonly ThreadRepositoryInterface $threads;
    private readonly ?PostRepositoryInterface $posts;
    private readonly ?ThreadPrefixRepositoryInterface $prefixes;
    private readonly Validator $validator;
    private readonly PrincipalAuthorizationInterface $authorization;
    private readonly OutboxDispatcher $outbox;
    private readonly Translator $translator;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?Validator $validator = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?OutboxDispatcher $outbox = null,
        ?Translator $translator = null,
        ?ThreadPrefixRepositoryInterface $prefixes = null,
        ?PostRepositoryInterface $posts = null
    ) {
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $this->validator = $validator ?? (function_exists('app') && app()->has(Validator::class) ? app(Validator::class) : new Validator());
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
        $this->outbox = $outbox ?? (function_exists('app') && app()->has(OutboxDispatcher::class) ? app(OutboxDispatcher::class) : new OutboxDispatcher());
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
        $this->prefixes = $prefixes ?? (function_exists('app') && app()->has(ThreadPrefixRepositoryInterface::class) ? app(ThreadPrefixRepositoryInterface::class) : null);
        $this->posts = $posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof UpdateThreadCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . UpdateThreadCommand::class);
        }

        $this->validate($command);
        $thread = $this->findThread($command->thread_id);
        $this->authorize($thread, $command->user_id);
        $this->applyChanges($thread, $command);
        $this->threads->save($thread);
        $this->syncFirstPost($thread, $command->content);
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
        $thread = $this->threads->find($threadId);
        if (!$thread instanceof Thread) {
            throw new NotFoundException($this->translator->trans('messages.thread_not_found'));
        }

        return $thread;
    }

    private function authorize(Thread $thread, int $userId): void
    {
        if ($this->authorization === null) {
            return;
        }

        if ($thread->user_id === $userId) {
            if (!$this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT) && !$this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY)) {
                throw new ForbiddenException($this->translator->trans('errors.forbidden'));
            }
        } else {
            if (!$this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::THREAD_EDIT_ANY) && !$this->authorization->allows($userId, \App\Domain\Enums\SystemCapability::MODERATE_ALL)) {
                throw new ForbiddenException($this->translator->trans('errors.forbidden'));
            }
        }
    }

    private function syncFirstPost(Thread $thread, string $content): void
    {
        if ($this->posts === null || $thread->id === null) {
            return;
        }

        $existingPosts = $this->posts->findByThread((int)$thread->id, 1, 0);
        if ($existingPosts !== [] && isset($existingPosts[0]) && $existingPosts[0] instanceof Post) {
            $firstPost = $existingPosts[0];
            $firstPost->content = trim($content);
            $firstPost->content_format = 'markdown_v1';
            $firstPost->updated_at = date('Y-m-d H:i:s');
            $this->posts->save($firstPost);
        }
    }

    private function applyChanges(Thread $thread, UpdateThreadCommand $command): void
    {
        $thread->title = trim($command->title);
        $thread->content = trim($command->content);
        $thread->content_format = 'markdown_v1';
        $thread->slug = \App\Services\ThreadSlugService::generate($thread->title, (int)$thread->id);
        $thread->category_id = $command->category_id;
        $thread->prefix_id = $command->prefix_id;
        if ($command->is_pinned !== $thread->is_pinned && $this->authorization->allows($command->user_id, \App\Domain\Enums\SystemCapability::THREAD_PIN)) {
            $thread->is_pinned = $command->is_pinned;
        }
        if ($command->is_locked !== $thread->is_locked && $this->authorization->allows($command->user_id, \App\Domain\Enums\SystemCapability::THREAD_LOCK)) {
            $thread->is_locked = $command->is_locked;
        }
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->applyPrefixRules($thread);
    }

    private function applyPrefixRules(Thread $thread): void
    {
        if ($thread->prefix_id === null || $thread->prefix_id < 1 || $this->prefixes === null) {
            return;
        }

        $prefix = $this->prefixes->find($thread->prefix_id);
        if (!$prefix instanceof ThreadPrefix) {
            return;
        }

        $thread->is_locked = $thread->is_locked || (bool)$prefix->auto_lock;
        $thread->is_pinned = $thread->is_pinned || (bool)$prefix->auto_pin;
    }
}
