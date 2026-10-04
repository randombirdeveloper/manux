<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\PostRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use RuntimeException;

final class GraphQLMutationResolver
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?Translator $translator = null
    ) {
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

        $threads = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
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

        $threads = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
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

        $posts = $this->posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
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

    public function updateThreadSubscription(array $args): array
    {
        return ['threadId' => (string)($args['threadId'] ?? '0'), 'level' => (string)($args['level'] ?? 'watching')];
    }

    public function rateThread(array $args): array
    {
        return ['threadId' => (string)($args['threadId'] ?? '0'), 'rating' => (int)($args['rating'] ?? 5), 'success' => true];
    }
}
