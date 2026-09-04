<?php

declare(strict_types=1);

namespace App\Application\Admin\Topics;

use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class TopicQueryService
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly CategoryRepositoryInterface $categories,
        private readonly UserRepositoryInterface $users,
        private readonly ThreadPrefixRepositoryInterface $prefixes,
        private readonly PostRepositoryInterface $posts
    ) {
    }

    public function getTopic(int $id): ?Thread
    {
        $topic = $this->threads->find($id);
        return $topic instanceof Thread ? $topic : null;
    }

    public function getAllCategories(): array
    {
        return $this->categories->findAll();
    }

    public function getAllUsers(): array
    {
        return $this->users->findAll();
    }

    public function getAllPrefixes(): array
    {
        return $this->prefixes->findAll();
    }

    public function getStats(): array
    {
        return [
            'totalTopics' => $this->threads->count(),
            'pinnedTopics' => $this->threads->count(['is_pinned' => true]),
            'lockedTopics' => $this->threads->count(['is_locked' => true]),
            'totalReplies' => $this->posts->count(),
        ];
    }

    public function getPaginatedTopics(int $page, int $perPage, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $total = $this->threads->count($filters);
        $topics = $this->threads->findBy($filters, ['id' => 'DESC'], $perPage, $offset);

        $authorIds = array_filter(array_map(static fn (Thread $t): int => (int)$t->user_id, $topics));
        $categoryIds = array_filter(array_map(static fn (Thread $t): int => (int)$t->category_id, $topics));

        $authorsMap = [];
        if ($authorIds !== []) {
            $authors = $this->users->findBy(['id' => array_values($authorIds)]);
            foreach ($authors as $u) {
                if ($u instanceof User && $u->id !== null) {
                    $authorsMap[$u->id] = $u;
                }
            }
        }

        $categoriesMap = [];
        if ($categoryIds !== []) {
            $categories = $this->categories->findBy(['id' => array_values($categoryIds)]);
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
