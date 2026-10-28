<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;

class AdminBlogReviewAction extends AbstractAdminController
{
    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly BlogPostService $postService,
        private readonly BlogStatsService $statsService,
        private readonly BlogAuthorDataResolver $userResolver,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function review(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $postId = (int)($request->getAttribute('post_id') ?? ($request->getQueryParams()['post_id'] ?? 0));
        $revId = (int)($request->getAttribute('rev_id') ?? ($request->getQueryParams()['rev_id'] ?? 0));

        $post = $this->postRepo->findById($postId);
        $pendingRevision = $this->revisionRepo->findById($revId);

        if ($post === null || $pendingRevision === null || $post->getTenantId() !== $tenantId) {
            return $this->redirect(route('admin.blog.overview'));
        }

        $liveRevision = null;
        if ($post->getLiveRevisionId() !== null && $post->getLiveRevisionId() !== $revId) {
            $liveRevision = $this->revisionRepo->findById($post->getLiveRevisionId());
        }

        $authorData = $this->userResolver->fetchUserData($pendingRevision->getAuthorId());

        return $this->render('plugin.blog::admin/posts/review', [
            'pageTitle' => $this->trans('blog.admin.review_article'),
            'activeRoute' => 'admin.blog.overview',
            'post' => $post,
            'pendingRevision' => $pendingRevision,
            'liveRevision' => $liveRevision,
            'author' => $authorData,
        ]);
    }

    public function approveRevision(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();
        $postId = (int)($body['post_id'] ?? 0);
        $revId = (int)($body['revision_id'] ?? 0);
        $reviewerId = $this->getAuthenticatedUserId($request) ?: 1;
        $isAi = isset($body['is_ai_generated']) ? (bool)$body['is_ai_generated'] : null;

        $this->postService->publishRevision($postId, $revId, $reviewerId, $tenantId, $isAi);
        $this->statsService->invalidateCache();

        return $this->redirect(route('admin.blog.overview'));
    }

    public function rejectRevision(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();
        $postId = (int)($body['post_id'] ?? 0);
        $revId = (int)($body['revision_id'] ?? 0);
        $note = (string)($body['feedback_note'] ?? '');
        $reviewerId = $this->getAuthenticatedUserId($request) ?: 1;

        $this->postService->rejectRevision($postId, $revId, $note, $reviewerId, $tenantId);

        return $this->redirect(route('admin.blog.overview'));
    }
}
