<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Http\Psr7Request;
use App\Http\RedirectResponse;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostEnricher;
use App\Plugins\BlogPlugin\Application\Services\BlogSeoService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogComment;
use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use App\Plugins\BlogPlugin\HTTP\Controllers\BlogPostDetailPresenter;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class BlogPostDetailPresenterTest extends TestCase
{
    private BlogPostDetailPresenter $presenter;
    private BlogPostRepositoryInterface $postRepo;
    private BlogPostRevisionRepositoryInterface $revisionRepo;
    private BlogCategoryService $categoryService;
    private BlogTagRepositoryInterface $tagRepo;
    private BlogCommentService $commentService;
    private BlogStatsService $statsService;
    private BlogSlugService $slugService;
    private BlogSeoService $seoService;
    private BlogSettingsService $settingsService;
    private BlogPostEnricher $enricher;
    private TemplateEngine $view;

    protected function setUp(): void
    {
        $this->presenter = new BlogPostDetailPresenter();
        $this->postRepo = $this->createMock(BlogPostRepositoryInterface::class);
        $this->revisionRepo = $this->createMock(BlogPostRevisionRepositoryInterface::class);
        $this->categoryService = $this->createMock(BlogCategoryService::class);
        $this->tagRepo = $this->createMock(BlogTagRepositoryInterface::class);
        $this->commentService = $this->createMock(BlogCommentService::class);
        $this->statsService = $this->createMock(BlogStatsService::class);
        $this->slugService = $this->createMock(BlogSlugService::class);
        $this->seoService = $this->createMock(BlogSeoService::class);
        $this->settingsService = $this->createMock(BlogSettingsService::class);
        $this->enricher = new BlogPostEnricher();
        $this->view = $this->createMock(TemplateEngine::class);
    }

    public function testCountCommentsIncludesNestedRepliesRecursively(): void
    {
        $method = new ReflectionMethod(BlogPostDetailPresenter::class, 'countComments');
        $method->setAccessible(true);

        $rootComment1 = new BlogComment(1, 'default', 1, null, 1, null, null, 'C1', BlogCommentStatus::APPROVED, null, null, '2026-01-01', '2026-01-01');
        $reply1 = new BlogComment(2, 'default', 1, 1, 2, null, null, 'C1-R1', BlogCommentStatus::APPROVED, null, null, '2026-01-01', '2026-01-01');
        $nestedReply = new BlogComment(3, 'default', 1, 2, 3, null, null, 'C1-R1-N1', BlogCommentStatus::APPROVED, null, null, '2026-01-01', '2026-01-01');
        $reply1->addReply($nestedReply);
        $rootComment1->addReply($reply1);

        $rootComment2 = new BlogComment(4, 'default', 1, null, 4, null, null, 'C2', BlogCommentStatus::APPROVED, null, null, '2026-01-01', '2026-01-01');

        $totalCount = $method->invoke($this->presenter, [$rootComment1, $rootComment2]);
        self::assertSame(4, $totalCount);
    }

    public function testShowReturns404WhenSlugIsEmpty(): void
    {
        $request = new Psr7Request('GET', '/blog/yazi/');
        $this->view->method('render')->willReturn('<h1>404 Not Found</h1>');

        $response = $this->presenter->show(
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
            null
        );

        self::assertSame(404, $response->getStatusCode());
    }

    public function testShowReturns301RedirectWhenSlugRedirectFound(): void
    {
        $request = (new Psr7Request('GET', '/blog/yazi/old-slug'))->withAttribute('slug', 'old-slug');
        $this->postRepo->method('findBySlug')->with('old-slug', 'default')->willReturn(null);
        $this->slugService->method('findRedirect')->with('default', 'old-slug', 'post')->willReturn('new-slug');

        $response = $this->presenter->show(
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
            null
        );

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame(301, $response->getStatusCode());
    }
}
