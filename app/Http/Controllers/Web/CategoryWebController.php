<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Category;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\CategorySlugAliasRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Settings\SettingsSchemaManager;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\PageBuilder\PageType;
use App\View\TemplateEngine;
use App\View\ViewModels\ThreadListItemView;

class CategoryWebController
{
    private CategoryRepositoryInterface $categories;
    private ThreadRepositoryInterface $threads;
    private Translator $translator;
    private TemplateEngine $view;
    private ?ThreadPrefixRepositoryInterface $prefixes;
    private ?SettingsSchemaManager $settings;
    private ?UserRepositoryInterface $users;
    private ?PostRepositoryInterface $posts;
    private ?PrincipalAuthorizationInterface $authorization;
    private PageBuilderRenderer $renderer;
    private ?CategorySlugAliasRepositoryInterface $slugAliases;

    public function __construct(
        ?CategoryRepositoryInterface $categories = null,
        ?ThreadRepositoryInterface $threads = null,
        ?Translator $translator = null,
        ?TemplateEngine $view = null,
        ?ThreadPrefixRepositoryInterface $prefixes = null,
        ?SettingsSchemaManager $settings = null,
        ?UserRepositoryInterface $users = null,
        ?PostRepositoryInterface $posts = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?PageBuilderRenderer $renderer = null,
        ?CategorySlugAliasRepositoryInterface $slugAliases = null
    ) {
        $this->categories = $categories ?? app(CategoryRepositoryInterface::class);
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->prefixes = $prefixes ?? (function_exists('app') && app()->has(ThreadPrefixRepositoryInterface::class) ? app(ThreadPrefixRepositoryInterface::class) : null);
        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : null);
        $this->users = $users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        $this->posts = $posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
        $this->renderer = $renderer ?? (function_exists('app') && app()->has(PageBuilderRenderer::class) ? app(PageBuilderRenderer::class) : new PageBuilderRenderer());
        $this->slugAliases = $slugAliases ?? (function_exists('app') && app()->has(CategorySlugAliasRepositoryInterface::class) ? app(CategorySlugAliasRepositoryInterface::class) : null);
    }

    public function show(Psr7Request $request, string|int $slug = '', string|int|null $id = null): Psr7Response
    {
        $rawTarget = ($id !== null && (string)$id !== '') ? (string)$id : (string)$slug;
        $category = null;

        if (ctype_digit($rawTarget) && (int)$rawTarget > 0) {
            $category = $this->categories->find((int)$rawTarget);
        }

        if (!$category instanceof Category && $rawTarget !== '') {
            $category = $this->categories->findBySlug($rawTarget);
        }

        if (!$category instanceof Category && $this->slugAliases !== null && $rawTarget !== '') {
            $matchedCatId = $this->slugAliases->findCategoryByAlias($rawTarget);
            if ($matchedCatId !== null && $matchedCatId > 0) {
                $currentCat = $this->categories->find($matchedCatId);
                if ($currentCat instanceof Category) {
                    $canonicalSlug = !empty($currentCat->slug) ? $currentCat->slug : (string)$currentCat->id;
                    $targetUrl = (function_exists('route_path') ? route_path('categories.index') : '/categories') . '/' . rawurlencode($canonicalSlug);
                    $queryParams = $request->getQueryParams();
                    if (!empty($queryParams)) {
                        $targetUrl .= '?' . http_build_query($queryParams);
                    }
                    return new Psr7Response(301, [
                        'Location' => $targetUrl,
                        'Cache-Control' => 'no-cache, private',
                    ], '');
                }
            }
        }

        if (!$category instanceof Category || !empty($category->deleted_at)) {
            $notFoundMsg = $this->translator->trans('messages.category_missing_desc');
            $html = $this->view->render('errors/content-missing', [
                'title' => $this->translator->trans('messages.not_found_404'),
                'message' => $notFoundMsg,
                'contentType' => 'category',
                'pageTitle' => $this->translator->trans('messages.not_found_404'),
            ], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $canonicalSlug = !empty($category->slug) ? $category->slug : (string)$category->id;
        $requestPath = (string)parse_url((string)$request->getUri(), PHP_URL_PATH);
        $canonicalUrl = function_exists('route_path') ? route_path('categories.show', ['slug' => $canonicalSlug, 'id' => (string)$category->id]) : ('/categories/' . rawurlencode($canonicalSlug));
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);

        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || strtolower($request->getHeaderLine('HX-History-Restore-Request')) === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true'
            || $isHistoryRestore;
        $isHtmxPartial = ((bool)$request->getAttribute('is_htmx', false) || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        if (!$isHtmxPartial && rtrim($requestPath, '/') !== rtrim($canonicalPath, '/') && $rawTarget !== $canonicalSlug && $rawTarget !== (string)$category->id && !empty($category->slug)) {
            $targetUrl = $canonicalPath;
            $queryParams = $request->getQueryParams();
            if (!empty($queryParams)) {
                $targetUrl .= '?' . http_build_query($queryParams);
            }
            return new Psr7Response(301, [
                'Location' => $targetUrl,
                'Cache-Control' => 'no-cache, private',
            ], '');
        }

        if (!$category->is_active) {
            $currentUserId = current_user_id() ?? 0;
            $canManage = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::CATEGORY_MANAGE);
            if (!$canManage) {
                $html = $this->view->render('errors/content-missing', [
                    'title' => $this->translator->trans('errors.forbidden'),
                    'message' => $this->translator->trans('auth.forbidden'),
                    'contentType' => 'category',
                    'pageTitle' => $this->translator->trans('errors.forbidden'),
                ], 'layouts/main');
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
            }
        }

        $params = $request->getQueryParams();
        $currentUserId = current_user_id() ?? 0;
        if (!empty($params['mine']) && (string)$params['mine'] === '1' && $currentUserId <= 0) {
            $fullUri = (string)$request->getUri();
            $targetPath = $fullUri !== '' ? $fullUri : route('categories.show', ['slug' => $category->slug, 'id' => (string)$category->id]);
            $loginUrl = route('login') . '?return_to=' . urlencode($targetPath);
            return new Psr7Response(302, ['Location' => $loginUrl], '');
        }

        $canManage = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE);
        $perPage = \App\Services\ThreadListEnricher::resolvePerPage($this->settings);

        $catPrefixes = $this->prefixes !== null ? $this->prefixes->findForCategory((int)$category->id) : [];
        if (empty($catPrefixes) && $this->prefixes !== null) {
            $catPrefixes = $this->prefixes->findAll();
        }

        $entityStore = method_exists($this->threads, 'getEntityStore') ? $this->threads->getEntityStore() : null;
        $queryService = new \App\Services\DiscussionQueryService(
            entityStore: $entityStore,
            threads: $this->threads,
            posts: $this->posts,
            prefixes: $this->prefixes,
            categories: $this->categories
        );

        $queryResult = $queryService->paginateDiscussions(
            queryParams: $params,
            fixedCategoryId: (int)$category->id,
            currentUserId: $currentUserId,
            canManage: $canManage,
            perPage: $perPage
        );

        $pinnedCriteria = ['category_id' => (int)$category->id, 'is_pinned' => 1];
        if (!$canManage) {
            $pinnedCriteria['is_private'] = 0;
        }
        $pinnedThreads = $this->threads->findBy($pinnedCriteria, ['created_at' => 'DESC'], 50);
        if (!$canManage) {
            $pinnedThreads = array_values(array_filter($pinnedThreads, static fn ($t): bool => !(bool)($t->is_private ?? false)));
        }

        $pinnedViews = \App\Services\ThreadListEnricher::enrich(
            $pinnedThreads,
            $this->translator,
            $this->users,
            $this->prefixes,
            $this->posts
        );
        $threadViews = \App\Services\ThreadListEnricher::enrich(
            $queryResult->threads,
            $this->translator,
            $this->users,
            $this->prefixes,
            $this->posts
        );

        $pinnedIds = array_map(static fn ($t): int => (int)(is_object($t) ? ($t->id ?? 0) : ($t['id'] ?? 0)), $pinnedViews);
        $nonPinnedThreadViews = array_values(array_filter($threadViews, static fn ($t): bool => !in_array((int)(is_object($t) ? ($t->id ?? 0) : ($t['id'] ?? 0)), $pinnedIds, true)));
        $combinedThreads = array_merge($pinnedViews, $nonPinnedThreadViews);

        $subcategories = $this->categories->findBy(['parent_id' => (int)$category->id, 'is_active' => 1]);
        $canCreateThread = $currentUserId > 0 && ($this->authorization === null || $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_CREATE));

        $contextData = [
            'category' => $category,
            'subcategories' => $subcategories,
            'pinned_threads' => $pinnedViews,
            'threads' => $nonPinnedThreadViews,
            'title' => localized_value($category->name),
            'prefixes' => $catPrefixes,
            'selectedPrefixId' => $queryResult->prefixId ?? 0,
            'selectedStatus' => $queryResult->statusFilter?->value ?? '',
            'selectedSort' => $queryResult->sortMode->value,
            'queryResult' => $queryResult,
            'can_create_thread' => $canCreateThread,
            'pagination' => $queryResult->toPaginationArray(),
        ];

        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || strtolower($request->getHeaderLine('HX-History-Restore-Request')) === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true'
            || $isHistoryRestore;
        $isHtmxPartial = ((bool)$request->getAttribute('is_htmx', false) || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        if ($isHtmxPartial) {
            $threadListComp = new \App\View\Components\Forum\ThreadListComponent();
            $html = $threadListComp->render([
                'category_id' => (int)$category->id,
                'show_filters' => true,
                'limit' => $perPage,
            ], $contextData);
            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $html = $this->renderer->renderPageType(
            PageType::CATEGORY_DETAIL,
            $contextData,
            'category-' . $category->id
        );

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
