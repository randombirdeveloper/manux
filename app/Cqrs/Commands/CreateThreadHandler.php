<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Modules\Forum\Domain\Event\ThreadCreated;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;
use App\Events\Hook;

class CreateThreadHandler implements CommandHandlerInterface
{
    private ?ThreadRepositoryInterface $threads;
    private ?PostRepositoryInterface $posts;
    private Validator $validator;
    private OutboxDispatcher $outbox;
    private ?ThreadPrefixRepositoryInterface $prefixes;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?Validator $validator = null,
        ?OutboxDispatcher $outbox = null,
        ?PostRepositoryInterface $posts = null,
        ?ThreadPrefixRepositoryInterface $prefixes = null
    ) {
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $this->posts = $posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
        $this->validator = $validator ?? (function_exists('app') && app()->has(Validator::class) ? app(Validator::class) : new Validator());
        $this->outbox = $outbox ?? new OutboxDispatcher();
        $this->prefixes = $prefixes ?? (function_exists('app') && app()->has(ThreadPrefixRepositoryInterface::class) ? app(ThreadPrefixRepositoryInterface::class) : null);
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof CreateThreadCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CreateThreadCommand::class);
        }

        $errors = $this->validator->validate([
            'title' => $command->title,
            'content' => $command->content,
            'category_id' => $command->category_id,
        ], [
            'title' => 'required|min:3|max:255',
            'content' => 'required|min:5',
            'category_id' => 'required',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $thread = new Thread();
        $thread->category_id = $command->category_id;
        $thread->user_id = $command->user_id;
        $thread->title = trim($command->title);
        $thread->content = trim($command->content);
        $thread->content_format = 'markdown_v1';
        $thread->is_private = (bool)$command->is_private;
        $thread->participants = $command->participants;
        if ($command->publish_at !== null && strtotime($command->publish_at) > time()) {
            $thread->publication_status = 'scheduled';
            $thread->publish_at = $command->publish_at;
        } else {
            $thread->publication_status = 'published';
            $thread->published_at = date('Y-m-d H:i:s');
        }
        if ($command->guest_nickname !== null && $command->guest_nickname !== '') {
            $thread->author_name = $command->guest_nickname;
        }
        $thread->slug = 'tmp-' . bin2hex(random_bytes(16));

        if ($command->prefix_id !== null && $command->prefix_id > 0) {
            $thread->prefix_id = $command->prefix_id;
            $prefix = $this->prefixes?->find((int)$command->prefix_id);
            if ($prefix instanceof ThreadPrefix) {
                if (!empty($prefix->auto_lock)) {
                    $thread->is_locked = true;
                }
                if (!empty($prefix->auto_pin)) {
                    $thread->is_pinned = true;
                }
            }
        }

        $this->threads->save($thread);

        $threadId = (int)$thread->id;
        $thread->slug = \App\Services\ThreadSlugService::generate($thread->title, $threadId);
        $this->threads->save($thread);

        $post = new Post();
        $post->thread_id = $threadId;
        $post->user_id = $command->user_id;
        $post->content = $thread->content;
        $post->content_format = 'markdown_v1';
        if ($command->guest_nickname !== null && $command->guest_nickname !== '') {
            $post->author_name = $command->guest_nickname;
        }
        $this->posts->save($post);

        $event = new ThreadCreated(
            $threadId,
            $command->user_id,
            $command->category_id,
            $thread->title,
            $thread->slug
        );

        $this->outbox->dispatch($event);
        Hook::doAction('thread.created', $event);

        if (function_exists('app') && (int)$thread->user_id > 0) {
            $notificationService = app()->has(\App\Services\FollowerNotificationService::class) ? app(\App\Services\FollowerNotificationService::class) : new \App\Services\FollowerNotificationService();
            $notificationService->notifyFollowersAboutThread((int)$thread->user_id, (int)$thread->id, (string)$thread->title);
        }

        return $thread;
    }
}
