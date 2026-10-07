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

    public function show(Psr7Request $request, string|int $slug = '', ?int $id = null): Psr7Response
    {
        $target = ($id !== null && $id > 0) ? $id : $slug;
        if (is_numeric($target) && (int)$target > 0) {
            $category = $this->categories->find((int)$target);
        } else {
            $category = $this->categories->findBySlug((string)$target);
        }

        if (!$category instanceof Category) {
            if ($this->slugAliases !== null) {
                $matchedCatId = $this->slugAliases->findCategoryByAlias((string)$target);
                if ($matchedCatId !== null && $matchedCatId > 0) {
                    $currentCat = $this->categories->find($matchedCatId);
                    if ($currentCat instanceof Category) {
                        $canonicalSlug = !empty($currentCat->slug) ? $currentCat->slug : (string)$currentCat->id;
                        $targetUrl = route_path('categories.index') . '/' . rawurlencode($canonicalSlug);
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

            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if (!$category->is_active) {
            $currentUserId = current_user_id() ?? 0;
            $canManage = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::CATEGORY_MANAGE);
            if (!$canManage) {
                $html = $this->view->render('errors/403', [
                    'pageTitle' => $this->translator->trans('errors.forbidden'),
                    'pageContent' => $this->translator->trans('auth.forbidden'),
                ]);
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
            }
        }

        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $prefixId = isset($params['prefix']) && (int)$params['prefix'] > 0 ? (int)$params['prefix'] : null;

        $perPage = \App\Services\ThreadListEnricher::resolvePerPage($this->settings);
        $offset = ($page - 1) * $perPage;

        $criteria = ['category_id' => (int)$category->id];
        $currentUserId = current_user_id() ?? 0;
        $canManage = $this->authorization !== null && $currentUserId > 0 && $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_MANAGE);
        if (!$canManage) {
            $criteria['is_private'] = 0;
        }
        if ($prefixId !== null) {
            $criteria['prefix_id'] = $prefixId;
        }

        $pinnedCriteria = $criteria;
        $pinnedCriteria['is_pinned'] = 1;
        $pinnedThreads = $this->threads->findBy($pinnedCriteria, ['created_at' => 'DESC'], 50);
        if (!$canManage) {
            $pinnedThreads = array_values(array_filter($pinnedThreads, static fn ($t): bool => !(bool)($t->is_private ?? false)));
        }

        $normalCriteria = $criteria;
        $normalCriteria['is_pinned'] = 0;
        $totalThreads = $this->threads->count($normalCriteria);
        $totalPages = max(1, (int)ceil($totalThreads / $perPage));
        $threads = $this->threads->findBy($normalCriteria, ['created_at' => 'DESC'], $perPage, $offset);
        if (!$canManage) {
            $threads = array_values(array_filter($threads, static fn ($t): bool => !(bool)($t->is_private ?? false)));
        }

        $prefixes = $this->prefixes !== null ? $this->prefixes->findAll() : [];
        $pinnedViews = \App\Services\ThreadListEnricher::enrich(
            $pinnedThreads,
            $this->translator,
            $this->users,
            $this->prefixes,
            $this->posts
        );
        $threadViews = \App\Services\ThreadListEnricher::enrich(
            $threads,
            $this->translator,
            $this->users,
            $this->prefixes,
            $this->posts
        );

        $subcategories = $this->categories->findBy(['parent_id' => (int)$category->id, 'is_active' => 1]);

        $canCreateThread = $currentUserId > 0 && ($this->authorization === null || $this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::THREAD_CREATE));

        $contextData = [
            'category' => $category,
            'subcategories' => $subcategories,
            'pinned_threads' => $pinnedViews,
            'threads' => $threadViews,
            'title' => $category->name,
            'prefixes' => $prefixes,
            'selectedPrefixId' => $prefixId ?? 0,
            'can_create_thread' => $canCreateThread,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $totalThreads,
                'totalPages' => $totalPages,
                'offset' => $offset,
            ],
        ];

        $html = $this->renderer->renderPageType(
            PageType::CATEGORY_DETAIL,
            $contextData,
            'category-' . $category->id
        );

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
