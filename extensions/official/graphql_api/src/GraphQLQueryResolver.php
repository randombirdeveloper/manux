<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Core\Container;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class GraphQLQueryResolver
{
    private ?ThreadRepositoryInterface $threads;
    private ?PostRepositoryInterface $posts;
    private ?CategoryRepositoryInterface $categories;
    private ?UserRepositoryInterface $users;
    private array $userCache = [];
    private array $categoryCache = [];

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?PostRepositoryInterface $posts = null,
        ?CategoryRepositoryInterface $categories = null,
        ?UserRepositoryInterface $users = null
    ) {
        $container = class_exists(Container::class) ? Container::getInstance() : null;
        $this->threads = $threads ?? ($container !== null && $container->has(ThreadRepositoryInterface::class) ? $container->get(ThreadRepositoryInterface::class) : null);
        $this->posts = $posts ?? ($container !== null && $container->has(PostRepositoryInterface::class) ? $container->get(PostRepositoryInterface::class) : null);
        $this->categories = $categories ?? ($container !== null && $container->has(CategoryRepositoryInterface::class) ? $container->get(CategoryRepositoryInterface::class) : null);
        $this->users = $users ?? ($container !== null && $container->has(UserRepositoryInterface::class) ? $container->get(UserRepositoryInterface::class) : null);
    }

    public function preloadUsers(array $userIds): array
    {
        $repo = $this->users;
        if ($repo === null || $userIds === []) {
            return $this->userCache;
        }
        $missing = [];
        foreach (array_unique(array_map('intval', $userIds)) as $uid) {
            if ($uid > 0 && !array_key_exists($uid, $this->userCache)) {
                $missing[] = $uid;
            }
        }
        if ($missing !== [] && method_exists($repo, 'findByIds')) {
            foreach ($repo->findByIds($missing) as $user) {
                if ($user instanceof User && $user->id !== null) {
                    $this->userCache[(int)$user->id] = $user;
                }
            }
        }
        foreach ($missing as $uid) {
            if (!array_key_exists($uid, $this->userCache)) {
                $found = $repo->find($uid);
                $this->userCache[$uid] = $found instanceof User ? $found : null;
            }
        }
        return $this->userCache;
    }

    public function preloadCategories(array $categoryIds): array
    {
        $repo = $this->categories;
        if ($repo === null || $categoryIds === []) {
            return $this->categoryCache;
        }
        if ($this->categoryCache === []) {
            foreach ($repo->findAll() as $category) {
                if ($category instanceof Category && $category->id !== null) {
                    $this->categoryCache[(int)$category->id] = $category;
                }
            }
        }
        return $this->categoryCache;
    }

    public function resolveThreads(array $args): array
    {
        $page = max(1, (int)($args['page'] ?? 1));
        $perPage = min(50, max(1, (int)($args['perPage'] ?? 20)));
        $criteria = ['deleted_at' => null];
        if (isset($args['categoryId']) && (int)$args['categoryId'] > 0) {
            $criteria['category_id'] = (int)$args['categoryId'];
        }
        $repo = $this->threads;
        if ($repo === null) {
            return [];
        }
        $threads = $repo->findBy($criteria, ['id' => 'DESC'], $perPage, ($page - 1) * $perPage);
        $userIds = [];
        $categoryIds = [];
        foreach ($threads as $t) {
            if ($t instanceof Thread) {
                $userIds[] = (int)$t->user_id;
                $categoryIds[] = (int)$t->category_id;
            }
        }
        $this->preloadUsers($userIds);
        $this->preloadCategories($categoryIds);

        $results = [];
        foreach ($threads as $t) {
            if ($t instanceof Thread) {
                $results[] = [
                    'id' => (string)$t->id,
                    'title' => $t->title,
                    'slug' => $t->slug,
                    'views' => (int)$t->views,
                    'category_id' => (string)$t->category_id,
                    'user_id' => (string)$t->user_id,
                    'created_at' => (string)$t->created_at,
                ];
            }
        }
        return $results;
    }

    public function resolveThread(array $args): ?array
    {
        $id = (int)($args['id'] ?? 0);
        $slug = (string)($args['slug'] ?? '');
        $repo = $this->threads;
        if ($repo === null) {
            return null;
        }
        $thread = $id > 0 ? $repo->find($id) : ($slug !== '' ? $repo->findBySlug($slug) : null);
        if (!$thread instanceof Thread || $thread->deleted_at !== null) {
            return null;
        }
        return ['id' => (string)$thread->id, 'title' => $thread->title, 'slug' => $thread->slug, 'content' => (string)($thread->content ?? ''), 'views' => (int)$thread->views, 'category_id' => (string)$thread->category_id, 'user_id' => (string)$thread->user_id, 'created_at' => (string)$thread->created_at];
    }

    public function resolveCategories(): array
    {
        $repo = $this->categories;
        if ($repo === null) {
            return [];
        }
        $results = [];
        foreach ($repo->findAll() as $c) {
            if ($c instanceof Category && (int)$c->is_active === 1) {
                $results[] = ['id' => (string)$c->id, 'name' => $c->name, 'slug' => $c->slug, 'description' => (string)($c->description ?? '')];
            }
        }
        return $results;
    }

    public function resolveMe(int $currentUserId): ?array
    {
        if ($currentUserId <= 0) {
            return null;
        }
        $this->preloadUsers([$currentUserId]);
        $user = $this->userCache[$currentUserId] ?? null;
        return $user instanceof User ? ['id' => (string)$user->id, 'username' => $user->username, 'email' => $user->email, 'role_id' => (string)($user->role_id ?? '2'), 'reputation' => (int)($user->reputation ?? 0), 'created_at' => (string)$user->created_at] : null;
    }

    public function resolvePosts(array $args): array
    {
        $threadId = (int)($args['threadId'] ?? 0);
        $page = max(1, (int)($args['page'] ?? 1));
        $perPage = min(50, max(1, (int)($args['perPage'] ?? 20)));
        if ($threadId <= 0) {
            return [];
        }
        $repo = $this->posts;
        if ($repo === null) {
            return [];
        }
        $posts = $repo->findBy(['thread_id' => $threadId, 'deleted_at' => null], ['id' => 'ASC'], $perPage, ($page - 1) * $perPage);
        $userIds = [];
        foreach ($posts as $p) {
            if ($p instanceof Post) {
                $userIds[] = (int)$p->user_id;
            }
        }
        $this->preloadUsers($userIds);

        $results = [];
        foreach ($posts as $p) {
            if ($p instanceof Post) {
                $results[] = ['id' => (string)$p->id, 'thread_id' => (string)$p->thread_id, 'user_id' => (string)$p->user_id, 'content' => $p->content, 'created_at' => (string)$p->created_at];
            }
        }
        return $results;
    }

    public function resolveUser(array $args): ?array
    {
        $id = (int)($args['id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $this->preloadUsers([$id]);
        $user = $this->userCache[$id] ?? null;
        return $user instanceof User ? ['id' => (string)$user->id, 'username' => $user->username, 'displayName' => $user->username, 'avatar' => null, 'createdAt' => (string)$user->created_at] : null;
    }

    public function resolveSearch(array $args): array
    {
        $term = (string)($args['query'] ?? '');
        $repo = $this->threads;
        $results = [];
        if ($term !== '' && $repo !== null) {
            foreach ($repo->findBy(['deleted_at' => null], ['id' => 'DESC'], min(50, max(1, (int)($args['limit'] ?? 20)))) as $t) {
                if ($t instanceof Thread && stripos((string)$t->title, $term) !== false) {
                    $results[] = ['id' => (string)$t->id, 'title' => $t->title, 'content' => (string)$t->content, 'highlight' => $t->title];
                }
            }
        }
        return $results;
    }

    public function resolveActivityFeed(): array
    {
        $repo = $this->threads;
        $items = [];
        if ($repo !== null) {
            foreach ($repo->findBy(['deleted_at' => null], ['id' => 'DESC'], 5) as $t) {
                if ($t instanceof Thread) {
                    $items[] = ['id' => (string)$t->id, 'actorId' => (string)$t->user_id, 'verb' => 'created_thread', 'objectType' => 'thread', 'objectId' => (string)$t->id, 'createdAt' => (string)$t->created_at];
                }
            }
        }
        return ['items' => $items, 'nextCursor' => null, 'hasMore' => false];
    }

    public function resolveCommunities(): array
    {
        $repo = $this->categories;
        $results = [];
        if ($repo !== null) {
            foreach ($repo->findAll() as $c) {
                if ($c instanceof Category && (int)$c->is_active === 1) {
                    $results[] = ['id' => (string)$c->id, 'name' => $c->name, 'slug' => $c->slug, 'description' => (string)($c->description ?? ''), 'visibility' => 'public', 'joinPolicy' => 'open', 'memberCount' => 0];
                }
            }
        }
        return $results;
    }
}
