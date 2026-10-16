<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadSubscription;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Tenancy\Contracts\TenantAwareRepositoryInterface;
use App\Tenancy\TenantAwareRepositoryTrait;

class EntityManagerSubscriptionRepository implements SubscriptionRepositoryInterface, TenantAwareRepositoryInterface
{
    use TenantAwareRepositoryTrait;

    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?object
    {
        return null;
    }

    public function findAll(): array
    {
        return $this->findBy([]);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(ThreadSubscription::class, $this->applyTenantScope($criteria), $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?ThreadSubscription
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        if ($entity instanceof ThreadSubscription && empty($entity->tenant_id)) {
            $entity->tenant_id = $this->getTenantId();
        }
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->findBy(['user_id' => $userId], ['created_at' => 'DESC'], $limit, $offset);
    }

    public function existsForUser(int $userId, int $threadId): bool
    {
        return $this->findOneBy(['user_id' => $userId, 'thread_id' => $threadId]) !== null;
    }

    public function subscribersOfThread(int $threadId): array
    {
        $subs = $this->findBy(['thread_id' => $threadId]);
        return array_map(static fn (ThreadSubscription $s): int => $s->user_id, $subs);
    }

    public function count(array $criteria = []): int
    {
        return $this->em->count(ThreadSubscription::class, $this->applyTenantScope($criteria));
    }

    public function findWithThreadsByUser(int $userId, int $limit = 20, int $offset = 0): array
    {
        $subscriptions = $this->findBy(['user_id' => $userId], ['created_at' => 'DESC'], $limit, $offset);
        if (empty($subscriptions)) {
            return [];
        }

        $results = [];
        foreach ($subscriptions as $s) {
            $threadId = (int)$s->thread_id;
            $thread = $this->em->find(\App\Domain\Entities\Thread::class, $threadId);
            if (!$thread instanceof \App\Domain\Entities\Thread || $thread->deleted_at !== null) {
                continue;
            }

            $category = $this->em->find(\App\Domain\Entities\Category::class, (int)$thread->category_id);
            $author = $this->em->find(\App\Domain\Entities\User::class, (int)$thread->user_id);
            $replyCount = max(0, $this->em->count(\App\Domain\Entities\Post::class, ['thread_id' => $threadId, 'deleted_at' => null]) - 1);
            $posts = $this->em->findBy(\App\Domain\Entities\Post::class, ['thread_id' => $threadId, 'deleted_at' => null], ['id' => 'DESC'], 1);
            $lastPost = $posts[0] ?? null;
            $lastPostAuthor = null;
            if ($lastPost !== null) {
                $lastAuthorUser = $this->em->find(\App\Domain\Entities\User::class, (int)$lastPost->user_id);
                $lastPostAuthor = $lastAuthorUser instanceof \App\Domain\Entities\User ? $lastAuthorUser->username : null;
            }

            $results[] = [
                'subscribed_at' => $s->created_at,
                'id' => (int)$thread->id,
                'title' => localized_value((string)$thread->title),
                'slug' => (string)$thread->slug,
                'category_id' => (int)$thread->category_id,
                'author_id' => (int)$thread->user_id,
                'views' => (int)$thread->views,
                'is_locked' => !empty($thread->is_locked),
                'is_pinned' => !empty($thread->is_pinned),
                'created_at' => (string)$thread->created_at,
                'updated_at' => (string)$thread->updated_at,
                'category_name' => $category instanceof \App\Domain\Entities\Category ? localized_value((string)$category->name) : '',
                'category_slug' => $category instanceof \App\Domain\Entities\Category ? (string)$category->slug : '',
                'author_username' => $author instanceof \App\Domain\Entities\User ? (string)$author->username : '',
                'reply_count' => $replyCount,
                'last_active_at' => $lastPost?->created_at ?? $thread->created_at,
                'last_post_author' => $lastPostAuthor,
            ];
        }

        return $results;
    }
}
