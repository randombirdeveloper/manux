<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;

class AdminBlogController extends AbstractAdminController
{
    private readonly AdminBlogTaxonomyAction $taxonomyAction;
    private readonly AdminBlogReviewAction $reviewAction;
    private readonly BlogAuthorDataResolver $userResolver;

    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly BlogPostService $postService,
        private readonly BlogCategoryService $categoryService,
        private readonly BlogTagService $tagService,
        private readonly BlogCommentService $commentService,
        private readonly BlogStatsService $statsService,
        private readonly BlogSettingsService $settingsService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
        $this->userResolver = new BlogAuthorDataResolver();
        $this->taxonomyAction = new AdminBlogTaxonomyAction(
            $this->categoryService,
            $this->tagService,
            $responder,
            $translator
        );
        $this->reviewAction = new AdminBlogReviewAction(
            $this->postRepo,
            $this->revisionRepo,
            $this->postService,
            $this->statsService,
            $this->userResolver,
            $responder,
            $translator
        );
    }

    public function overview(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $totalPosts = $this->postRepo->count($tenantId, ['include_deleted' => true]);
        $publishedCount = $this->postRepo->count($tenantId, ['status' => 'published']);
        $draftCount = $this->postRepo->count($tenantId, ['status' => 'draft']);
        $pendingReviews = $this->revisionRepo->getPendingReviews($tenantId);
        $totalViews = $this->statsService->getTotalViews($tenantId);
        $categoriesCount = count($this->categoryService->getAll($tenantId));
        $tagsCount = count($this->tagService->getAll($tenantId));
        $popularPosts = $this->statsService->getPopularPosts($tenantId, 5, 30);

        return $this->render('plugin.blog::admin/overview', [
            'pageTitle' => $this->trans('blog.admin.overview'),
            'activeRoute' => 'admin.blog.overview',
            'totalPosts' => $totalPosts,
            'publishedCount' => $publishedCount,
            'draftCount' => $draftCount,
            'pendingCount' => count($pendingReviews),
            'pendingReviews' => $pendingReviews,
            'totalViews' => $totalViews,
            'categoriesCount' => $categoriesCount,
            'tagsCount' => $tagsCount,
            'popularPosts' => $popularPosts,
        ]);
    }

    public function posts(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;
        $status = (string)($params['status'] ?? '');

        $filters = ['include_deleted' => ($status === 'trashed')];
        if ($status !== '' && $status !== 'all') {
            $filters['status'] = $status;
        }

        $posts = $this->postRepo->paginate($tenantId, $page, $perPage, $filters);
        $totalCount = $this->postRepo->count($tenantId, $filters);
        $totalPages = max(1, (int)ceil($totalCount / $perPage));

        foreach ($posts as $post) {
            if ($post instanceof BlogPost) {
                $revId = $post->getCurrentRevisionId() ?? $post->getPublishedRevisionId();
                if ($revId !== null) {
                    $rev = $this->revisionRepo->findById($revId);
                    $post->setCurrentRevision($rev);
                }
                $post->setAuthorData($this->userResolver->fetchUserData($post->getAuthorId()));
            }
        }

        return $this->render('plugin.blog::admin/posts/index', [
            'pageTitle' => $this->trans('blog.admin.posts'),
            'activeRoute' => 'admin.blog.posts',
            'posts' => $posts,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount,
            'currentStatus' => $status,
        ]);
    }

    public function review(Psr7Request $request): Psr7Response
    {
        return $this->reviewAction->review($request);
    }

    public function approveRevision(Psr7Request $request): Psr7Response
    {
        return $this->reviewAction->approveRevision($request);
    }

    public function rejectRevision(Psr7Request $request): Psr7Response
    {
        return $this->reviewAction->rejectRevision($request);
    }

    public function categories(Psr7Request $request): Psr7Response
    {
        return $this->taxonomyAction->categories($request);
    }

    public function saveCategory(Psr7Request $request): Psr7Response
    {
        return $this->taxonomyAction->saveCategory($request);
    }

    public function deleteCategory(Psr7Request $request): Psr7Response
    {
        return $this->taxonomyAction->deleteCategory($request);
    }

    public function tags(Psr7Request $request): Psr7Response
    {
        return $this->taxonomyAction->tags($request);
    }

    public function saveTag(Psr7Request $request): Psr7Response
    {
        return $this->taxonomyAction->saveTag($request);
    }

    public function deleteTag(Psr7Request $request): Psr7Response
    {
        return $this->taxonomyAction->deleteTag($request);
    }

    public function comments(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $status = (string)($params['status'] ?? '');

        $filters = [];
        if ($status !== '' && $status !== 'all') {
            $filters['status'] = $status;
        }

        $comments = $this->commentService->paginate($tenantId, $page, 20, $filters);

        return $this->render('plugin.blog::admin/comments/index', [
            'pageTitle' => $this->trans('blog.admin.comments'),
            'activeRoute' => 'admin.blog.comments',
            'comments' => $comments,
            'currentStatus' => $status,
            'currentPage' => $page,
        ]);
    }

    public function moderateComment(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        $id = (int)($body['id'] ?? 0);
        $action = (string)($body['action'] ?? '');

        if ($action === 'delete') {
            $this->commentService->delete($id);
        } elseif ($action === 'approve') {
            $this->commentService->moderate($id, BlogCommentStatus::APPROVED);
        } elseif ($action === 'reject') {
            $this->commentService->moderate($id, BlogCommentStatus::REJECTED);
        } elseif ($action === 'spam') {
            $this->commentService->moderate($id, BlogCommentStatus::SPAM);
        }

        return $this->redirect('admin.blog.comments');
    }

    public function settings(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $allSettings = $this->settingsService->all($tenantId);

        return $this->render('plugin.blog::admin/settings/index', [
            'pageTitle' => $this->trans('blog.admin.settings'),
            'activeRoute' => 'admin.blog.settings',
            'settings' => $allSettings,
        ]);
    }

    public function saveSettings(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();

        $settings = [
            'slider_enabled' => !empty($body['slider_enabled']),
            'slider_limit' => max(1, (int)($body['slider_limit'] ?? 5)),
            'slider_period' => in_array($body['slider_period'] ?? '', ['7d', '30d', 'all'], true) ? (string)$body['slider_period'] : '30d',
            'slider_autoplay' => !empty($body['slider_autoplay']),
            'posts_per_page' => max(1, (int)($body['posts_per_page'] ?? 10)),
            'comments_enabled' => !empty($body['comments_enabled']),
            'guest_comments' => !empty($body['guest_comments']),
            'auto_approve_comments' => !empty($body['auto_approve_comments']),
            'require_review' => !empty($body['require_review']),
        ];

        $this->settingsService->save($settings, $tenantId);
        $this->statsService->invalidateCache();

        return $this->redirect('admin.blog.settings');
    }
}
