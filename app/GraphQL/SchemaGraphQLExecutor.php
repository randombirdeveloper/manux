<?php

declare(strict_types=1);

namespace App\GraphQL;

use App\Application\Contracts\GraphQLExecutorInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Repositories\PostRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

final class SchemaGraphQLExecutor implements GraphQLExecutorInterface
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function execute(string $query, array $variables, ServerRequestInterface $request): array
    {
        $cleanQuery = trim($query);
        $currentUserId = $this->resolveCurrentUserId($request);
        $tenantId = (int)($request->getAttribute('tenant_id') ?? 1);

        if (str_starts_with($cleanQuery, 'mutation')) {
            return $this->executeMutation($cleanQuery, $variables, $currentUserId, $tenantId);
        }

        return $this->executeQuery($cleanQuery, $variables, $currentUserId, $tenantId);
    }

    private function executeQuery(string $query, array $variables, int $currentUserId, int $tenantId): array
    {
        $data = [];
        if (preg_match('/threads\s*(?:\(([^)]*)\))?\s*\{([^}]*)\}/s', $query, $m)) {
            $data['threads'] = $this->resolveThreads($m[1] ?? '', $variables);
        }
        if (preg_match('/thread\s*\(([^)]+)\)\s*\{([^}]*)\}/s', $query, $m)) {
            $data['thread'] = $this->resolveThread($m[1], $variables);
        }
        if (preg_match('/categories\s*(?:\(([^)]*)\))?\s*\{([^}]*)\}/s', $query, $m)) {
            $data['categories'] = $this->resolveCategories();
        }
        if (preg_match('/me\s*\{([^}]*)\}/s', $query, $m)) {
            $data['me'] = $this->resolveMe($currentUserId);
        }
        if (preg_match('/posts\s*\(([^)]+)\)\s*\{([^}]*)\}/s', $query, $m)) {
            $data['posts'] = $this->resolvePosts($m[1], $variables);
        }
        return $data;
    }

    private function executeMutation(string $query, array $variables, int $currentUserId, int $tenantId): array
    {
        if ($currentUserId <= 0) {
            $translator = $this->translator ?? new Translator();
            throw new RuntimeException($translator->trans('auth.unauthorized'));
        }

        $data = [];
        if (preg_match('/createThread\s*\(([^)]+)\)/s', $query, $m)) {
            $args = $this->parseArguments($m[1], $variables);
            $title = (string)($args['title'] ?? '');
            $content = (string)($args['content'] ?? '');
            $categoryId = (int)($args['categoryId'] ?? 0);

            if ($title === '' || $content === '' || $categoryId <= 0) {
                $translator = $this->translator ?? new Translator();
                throw new ValidationException(['general' => [$translator->trans('validation.required', ['field' => 'title/content/categoryId'])]]);
            }

            $threads = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
            if ($threads !== null) {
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
                $data['createThread'] = ['id' => (string)($thread->id ?? 0), 'title' => (string)$thread->title, 'slug' => (string)$thread->slug, 'created_at' => (string)$thread->created_at];
            }
        }

        if (preg_match('/createPost\s*\(([^)]+)\)/s', $query, $m)) {
            $args = $this->parseArguments($m[1], $variables);
            $threadId = (int)($args['threadId'] ?? 0);
            $content = (string)($args['content'] ?? '');

            if ($threadId <= 0 || $content === '') {
                $translator = $this->translator ?? new Translator();
                throw new ValidationException(['general' => [$translator->trans('validation.required', ['field' => 'threadId/content'])]]);
            }

            $posts = $this->posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
            if ($posts !== null) {
                $post = new Post();
                $post->thread_id = $threadId;
                $post->user_id = $currentUserId;
                $post->content = $content;
                $post->created_at = date('Y-m-d H:i:s');
                $posts->save($post);
                $data['createPost'] = ['id' => (string)($post->id ?? 0), 'thread_id' => (string)$post->thread_id, 'content' => (string)$post->content, 'created_at' => (string)$post->created_at];
            }
        }

        return $data;
    }

    private function resolveThreads(string $argStr, array $variables): array
    {
        $args = $this->parseArguments($argStr, $variables);
        $page = max(1, (int)($args['page'] ?? 1));
        $perPage = min(50, max(1, (int)($args['perPage'] ?? 20)));
        $criteria = ['deleted_at' => null];
        if (isset($args['categoryId']) && (int)$args['categoryId'] > 0) {
            $criteria['category_id'] = (int)$args['categoryId'];
        }

        $threadsRepo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        if ($threadsRepo === null) {
            return [];
        }

        $results = [];
        foreach ($threadsRepo->findBy($criteria, ['id' => 'DESC'], $perPage, ($page - 1) * $perPage) as $t) {
            if ($t instanceof Thread) {
                $results[] = ['id' => (string)$t->id, 'title' => $t->title, 'slug' => $t->slug, 'views' => (int)$t->views, 'category_id' => (string)$t->category_id, 'user_id' => (string)$t->user_id, 'created_at' => (string)$t->created_at];
            }
        }
        return $results;
    }

    private function resolveThread(string $argStr, array $variables): ?array
    {
        $args = $this->parseArguments($argStr, $variables);
        $id = (int)($args['id'] ?? 0);
        $slug = (string)($args['slug'] ?? '');

        $threadsRepo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        if ($threadsRepo === null) {
            return null;
        }

        $thread = $id > 0 ? $threadsRepo->find($id) : ($slug !== '' ? $threadsRepo->findBySlug($slug) : null);
        if (!$thread instanceof Thread || $thread->deleted_at !== null) {
            return null;
        }

        return ['id' => (string)$thread->id, 'title' => $thread->title, 'slug' => $thread->slug, 'content' => (string)($thread->content ?? ''), 'views' => (int)$thread->views, 'category_id' => (string)$thread->category_id, 'user_id' => (string)$thread->user_id, 'created_at' => (string)$thread->created_at];
    }

    private function resolveCategories(): array
    {
        $categoriesRepo = $this->categories ?? (function_exists('app') && app()->has(CategoryRepositoryInterface::class) ? app(CategoryRepositoryInterface::class) : null);
        if ($categoriesRepo === null) {
            return [];
        }

        $results = [];
        foreach ($categoriesRepo->findAll() as $c) {
            if ($c instanceof Category && (int)$c->is_active === 1) {
                $results[] = ['id' => (string)$c->id, 'name' => $c->name, 'slug' => $c->slug, 'description' => (string)($c->description ?? '')];
            }
        }
        return $results;
    }

    private function resolveMe(int $currentUserId): ?array
    {
        if ($currentUserId <= 0) {
            return null;
        }

        $usersRepo = $this->users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        if ($usersRepo === null) {
            return null;
        }

        $user = $usersRepo->find($currentUserId);
        if (!$user instanceof User) {
            return null;
        }

        return ['id' => (string)$user->id, 'username' => $user->username, 'email' => $user->email, 'role_id' => (string)($user->role_id ?? '2'), 'reputation' => (int)($user->reputation ?? 0), 'created_at' => (string)$user->created_at];
    }

    private function resolvePosts(string $argStr, array $variables): array
    {
        $args = $this->parseArguments($argStr, $variables);
        $threadId = (int)($args['threadId'] ?? 0);
        $page = max(1, (int)($args['page'] ?? 1));
        $perPage = min(50, max(1, (int)($args['perPage'] ?? 20)));

        if ($threadId <= 0) {
            return [];
        }

        $postsRepo = $this->posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
        if ($postsRepo === null) {
            return [];
        }

        $results = [];
        foreach ($postsRepo->findBy(['thread_id' => $threadId, 'deleted_at' => null], ['id' => 'ASC'], $perPage, ($page - 1) * $perPage) as $p) {
            if ($p instanceof Post) {
                $results[] = ['id' => (string)$p->id, 'thread_id' => (string)$p->thread_id, 'user_id' => (string)$p->user_id, 'content' => $p->content, 'created_at' => (string)$p->created_at];
            }
        }
        return $results;
    }

    private function parseArguments(string $argStr, array $variables): array
    {
        $args = [];
        if (trim($argStr) === '') {
            return $args;
        }

        preg_match_all('/(\w+)\s*:\s*(?:\$([a-zA-Z0-9_]+)|"([^"]*)"|([0-9]+(?:\.[0-9]+)?)|(true|false))/s', $argStr, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) {
            $key = $m[1];
            if (!empty($m[2])) {
                $args[$key] = $variables[$m[2]] ?? null;
            } elseif (isset($m[3]) && $m[3] !== '') {
                $args[$key] = $m[3];
            } elseif (isset($m[4]) && $m[4] !== '') {
                $args[$key] = is_numeric($m[4]) ? (str_contains($m[4], '.') ? (float)$m[4] : (int)$m[4]) : $m[4];
            } elseif (isset($m[5]) && $m[5] !== '') {
                $args[$key] = $m[5] === 'true';
            }
        }
        return $args;
    }

    private function resolveCurrentUserId(ServerRequestInterface $request): int
    {
        $uid = $request->getAttribute('user_id') ?? $request->getAttribute('auth_user_id');
        if ($uid !== null && is_numeric($uid) && (int)$uid > 0) {
            return (int)$uid;
        }

        if (function_exists('current_user_id')) {
            $cid = current_user_id();
            if ($cid !== null && (int)$cid > 0) {
                return (int)$cid;
            }
        }

        return 0;
    }
}
