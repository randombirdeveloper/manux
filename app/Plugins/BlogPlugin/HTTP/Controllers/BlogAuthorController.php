<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\RedirectResponse;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogMediaService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\View\TemplateEngine;

class BlogAuthorController
{
    private readonly BlogAuthorDataResolver $userResolver;

    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly BlogPostService $postService,
        private readonly BlogCategoryService $categoryService,
        private readonly BlogTagService $tagService,
        private readonly BlogSettingsService $settingsService,
        private readonly BlogMediaService $mediaService,
        private readonly TemplateEngine $view,
        ?BlogAuthorDataResolver $userResolver = null
    ) {
        $this->userResolver = $userResolver ?? new BlogAuthorDataResolver();
    }

    public function myPosts(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        if ($user === null) {
            return new RedirectResponse(route('login'));
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 15;

        $filters = [
            'author_id' => (int)$user['id'],
            'include_deleted' => false,
        ];

        $posts = $this->postRepo->paginate($tenantId, $page, $perPage, $filters);
        $totalCount = $this->postRepo->count($tenantId, $filters);
        $totalPages = max(1, (int)ceil($totalCount / $perPage));

        foreach ($posts as $post) {
            if ($post instanceof BlogPost) {
                $revId = $post->getCurrentRevisionId() ?? $post->getPublishedRevisionId() ?? $post->getLiveRevisionId();
                if ($revId !== null) {
                    $rev = $this->revisionRepo->findById($revId);
                    $post->setCurrentRevision($rev);
                    $catIds = $this->revisionRepo->getCategoryIds($revId);
                    $categories = array_values(array_filter(array_map(fn (int $cid) => $this->categoryService->getById($cid), $catIds)));
                    $post->setCategories($categories);
                }
            }
        }

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.blog::author/my_posts', [
            'pageTitle' => __('blog.author.my_articles'),
            'posts' => $posts,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount,
            'user' => $user,
        ], $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        if ($user === null) {
            return new RedirectResponse(route('login'));
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $categories = $this->categoryService->getAll($tenantId);
        $tags = $this->tagService->getAll($tenantId);

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.blog::author/editor', [
            'pageTitle' => __('blog.editor.new_article'),
            'post' => null,
            'revision' => null,
            'categories' => $categories,
            'tags' => $tags,
            'selectedCategoryIds' => [],
            'selectedTagNames' => [],
            'user' => $user,
            'isNew' => true,
        ], $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function edit(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        if ($user === null) {
            return new RedirectResponse(route('login'));
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $layout = $this->resolveLayout($request);

        $post = $this->postRepo->findById($id);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($layout));
        }

        $isModerator = in_array((int)($user['role_id'] ?? 0), [1, 3], true);
        if ($post->getAuthorId() !== (int)$user['id'] && !$isModerator) {
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $this->render403($layout));
        }

        $revId = $post->getCurrentRevisionId() ?? $post->getPublishedRevisionId();
        $revision = $revId !== null ? $this->revisionRepo->findById($revId) : null;

        $categories = $this->categoryService->getAll($tenantId);
        $tags = $this->tagService->getAll($tenantId);

        $selectedCategoryIds = $revId !== null ? $this->revisionRepo->getCategoryIds($revId) : [];
        $selectedTagIds = $revId !== null ? $this->revisionRepo->getTagIds($revId) : [];

        $selectedTagNames = [];
        foreach ($selectedTagIds as $tid) {
            $tag = $this->tagService->getById($tid);
            if ($tag !== null) {
                $selectedTagNames[] = $tag->getName();
            }
        }

        $html = $this->view->render('plugin.blog::author/editor', [
            'pageTitle' => __('blog.editor.edit_article'),
            'post' => $post,
            'revision' => $revision,
            'categories' => $categories,
            'tags' => $tags,
            'selectedCategoryIds' => $selectedCategoryIds,
            'selectedTagNames' => $selectedTagNames,
            'user' => $user,
            'isNew' => false,
        ], $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function save(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        if ($user === null) {
            return new RedirectResponse(route('login'));
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();
        $postId = isset($body['post_id']) && (int)$body['post_id'] > 0 ? (int)$body['post_id'] : null;

        $tagsInput = (string)($body['tags'] ?? '');
        $tagEntities = $this->tagService->parseAndSync($tagsInput, $tenantId);
        $tagIds = array_map(fn ($t) => $t->getId(), $tagEntities);

        if ($postId !== null) {
            $existingPost = $this->postRepo->findById($postId);
            if ($existingPost === null || $existingPost->getTenantId() !== $tenantId) {
                return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($this->resolveLayout($request)));
            }
            $isModerator = in_array((int)($user['role_id'] ?? 0), [1, 3], true);
            if ($existingPost->getAuthorId() !== (int)$user['id'] && !$isModerator) {
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $this->render403($this->resolveLayout($request)));
            }
        }

        $data = [
            'title' => $this->encodeField($body['title'] ?? ''),
            'content' => $this->encodeField($body['content'] ?? ''),
            'excerpt' => $this->encodeField($body['excerpt'] ?? ''),
            'cover_image_path' => !empty($body['cover_image_path']) ? (string)$body['cover_image_path'] : null,
            'category_ids' => isset($body['category_ids']) && is_array($body['category_ids']) ? array_map('intval', $body['category_ids']) : [],
            'tag_ids' => $tagIds,
            'version' => isset($body['version']) ? (int)$body['version'] : null,
            'is_ai_generated' => !empty($body['is_ai_generated']),
        ];

        $saveAction = (string)($body['save_action'] ?? 'draft');
        $canPublish = in_array((int)($user['role_id'] ?? 0), [1, 3], true)
            || (function_exists('current_user_has_capability') && current_user_has_capability('blog.publish', (int)$user['id']));

        if ($postId === null) {
            $post = $this->postService->createPost($data, (int)$user['id'], $tenantId);
            $postId = (int)$post->getId();
            $revId = $post->getCurrentRevisionId();
        } else {
            $rev = $this->postService->updateDraft($postId, $data, (int)$user['id'], $tenantId);
            $revId = $rev->getId();
        }

        if ($saveAction === 'publish') {
            if ($canPublish && $revId !== null) {
                $this->postService->publishRevision($postId, (int)$revId, (int)$user['id'], $tenantId);
            } else {
                $this->postService->submitForReview($postId, $tenantId);
            }
        }

        return new RedirectResponse(route('blog.author.edit', ['id' => $postId]));
    }

    private function encodeField(mixed $raw): string
    {
        if (is_array($raw)) {
            return (new \App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService())->encodeTranslations($raw);
        }
        return (string)$raw;
    }

    public function submit(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveAuthenticatedUser($request);
        if ($user === null) {
            return new RedirectResponse(route('login'));
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));

        $post = $this->postRepo->findById($id);
        if ($post === null || $post->getTenantId() !== $tenantId) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($this->resolveLayout($request)));
        }

        $isModerator = in_array((int)($user['role_id'] ?? 0), [1, 3], true);
        if ($post->getAuthorId() !== (int)$user['id'] && !$isModerator) {
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $this->render403($this->resolveLayout($request)));
        }

        $this->postService->submitForReview($id, $tenantId);
        return new RedirectResponse(route('blog.author.my_posts'));
    }

    private function resolveLayout(Psr7Request $request): ?string
    {
        $isHtmx = (bool)($request->getAttribute('is_htmx') ?? false);
        $isBoosted = (bool)($request->getAttribute('is_boosted') ?? false);
        return ($isHtmx && !$isBoosted) ? null : 'layouts/main';
    }

    private function resolveAuthenticatedUser(Psr7Request $request): ?array
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id') ?? (function_exists('current_user_id') ? current_user_id() : 0) ?? 0);
        if ($userId <= 0) {
            return null;
        }

        $user = $this->userResolver->fetchUserData($userId);
        if ($user !== null) {
            return $user;
        }

        $sessionUser = $_SESSION['user'] ?? null;
        if (is_array($sessionUser) && (int)($sessionUser['id'] ?? 0) === $userId) {
            return $sessionUser;
        }

        return null;
    }

    private function render404(?string $layout = null): string
    {
        return $this->view->render('errors/404', ['pageTitle' => __('blog.common.not_found_title'), 'message' => __('blog.common.not_found_description')], $layout);
    }

    private function render403(?string $layout = null): string
    {
        return $this->view->render('errors/403', ['pageTitle' => __('errors.forbidden'), 'message' => __('auth.forbidden')], $layout);
    }
}
