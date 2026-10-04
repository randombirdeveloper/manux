<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Repositories\PostRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;

final class GraphQLQueryResolver
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?UserRepositoryInterface $users = null
    ) {
    }

    public function resolveThreads(array $args): array
    {
        $page = max(1, (int)($args['page'] ?? 1));
        $perPage = min(50, max(1, (int)($args['perPage'] ?? 20)));
        $criteria = ['deleted_at' => null];
        if (isset($args['categoryId']) && (int)$args['categoryId'] > 0) {
            $criteria['category_id'] = (int)$args['categoryId'];
        }
        $repo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        if ($repo === null) {
            return [];
        }
        $results = [];
        foreach ($repo->findBy($criteria, ['id' => 'DESC'], $perPage, ($page - 1) * $perPage) as $t) {
            if ($t instanceof Thread) {
                $results[] = ['id' => (string)$t->id, 'title' => $t->title, 'slug' => $t->slug, 'views' => (int)$t->views, 'category_id' => (string)$t->category_id, 'user_id' => (string)$t->user_id, 'created_at' => (string)$t->created_at];
            }
        }
        return $results;
    }

    public function resolveThread(array $args): ?array
    {
        $id = (int)($args['id'] ?? 0);
        $slug = (string)($args['slug'] ?? '');
        $repo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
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
        $repo = $this->categories ?? (function_exists('app') && app()->has(CategoryRepositoryInterface::class) ? app(CategoryRepositoryInterface::class) : null);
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
        $repo = $this->users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        $user = $repo?->find($currentUserId);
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
        $repo = $this->posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
        if ($repo === null) {
            return [];
        }
        $results = [];
        foreach ($repo->findBy(['thread_id' => $threadId, 'deleted_at' => null], ['id' => 'ASC'], $perPage, ($page - 1) * $perPage) as $p) {
            if ($p instanceof Post) {
                $results[] = ['id' => (string)$p->id, 'thread_id' => (string)$p->thread_id, 'user_id' => (string)$p->user_id, 'content' => $p->content, 'created_at' => (string)$p->created_at];
            }
        }
        return $results;
    }

    public function resolveUser(array $args): ?array
    {
        $id = (int)($args['id'] ?? 0);
        $repo = $this->users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        $user = $id > 0 ? $repo?->find($id) : null;
        return $user instanceof User ? ['id' => (string)$user->id, 'username' => $user->username, 'displayName' => $user->username, 'avatar' => null, 'createdAt' => (string)$user->created_at] : null;
    }

    public function resolveSearch(array $args): array
    {
        $term = (string)($args['query'] ?? '');
        $repo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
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
        $repo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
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
        $repo = $this->categories ?? (function_exists('app') && app()->has(CategoryRepositoryInterface::class) ? app(CategoryRepositoryInterface::class) : null);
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
