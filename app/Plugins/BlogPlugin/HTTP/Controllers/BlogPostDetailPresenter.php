<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\HTTP\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\RedirectResponse;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostEnricher;
use App\Plugins\BlogPlugin\Application\Services\BlogSeoService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use App\View\TemplateEngine;

final class BlogPostDetailPresenter
{
    public function show(
        Psr7Request $request,
        BlogPostRepositoryInterface $postRepo,
        BlogPostRevisionRepositoryInterface $revisionRepo,
        BlogCategoryService $categoryService,
        BlogTagRepositoryInterface $tagRepo,
        BlogCommentService $commentService,
        BlogStatsService $statsService,
        BlogSlugService $slugService,
        BlogSeoService $seoService,
        BlogSettingsService $settingsService,
        BlogPostEnricher $enricher,
        TemplateEngine $view,
        ?string $layout
    ): Psr7Response {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $slug = (string)($request->getAttribute('slug') ?? ($request->getQueryParams()['slug'] ?? ''));

        if ($slug === '') {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($view, $layout));
        }

        $post = $postRepo->findBySlug($slug, $tenantId);
        if ($post === null) {
            $redirectSlug = $slugService->findRedirect($tenantId, $slug, 'post');
            if ($redirectSlug !== null) {
                $targetUrl = function_exists('route') ? route('blog.show', ['slug' => $redirectSlug]) : '/blog/yazi/' . $redirectSlug;
                return new RedirectResponse($targetUrl, 301);
            }
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($view, $layout));
        }

        $revId = $post->getLiveRevisionId() ?? $post->getPublishedRevisionId() ?? $post->getCurrentRevisionId();
        if ($revId === null) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($view, $layout));
        }

        $revision = $revisionRepo->findById($revId);
        if ($revision === null) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $this->render404($view, $layout));
        }

        $post->setLiveRevision($revision);
        $post->setCurrentRevision($revision);
        $enricher->enrichPost($post, $revisionRepo, $categoryService, $tagRepo);

        $ip = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1');
        $statsService->recordPostView((int)$post->getId(), $ip, $tenantId);

        $isModerator = $this->isUserModerator();
        $comments = $commentService->getTreeForPost((int)$post->getId(), $tenantId, $isModerator);
        $siteUrl = function_exists('site_url') ? site_url('') : '';
        $relativeUrl = function_exists('route') ? route('blog.show', ['slug' => $post->getSlug()]) : '/blog/yazi/' . $post->getSlug();
        $postUrl = $relativeUrl;
        if ($siteUrl !== '' && !str_starts_with($postUrl, 'http://') && !str_starts_with($postUrl, 'https://')) {
            $postUrl = rtrim($siteUrl, '/') . '/' . ltrim($postUrl, '/');
        }

        $schemaJson = json_encode($seoService->generateJsonLd($post, __('blog.common.app_name'), $siteUrl), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        $openGraph = $seoService->generateOpenGraph($post, __('blog.common.app_name'), $siteUrl);
        $popularPosts = $statsService->getPopularPosts($tenantId, 4, 30);
        $totalCommentsCount = $this->countComments($comments);

        $formatter = new \App\View\Editor\MarkdownEditorFormatter();
        $renderedContent = $formatter->renderBlog($revision->getContent());

        $html = $view->render('plugin.blog::frontend/show', [
            'pageTitle' => $revision->getTitle(),
            'post' => $post,
            'revision' => $revision,
            'renderedContent' => $renderedContent,
            'comments' => $comments,
            'totalCommentsCount' => $totalCommentsCount,
            'postUrl' => $postUrl,
            'schemaJson' => $schemaJson,
            'openGraph' => $openGraph,
            'popularPosts' => $popularPosts,
            'isModerator' => $isModerator,
            'currentUser' => $_SESSION['user'] ?? null,
            'guestCommentsEnabled' => (bool)$settingsService->get('guest_comments', true, $tenantId),
        ], $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function countComments(array $comments): int
    {
        $count = 0;
        foreach ($comments as $comment) {
            $count++;
            if (is_object($comment) && method_exists($comment, 'getReplies')) {
                $replies = $comment->getReplies();
                if (!empty($replies) && is_array($replies)) {
                    $count += $this->countComments($replies);
                }
            }
        }
        return $count;
    }

    private function isUserModerator(): bool
    {
        if (!isset($_SESSION['user']['role_id'])) {
            return false;
        }
        $roleId = (int)$_SESSION['user']['role_id'];
        return $roleId === 1 || $roleId === 3;
    }

    private function render404(TemplateEngine $view, ?string $layout = 'layouts/main'): string
    {
        return $view->render('errors/content-missing', [
            'title' => __('blog.common.not_found_title'),
            'message' => __('blog.common.not_found_description'),
            'contentType' => 'blog',
            'pageTitle' => __('blog.common.not_found_title'),
        ], $layout ?? 'layouts/main');
    }
}
