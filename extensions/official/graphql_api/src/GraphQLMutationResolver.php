<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Core\Container;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\RateThreadCommand;
use App\Cqrs\Commands\Subscription\ToggleSubscriptionCommand;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Shared\Application\Bus\CommandBusInterface;
use RuntimeException;

final class GraphQLMutationResolver
{
    private ?ThreadRepositoryInterface $threads;
    private ?PostRepositoryInterface $posts;
    private ?Translator $translator;
    private ?CommandBusInterface $commands;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?PostRepositoryInterface $posts = null,
        ?Translator $translator = null,
        ?CommandBusInterface $commands = null
    ) {
        $container = class_exists(Container::class) ? Container::getInstance() : null;
        $this->threads = $threads ?? ($container !== null && $container->has(ThreadRepositoryInterface::class) ? $container->get(ThreadRepositoryInterface::class) : null);
        $this->posts = $posts ?? ($container !== null && $container->has(PostRepositoryInterface::class) ? $container->get(PostRepositoryInterface::class) : null);
        $this->translator = $translator;
        $this->commands = $commands;
    }

    public function createThread(array $args, int $currentUserId, int $tenantId): array
    {
        if ($currentUserId <= 0) {
            $translator = $this->translator ?? new Translator();
            throw new RuntimeException($translator->trans('auth.unauthorized'));
        }

        $title = (string)($args['title'] ?? '');
        $content = (string)($args['content'] ?? '');
        $categoryId = (int)($args['categoryId'] ?? 0);

        if ($title === '' || $content === '' || $categoryId <= 0) {
            $translator = $this->translator ?? new Translator();
            throw new ValidationException(['general' => [$translator->trans('validation.required', ['field' => 'title/content/categoryId'])]]);
        }

        if ($this->commands !== null) {
            $dispatched = $this->commands->dispatch(new CreateThreadCommand($categoryId, $currentUserId, $title, $content));
            if ($dispatched instanceof Thread) {
                return ['id' => (string)($dispatched->id ?? 0), 'title' => (string)$dispatched->title, 'slug' => (string)$dispatched->slug, 'created_at' => (string)$dispatched->created_at];
            }
        }

        $threads = $this->threads;
        if ($threads === null) {
            return [];
        }

        $thread = new Thread();
        $thread->title = $title;
        $thread->content = $content;
        $thread->category_id = $categoryId;
        $thread->user_id = $currentUserId;
        $thread->tenant_id = $tenantId;
        $thread->slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title) ?? '', '-'));
        $thread->created_at = date('Y-m-d H:i:s');
        $thread->views = 0;
        $threads->save($thread);

        return ['id' => (string)($thread->id ?? 0), 'title' => (string)$thread->title, 'slug' => (string)$thread->slug, 'created_at' => (string)$thread->created_at];
    }

    public function createPost(array $args, int $currentUserId, ?int $tenantId = null): array
    {
        if ($currentUserId <= 0) {
            $translator = $this->translator ?? new Translator();
            throw new RuntimeException($translator->trans('auth.unauthorized'));
        }

        $threadId = (int)($args['threadId'] ?? 0);
        $content = (string)($args['content'] ?? '');

        if ($threadId <= 0 || $content === '') {
            $translator = $this->translator ?? new Translator();
            throw new ValidationException(['general' => [$translator->trans('validation.required', ['field' => 'threadId/content'])]]);
        }

        $threads = $this->threads;
        if ($threads !== null) {
            $thread = $threads->find($threadId);
            if (!$thread instanceof Thread || $thread->deleted_at !== null) {
                $translator = $this->translator ?? new Translator();
                throw new ValidationException(['threadId' => [$translator->trans('validation.exists', ['field' => 'threadId'])]]);
            }
            if ($tenantId !== null && isset($thread->tenant_id) && (int)$thread->tenant_id !== $tenantId) {
                $translator = $this->translator ?? new Translator();
                throw new ValidationException(['threadId' => [$translator->trans('validation.exists', ['field' => 'threadId'])]]);
            }
        }

        if ($this->commands !== null) {
            $dispatched = $this->commands->dispatch(new CreatePostCommand($threadId, $currentUserId, $content));
            if ($dispatched instanceof Post) {
                return ['id' => (string)($dispatched->id ?? 0), 'thread_id' => (string)$dispatched->thread_id, 'content' => (string)$dispatched->content, 'created_at' => (string)$dispatched->created_at];
            }
        }

        $posts = $this->posts;
        if ($posts === null) {
            return [];
        }

        $post = new Post();
        $post->thread_id = $threadId;
        $post->user_id = $currentUserId;
        $post->content = $content;
        $post->created_at = date('Y-m-d H:i:s');
        $posts->save($post);

        return ['id' => (string)($post->id ?? 0), 'thread_id' => (string)$post->thread_id, 'content' => (string)$post->content, 'created_at' => (string)$post->created_at];
    }

    public function updateThreadSubscription(array $args, int $currentUserId = 0): array
    {
        $threadId = (int)($args['threadId'] ?? 0);
        $level = (string)($args['level'] ?? 'watching');
        if ($this->commands !== null && $currentUserId > 0 && $threadId > 0) {
            $this->commands->dispatch(new ToggleSubscriptionCommand($currentUserId, $threadId));
        }

        return ['threadId' => (string)($args['threadId'] ?? '0'), 'level' => $level];
    }

    public function rateThread(array $args, int $currentUserId = 0, int|string $tenantId = 'default'): array
    {
        $threadId = (int)($args['threadId'] ?? 0);
        $rating = (int)($args['rating'] ?? 5);
        if ($this->commands !== null && $currentUserId > 0 && $threadId > 0) {
            $this->commands->dispatch(new RateThreadCommand($threadId, $currentUserId, $rating, (string)$tenantId));
        }

        return ['threadId' => (string)($args['threadId'] ?? '0'), 'rating' => $rating, 'success' => true];
    }
}
