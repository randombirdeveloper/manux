<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogMediaService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostEnricher;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSeoService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use App\View\TemplateEngine;

class BlogPublicController
{
    private BlogPostEnricher $enricher;
    private BlogPostDetailPresenter $detailPresenter;

    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly BlogCategoryService $categoryService,
        private readonly BlogTagRepositoryInterface $tagRepo,
        private readonly BlogCommentService $commentService,
        private readonly BlogStatsService $statsService,
        private readonly BlogSlugService $slugService,
        private readonly BlogSeoService $seoService,
        private readonly BlogSettingsService $settingsService,
        private readonly BlogMediaService $mediaService,
        private readonly TemplateEngine $view,
        ?BlogPostEnricher $enricher = null,
        ?BlogPostDetailPresenter $detailPresenter = null
    ) {
        $this->enricher = $enricher ?? new BlogPostEnricher();
        $this->detailPresenter = $detailPresenter ?? new BlogPostDetailPresenter();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        return $this->renderListingResponse($request, [], __('blog.nav.blog'));
    }

    public function show(Psr7Request $request): Psr7Response
    {
        $layout = $this->resolveLayout($request);
        return $this->detailPresenter->show(
            $request,
            $this->postRepo,
            $this->revisionRepo,
            $this->categoryService,
            $this->tagRepo,
            $this->commentService,
            $this->statsService,
            $this->slugService,
            $this->seoService,
            $this->settingsService,
            $this->enricher,
            $this->view,
            $layout
        );
    }

    public function category(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $slug = (string)($request->getAttribute('slug') ?? ($request->getQueryParams()['slug'] ?? ''));
        $layout = $this->resolveLayout($request);

        $category = $this->categoryService->getBySlug($slug, $tenantId);
        if ($category === null) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($layout));
        }

        $pageTitle = $category->getName() . ' - ' . __('blog.nav.blog');
        return $this->renderListingResponse(
            $request,
            ['category_id' => (int)$category->getId()],
            $pageTitle,
            ['activeCategory' => $category]
        );
    }

    public function tag(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $slug = (string)($request->getAttribute('slug') ?? ($request->getQueryParams()['slug'] ?? ''));
        $layout = $this->resolveLayout($request);

        $tag = $this->tagRepo->findBySlug($slug, $tenantId);
        if ($tag === null) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($layout));
        }

        $pageTitle = '#' . $tag->getName() . ' - ' . __('blog.nav.blog');
        return $this->renderListingResponse(
            $request,
            ['tag_id' => (int)$tag->getId()],
            $pageTitle,
            ['activeTag' => $tag]
        );
    }

    public function author(Psr7Request $request): Psr7Response
    {
        $authorId = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $layout = $this->resolveLayout($request);

        if ($authorId <= 0) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($layout));
        }

        $authorData = $this->enricher->fetchUserData($authorId);
        if ($authorData === null) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($layout));
        }

        $pageTitle = ($authorData['username'] ?? '') . ' - ' . __('blog.nav.blog');
        return $this->renderListingResponse(
            $request,
            ['author_id' => $authorId],
            $pageTitle,
            ['activeAuthor' => $authorData]
        );
    }

    public function streamMedia(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $media = $this->mediaService->getById($id);

        if ($media === null) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404());
        }

        $path = $this->mediaService->getAbsolutePath($media);
        if (!file_exists($path)) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404());
        }

        $content = file_get_contents($path);
        return new Psr7Response(200, [
            'Content-Type' => $media->getMimeType(),
            'Content-Length' => (string)filesize($path),
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ], $content ?: '');
    }

    private function renderListingResponse(
        Psr7Request $request,
        array $filterOverrides,
        string $pageTitle,
        array $extraContext = []
    ): Psr7Response {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $filterData = $this->extractFilterParams($request);
        $page = $filterData['page'];
        $perPage = (int)$this->settingsService->get('posts_per_page', 10, $tenantId);

        $filters = array_merge([
            'status' => BlogPostStatus::PUBLISHED->value,
            'search' => $filterData['search'],
            'scope' => $filterData['scope']->value,
            'order_by' => $filterData['order_by'],
            'category_id' => $filterData['category_id'],
            'tag_id' => $filterData['tag_id'],
            'author_id' => $filterData['author_id'],
            'date_from' => $filterData['date_from'],
            'date_to' => $filterData['date_to'],
        ], $filterOverrides);

        $posts = $this->postRepo->paginate($tenantId, $page, $perPage, $filters);
        $totalCount = $this->postRepo->count($tenantId, $filters);
        $totalPages = max(1, (int)ceil($totalCount / $perPage));

        $this->enricher->enrichPosts($posts, $this->revisionRepo, $this->categoryService, $this->tagRepo);

        $resolvedCategoryId = $filters['category_id'];
        $resolvedTagId = $filters['tag_id'];
        $resolvedAuthorId = $filters['author_id'];

        $categories = $this->categoryService->getAll($tenantId);
        $popularTags = $this->tagRepo->all($tenantId);
        $popularPosts = $this->statsService->getPopularPosts($tenantId, 5, 30);

        $activeCategory = $extraContext['activeCategory'] ?? ($resolvedCategoryId !== null ? $this->categoryService->getById($resolvedCategoryId) : null);
        $activeTag = $extraContext['activeTag'] ?? ($resolvedTagId !== null ? $this->tagRepo->findById($resolvedTagId) : null);
        $activeAuthor = $extraContext['activeAuthor'] ?? ($resolvedAuthorId !== null ? $this->enricher->fetchUserData($resolvedAuthorId) : null);

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.blog::frontend/index', [
            'pageTitle' => $pageTitle,
            'posts' => $posts,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount,
            'search' => $filterData['search'],
            'scope' => $filterData['scope']->value,
            'searchScope' => $filterData['scope'],
            'sort' => $filterData['order_by'],
            'categoryId' => $resolvedCategoryId,
            'tagId' => $resolvedTagId,
            'authorId' => $resolvedAuthorId,
            'dateFrom' => $filterData['date_from'],
            'dateTo' => $filterData['date_to'],
            'categories' => $categories,
            'tags' => $popularTags,
            'popularPosts' => $popularPosts,
            'activeCategory' => $activeCategory,
            'activeTag' => $activeTag,
            'activeAuthor' => $activeAuthor,
        ], $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function resolveLayout(Psr7Request $request): ?string
    {
        $isHtmx = (bool)($request->getAttribute('is_htmx') ?? false);
        $isBoosted = (bool)($request->getAttribute('is_boosted') ?? false);

        return ($isHtmx && !$isBoosted) ? null : 'layouts/main';
    }

    private function extractFilterParams(Psr7Request $request): array
    {
        $params = $request->getQueryParams();
        $search = trim((string)($params['q'] ?? ''));
        $scope = BlogSearchScope::fromOrDefault((string)($params['scope'] ?? ''));
        $orderBy = (string)($params['sort'] ?? 'newest');
        if ($orderBy === 'date') {
            $orderBy = 'newest';
        }

        $dateFrom = !empty($params['date_from']) ? trim((string)$params['date_from']) : null;
        $dateTo = !empty($params['date_to']) ? trim((string)$params['date_to']) : null;
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $dateTo = null;
        }

        return [
            'page' => max(1, (int)($params['page'] ?? 1)),
            'search' => $search,
            'scope' => $scope,
            'order_by' => $orderBy,
            'category_id' => isset($params['category']) && (int)$params['category'] > 0 ? (int)$params['category'] : null,
            'tag_id' => isset($params['tag']) && (int)$params['tag'] > 0 ? (int)$params['tag'] : null,
            'author_id' => isset($params['author']) && (int)$params['author'] > 0 ? (int)$params['author'] : null,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    private function render404(?string $layout = 'layouts/main'): string
    {
        return $this->view->render('errors/content-missing', [
            'title' => __('blog.common.not_found_title'),
            'message' => __('blog.common.not_found_description'),
            'contentType' => 'blog',
            'pageTitle' => __('blog.common.not_found_title'),
        ], $layout ?? 'layouts/main');
    }
}
