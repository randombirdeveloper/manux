<?php

declare(strict_types=1);

namespace App\Application\Admin\Topics;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Entities\User;

final class TopicQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getTopic(int $id): ?Thread
    {
        $topic = $this->entities->find(Thread::class, $id);
        return $topic instanceof Thread ? $topic : null;
    }

    public function getAllCategories(): array
    {
        return $this->entities->findAll(Category::class);
    }

    public function getAllUsers(): array
    {
        return $this->entities->findAll(User::class);
    }

    public function getAllPrefixes(): array
    {
        return $this->entities->findAll(ThreadPrefix::class);
    }

    public function getStats(): array
    {
        return [
            'totalTopics' => $this->entities->count(Thread::class),
            'pinnedTopics' => $this->entities->count(Thread::class, ['is_pinned' => true]),
            'lockedTopics' => $this->entities->count(Thread::class, ['is_locked' => true]),
            'totalReplies' => $this->entities->count(Post::class),
        ];
    }

    public function getPaginatedTopics(int $page, int $perPage, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $total = $this->entities->count(Thread::class, $filters);
        $topics = $this->entities->findBy(Thread::class, $filters, ['id' => 'DESC'], $perPage, $offset);

        $authorIds = array_filter(array_map(static fn (Thread $t): int => (int)$t->user_id, $topics));
        $categoryIds = array_filter(array_map(static fn (Thread $t): int => (int)$t->category_id, $topics));

        $authorsMap = [];
        if ($authorIds !== []) {
            $authors = $this->entities->findBy(User::class, ['id' => array_values($authorIds)]);
            foreach ($authors as $u) {
                if ($u instanceof User && $u->id !== null) {
                    $authorsMap[$u->id] = $u;
                }
            }
        }

        $categoriesMap = [];
        if ($categoryIds !== []) {
            $categories = $this->entities->findBy(Category::class, ['id' => array_values($categoryIds)]);
            foreach ($categories as $c) {
                if ($c instanceof Category && $c->id !== null) {
                    $categoriesMap[$c->id] = $c;
                }
            }
        }

        return [
            'items' => $topics,
            'authors' => $authorsMap,
            'categories' => $categoriesMap,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => max(1, (int)ceil($total / max(1, $perPage))),
        ];
    }
}
