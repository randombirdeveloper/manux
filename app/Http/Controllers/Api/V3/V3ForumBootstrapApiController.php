<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V3;

use App\Api\resources\CategoryResource;
use App\Core\Container;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\View\Theme\ThemePresetManager;
use App\View\Theme\ThemeSettingsSchema;
use App\View\Theme\ThemeTokenResolver;
use App\View\ThemeManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class V3ForumBootstrapApiController extends V3BaseApiController
{
    private ?CategoryRepositoryInterface $categories;
    private ?ThreadRepositoryInterface $threads;
    private ThemeManager $themeManager;
    private ThemeTokenResolver $tokenResolver;
    private ThemePresetManager $presetManager;
    private ThemeSettingsSchema $settingsSchema;

    public function __construct(
        ?CategoryRepositoryInterface $categories = null,
        ?ThreadRepositoryInterface $threads = null,
        ?ThemeManager $themeManager = null,
        ?ThemeTokenResolver $tokenResolver = null,
        ?ThemePresetManager $presetManager = null,
        ?ThemeSettingsSchema $settingsSchema = null
    ) {
        $container = Container::getInstance();
        $this->categories = $categories ?? ($container->has(CategoryRepositoryInterface::class) ? $container->get(CategoryRepositoryInterface::class) : null);
        $this->threads = $threads ?? ($container->has(ThreadRepositoryInterface::class) ? $container->get(ThreadRepositoryInterface::class) : null);
        $this->themeManager = $themeManager ?? $container->get(ThemeManager::class);
        $this->tokenResolver = $tokenResolver ?? $container->get(ThemeTokenResolver::class);
        $this->presetManager = $presetManager ?? $container->get(ThemePresetManager::class);
        $this->settingsSchema = $settingsSchema ?? $container->get(ThemeSettingsSchema::class);
    }

    public function bootstrap(ServerRequestInterface $request): ResponseInterface
    {
        $queryParams = $request->getQueryParams();
        $requestedTheme = isset($queryParams['theme']) ? trim((string)$queryParams['theme']) : '';
        $activeTheme = $requestedTheme !== '' ? $requestedTheme : $this->themeManager->getActiveTheme();

        $tokens = $this->tokenResolver->resolve($activeTheme);
        $cssVariables = $this->tokenResolver->cssVariables($tokens);

        $allCategories = $this->categories !== null ? $this->categories->findAll() : [];
        $recentThreadsRaw = $this->threads !== null ? $this->threads->findBy([], ['id' => 'DESC'], 5, 0) : [];
        $recentThreads = [];
        foreach ($recentThreadsRaw as $thread) {
            if (!$thread instanceof Thread) {
                continue;
            }
            $recentThreads[] = $this->mapThreadSummary($thread);
        }

        $resolvedUserId = $this->resolveAuthenticatedUserId($request);

        $payload = [
            'theme' => [
                'active' => $activeTheme,
                'tokens' => $tokens,
                'css_variables' => $cssVariables,
                'presets' => $this->presetManager->getAvailablePresets(),
                'schema' => $this->settingsSchema->schema($activeTheme),
            ],
            'categories' => CategoryResource::collection($allCategories),
            'recent_threads' => $recentThreads,
            'stats' => [
                'categories_count' => count($allCategories),
                'threads_count' => $this->threads !== null ? $this->threads->count() : count($recentThreads),
            ],
            'principal' => [
                'authenticated' => $resolvedUserId > 0,
                'user_id' => $resolvedUserId > 0 ? $resolvedUserId : null,
            ],
        ];

        return $this->jsonV3(
            $payload,
            200,
            [
                'theme_contract' => 'v5',
            ],
            [
                'self' => '/api/v3/bootstrap',
                'categories' => '/api/v3/categories',
                'threads' => '/api/v3/threads',
            ]
        );
    }

    public function categories(ServerRequestInterface $request): ResponseInterface
    {
        $allCategories = $this->categories !== null ? $this->categories->findAll() : [];
        $mapped = CategoryResource::collection($allCategories);

        return $this->jsonV3(
            $mapped,
            200,
            [
                'pagination' => [
                    'total' => count($mapped),
                    'limit' => count($mapped),
                    'offset' => 0,
                    'has_more' => false,
                    'next_cursor' => null,
                ],
            ],
            [
                'self' => '/api/v3/categories',
                'bootstrap' => '/api/v3/bootstrap',
            ]
        );
    }

    public function showCategory(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $rawIdentifier = isset($args['id']) ? trim((string)$args['id']) : '';
        $category = null;

        if ($this->categories !== null && $rawIdentifier !== '') {
            if (ctype_digit($rawIdentifier)) {
                $category = $this->categories->find((int)$rawIdentifier);
            } else {
                $category = $this->categories->findBySlug($rawIdentifier);
            }
        }

        if (!$category instanceof Category) {
            return $this->errorV3('errors.not_found', 404);
        }

        $categoryThreadsRaw = $this->threads !== null
            ? $this->threads->findBy(['category_id' => (int)$category->id], ['id' => 'DESC'], 20, 0)
            : [];
        $recentThreads = [];
        foreach ($categoryThreadsRaw as $thread) {
            if (!$thread instanceof Thread) {
                continue;
            }
            $recentThreads[] = $this->mapThreadSummary($thread);
        }

        $data = CategoryResource::toArray($category);
        $data['recent_threads'] = $recentThreads;

        return $this->jsonV3(
            $data,
            200,
            [],
            [
                'self' => '/api/v3/categories/' . (int)$category->id,
                'threads' => '/api/v3/threads?category_id=' . (int)$category->id,
                'web_url' => route_path('categories.show', ['slug' => (string)$category->slug, 'id' => (string)$category->id]),
            ]
        );
    }

    private function mapThreadSummary(Thread $thread): array
    {
        return [
            'id' => $thread->id,
            'category_id' => $thread->category_id,
            'user_id' => $thread->user_id,
            'title' => $thread->title,
            'slug' => $thread->slug,
            'is_pinned' => (bool)$thread->is_pinned,
            'is_locked' => (bool)$thread->is_locked,
            'is_solved' => (bool)$thread->is_solved,
            'views' => $thread->views_count ?? 0,
            'replies' => $thread->posts_count ?? 0,
            'created_at' => $thread->created_at,
        ];
    }
}
