<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Validation\Validator;
use App\Events\Hook;
use App\I18n\Translator;

class CreatePostHandler implements CommandHandlerInterface
{
    private PostRepositoryInterface $posts;
    private ThreadRepositoryInterface $threads;
    private Validator $validator;
    private Translator $translator;

    public function __construct(
        ?PostRepositoryInterface $posts = null,
        ?Validator $validator = null,
        ?ThreadRepositoryInterface $threads = null,
        ?Translator $translator = null
    ) {
        $this->posts = $posts ?? app(PostRepositoryInterface::class);
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->validator = $validator ?? (function_exists('app') && app()->has(Validator::class) ? app(Validator::class) : new Validator());
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
    }

    public function handle(object $command): Post
    {
        if (!$command instanceof CreatePostCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CreatePostCommand::class);
        }

        $errors = $this->validator->validate([
            'content' => $command->content,
            'thread_id' => $command->thread_id,
        ], [
            'content' => 'required|min:2',
            'thread_id' => 'required',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors, $this->translator->trans('errors.validation_failed'));
        }

        $thread = $this->threads->find((int)$command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException(__('messages.not_found'));
        }

        if ($thread->is_locked) {
            throw new ForbiddenException(__('errors.thread_locked'));
        }

        $post = new Post();
        $post->thread_id = $command->thread_id;
        $post->user_id = $command->user_id;
        $post->content = $command->content;
        $post->content_format = 'markdown_v1';
        $post->created_at = date('Y-m-d H:i:s');
        $post->updated_at = date('Y-m-d H:i:s');
        if ($command->guest_nickname !== null && $command->guest_nickname !== '') {
            $post->author_name = $command->guest_nickname;
        }

        $this->posts->save($post);
        $thread->reply_count = max(0, (int)($thread->reply_count ?? 0)) + 1;
        if ($post->id !== null) {
            $thread->last_post_id = (int)$post->id;
        }
        $thread->last_post_user_id = (int)$post->user_id;
        $thread->last_post_at = $post->created_at;
        $thread->updated_at = $post->created_at;
        $this->threads->save($thread);
        Hook::doAction('post.created', $post);

        if (function_exists('app') && (int)$post->user_id > 0) {
            $notificationService = app()->has(\App\Services\FollowerNotificationService::class) ? app(\App\Services\FollowerNotificationService::class) : new \App\Services\FollowerNotificationService();
            $notificationService->notifyFollowersAboutPost((int)$post->user_id, (int)$post->thread_id, (int)$post->id);
        }

        return $post;
    }
}
