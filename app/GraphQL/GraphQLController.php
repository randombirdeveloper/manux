<?php

declare(strict_types=1);

namespace App\GraphQL;

use App\Application\Contracts\EntityStoreInterface;
use App\Core\Config;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;

class GraphQLController
{
    private EntityStoreInterface $em;
    private LayoutManager $layoutManager;
    private ThemeCustomizer $themeCustomizer;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?LayoutManager $layoutManager = null,
        ?ThemeCustomizer $themeCustomizer = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->layoutManager = $layoutManager ?? new LayoutManager();
        $this->themeCustomizer = $themeCustomizer ?? new ThemeCustomizer();
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        if (Config::get('graphql.enabled', true) === false) {
            return new Psr7Response(403, ['Content-Type' => 'application/json'], (string)json_encode([
                'errors' => [['message' => __('errors.graphql_disabled')]],
            ]));
        }

        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $query = trim((string)($body['query'] ?? ''));
        $variables = is_array($body['variables'] ?? null) ? $body['variables'] : [];

        if ($query === '') {
            return new Psr7Response(400, ['Content-Type' => 'application/json'], (string)json_encode([
                'errors' => [['message' => __('validation.required', ['field' => 'query'])]],
            ]));
        }

        $depth = substr_count($query, '{');
        if ($depth > 10) {
            return new Psr7Response(400, ['Content-Type' => 'application/json'], (string)json_encode([
                'errors' => [['message' => __('errors.query_complexity_exceeded')]],
            ]));
        }

        $selected = array_fill_keys(GraphQLQueryParser::extractSelectedFields($query), true);
        $data = [];

        if (isset($selected['__schema'])) {
            $data['__schema'] = [
                'types' => [
                    ['name' => 'Thread', 'kind' => 'OBJECT'],
                    ['name' => 'Post', 'kind' => 'OBJECT'],
                    ['name' => 'Category', 'kind' => 'OBJECT'],
                ],
                'queryType' => ['name' => 'Query'],
                'mutationType' => ['name' => 'Mutation'],
            ];
        }

        if (isset($selected['threads'])) {
            $threads = $this->em->findAll(Thread::class);
            $data['threads'] = array_map(static function (object $t): array {
                assert($t instanceof Thread);
                return [
                    'id' => $t->id,
                    'title' => $t->title,
                    'slug' => $t->slug,
                    'views' => $t->views,
                ];
            }, $threads);
        }

        if (isset($selected['posts'])) {
            $posts = $this->em->findAll(Post::class);
            $data['posts'] = array_map(static function (object $p): array {
                assert($p instanceof Post);
                return [
                    'id' => $p->id,
                    'content' => $p->content,
                    'thread_id' => $p->thread_id,
                ];
            }, $posts);
        }

        if (isset($selected['categories'])) {
            $categories = $this->em->findAll(Category::class);
            $data['categories'] = array_map(static function (object $c): array {
                assert($c instanceof Category);
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                ];
            }, $categories);
        }

        if (isset($selected['pageLayouts'])) {
            $data['pageLayouts'] = $this->layoutManager->getAllLayouts();
        }

        if (isset($selected['savePageLayout'])) {
            $name = (string)($variables['name'] ?? 'GraphQL Page');
            $slug = (string)($variables['slug'] ?? 'graphql-page');
            $layoutData = is_array($variables['layoutData'] ?? null) ? $variables['layoutData'] : ['sections' => []];

            $id = $this->layoutManager->saveLayout($name, $slug, $layoutData);
            $data['savePageLayout'] = ['id' => $id, 'slug' => $slug, 'status' => 'saved'];
        }

        if (isset($selected['createThread'])) {
            $authUserId = $this->resolveAuthUserId($request);
            if ($authUserId === null) {
                return new Psr7Response(401, ['Content-Type' => 'application/json'], (string)json_encode([
                    'errors' => [['message' => (string)__('errors.unauthorized')]],
                ]));
            }

            $title = (string)($variables['title'] ?? 'GraphQL Thread');
            $content = (string)($variables['content'] ?? 'Created via GraphQL');
            $categoryId = (int)($variables['category_id'] ?? 1);

            $thread = new Thread();
            $thread->title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            $thread->content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
            $thread->category_id = $categoryId;
            $thread->user_id = $authUserId;
            $thread->created_at = date('Y-m-d H:i:s');

            $this->em->persist($thread);
            $this->em->flush();
            $data['createThread'] = ['id' => $thread->id, 'title' => $title, 'status' => 'created'];
        }

        if (isset($selected['createPost'])) {
            $authUserId = $this->resolveAuthUserId($request);
            if ($authUserId === null) {
                return new Psr7Response(401, ['Content-Type' => 'application/json'], (string)json_encode([
                    'errors' => [['message' => (string)__('errors.unauthorized')]],
                ]));
            }

            $threadId = (int)($variables['thread_id'] ?? 1);
            $content = (string)($variables['content'] ?? 'Reply via GraphQL');

            $post = new Post();
            $post->thread_id = $threadId;
            $post->user_id = $authUserId;
            $post->content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
            $post->created_at = date('Y-m-d H:i:s');

            $this->em->persist($post);
            $this->em->flush();
            $data['createPost'] = ['id' => $post->id, 'thread_id' => $threadId, 'status' => 'created'];
        }

        if (isset($selected['updateThemeCustomization'])) {
            $theme = (string)($variables['theme'] ?? 'default');
            $section = (string)($variables['section'] ?? 'colors');
            $key = (string)($variables['key'] ?? 'primary');
            $val = (string)($variables['value'] ?? '#0284c7');

            $this->themeCustomizer->saveCustomization($theme, $section, $key, $val);
            $data['updateThemeCustomization'] = ['theme' => $theme, 'status' => 'updated'];
        }

        return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
            'data' => $data,
        ]));
    }

    private function resolveAuthUserId(Psr7Request $request): ?int
    {
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        if ($userId > 0) {
            return $userId;
        }

        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if (str_starts_with($authHeader, 'Bearer ')) {
            $token = substr($authHeader, 7);
            if (class_exists(\App\Auth\PersonalAccessToken::class)) {
                $patService = new \App\Auth\PersonalAccessToken($this->em);
                $tokenInfo = $patService->verifyToken($token);
                if (is_array($tokenInfo) && !empty($tokenInfo['user_id'])) {
                    return (int)$tokenInfo['user_id'];
                }
            }
            if (class_exists(\App\Auth\JwtManager::class)) {
                $jwt = new \App\Auth\JwtManager();
                $payload = $jwt->validateToken($token);
                if (is_array($payload) && !empty($payload['sub'])) {
                    return (int)$payload['sub'];
                }
            }
        }

        return null;
    }
}
