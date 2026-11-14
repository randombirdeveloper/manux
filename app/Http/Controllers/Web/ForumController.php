<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Enums\HtmxHeader;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\DataBinding\CategoryDataProvider;
use App\View\DataBinding\ThreadDataProvider;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\PageBuilder\PageType;
use App\View\TemplateEngine;

class ForumController
{
    private PageBuilderRenderer $renderer;
    private ThreadDataProvider $threadProvider;
    private CategoryDataProvider $categoryProvider;
    private TemplateEngine $view;

    public function __construct(
        ?PageBuilderRenderer $renderer = null,
        ?ThreadDataProvider $threadProvider = null,
        ?CategoryDataProvider $categoryProvider = null,
        ?TemplateEngine $view = null
    ) {
        $this->renderer = $renderer ?? (function_exists('app') && app()->has(PageBuilderRenderer::class) ? app(PageBuilderRenderer::class) : new PageBuilderRenderer());
        $this->threadProvider = $threadProvider ?? (function_exists('app') && app()->has(ThreadDataProvider::class) ? app(ThreadDataProvider::class) : new ThreadDataProvider());
        $this->categoryProvider = $categoryProvider ?? (function_exists('app') && app()->has(CategoryDataProvider::class) ? app(CategoryDataProvider::class) : new CategoryDataProvider());
        $this->view = $view ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $page = max(1, (int)($request->getQueryParams()['page'] ?? 1));
        $threads = $this->threadProvider->getData(['limit' => 10, 'offset' => ($page - 1) * 10, 'enrich' => true]);
        $hasMore = count($threads) === 10;
        $routeName = (string)($request->getAttribute('route_name') ?? '');
        $path = '/' . trim($request->getUri()->getPath(), '/');
        $categoriesPaths = [];
        if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
            $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
            $def = $catalog->get('categories.index');
            if ($def !== null) {
                foreach ($catalog->getPathResolver()->resolveRegistrationPaths($def) as $rp) {
                    $categoriesPaths[] = '/' . trim($rp, '/');
                }
            }
        }
        $isCategories = ($routeName === 'categories.index') || in_array($path, $categoriesPaths, true);

        $htmx = HtmxRequestContext::fromRequest($request);

        $isEligibleGuest = !$htmx->isHtmx && !$htmx->isBoostedNavigation() && $page === 1;
        $currentUserId = function_exists('current_user_id') ? (current_user_id() ?? 0) : 0;
        $cacheKey = null;

        if ($isEligibleGuest && $currentUserId === 0) {
            $locale = function_exists('current_locale') ? (string)current_locale() : 'tr';
            $theme = function_exists('app') && app()->has(\App\View\ThemeManager::class) ? app(\App\View\ThemeManager::class)->getActiveTheme() : 'default';
            $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
            $cacheKey = 'page:home:v3:' . $tenantId . ':' . $locale . ':' . $theme . ':' . ($isCategories ? 'categories' : 'home');
            if (function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
                try {
                    $cached = app(\App\Cache\HybridCacheManager::class)->get($cacheKey);
                    if (is_string($cached) && $cached !== '') {
                        $currentNonce = function_exists('csp_nonce') ? csp_nonce() : '';
                        if ($currentNonce !== '') {
                            $cached = (string)preg_replace('/nonce=["\'][a-f0-9]{16,64}["\']/i', 'nonce="' . $currentNonce . '"', $cached);
                            $cached = (string)preg_replace('/"inline(Script|Style)Nonce":"[a-f0-9]{16,64}"/i', '"inline$1Nonce":"' . $currentNonce . '"', $cached);
                        }
                        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $cached);
                    }
                } catch (\Throwable $e) {
                    $cached = null;
                }
            }
        }

        if (!$isCategories && $htmx->isFragment()) {
            $html = $this->view->render('threads/page', [
                'threads' => $threads,
                'page' => $page,
                'hasMore' => $hasMore,
            ]);
            $currentPath = $request->getUri()->getPath();
            return new Psr7Response(200, [
                'Content-Type' => 'text/html; charset=utf-8',
                HtmxHeader::PushUrl->value => ($currentPath !== '' ? $currentPath : route('forum.index')) . '?page=' . $page,
            ], $html);
        }

        $categories = $isCategories
            ? $this->categoryProvider->getData(['scope' => 'all'])
            : $this->categoryProvider->getData(['showcase' => true]);

        $contextData = [
            'threads' => $threads,
            'categories' => $categories,
            'is_categories' => $isCategories,
            'thread_page' => $page,
            'has_more_threads' => $hasMore,
        ];

        $pageType = $isCategories ? PageType::CATEGORIES_INDEX : PageType::HOME;
        if ($isCategories) {
            $contextData['title'] = (string)__('theme.sidebar_nav.categories');
        }
        $html = $this->renderer->renderPageType($pageType, $contextData);
        if ($cacheKey !== null && function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)) {
            try {
                app(\App\Cache\HybridCacheManager::class)->set($cacheKey, $html, 60, ['threads', 'categories', 'page_layouts', 'page_home']);
            } catch (\Throwable $e) {
                $cacheKey = null;
            }
        }

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}
