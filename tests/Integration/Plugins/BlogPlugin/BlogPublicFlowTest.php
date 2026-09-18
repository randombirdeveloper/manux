<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSeoService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\BlogPluginServiceProvider;
use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use PHPUnit\Framework\TestCase;

final class BlogPublicFlowTest extends TestCase
{
    private BlogPostRepositoryInterface $postRepo;
    private BlogPostRevisionRepositoryInterface $revisionRepo;
    private BlogPostService $postService;
    private BlogSeoService $seoService;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new BlogPluginServiceProvider();
        $provider->register($container);

        $conn = app(Connection::class);
        $migration = new CreateBlogTablesMigration();
        $migration->up($conn->getPdo());

        $this->postRepo = app(BlogPostRepositoryInterface::class);
        $this->revisionRepo = app(BlogPostRevisionRepositoryInterface::class);
        $this->postService = app(BlogPostService::class);
        $this->seoService = app(BlogSeoService::class);
    }

    public function testCompletePostPublishAndPublicQueryFlow(): void
    {
        $catService = app(BlogCategoryService::class);
        $category = $catService->createCategory([
            'name' => 'Architecture Insights',
            'color' => '#6366f1',
        ]);
        self::assertNotNull($category->getId());

        $tagService = app(BlogTagService::class);
        $tags = $tagService->parseAndSync('architecture, clean-code');
        self::assertCount(2, $tags);
        $tagIds = array_map(fn($t) => $t->getId(), $tags);

        $post = $this->postService->createPost([
            'title' => 'Clean Architecture in Modern PHP',
            'excerpt' => 'A guide to decoupled domain layers.',
            'content' => 'Full article content discussing hexagonal architecture and domain events in detail.',
            'category_ids' => [$category->getId()],
            'tag_ids' => $tagIds,
        ], 1);

        self::assertNotNull($post->getId());
        self::assertSame(BlogPostStatus::DRAFT, $post->getStatus());

        $rev = $this->postService->submitForReview((int)$post->getId());
        self::assertSame(BlogReviewStatus::REVIEW_PENDING, $rev->getStatus());

        $publishedPost = $this->postService->publishRevision((int)$post->getId(), (int)$rev->getId(), 1);
        self::assertSame(BlogPostStatus::PUBLISHED, $publishedPost->getStatus());

        $found = $this->postRepo->findBySlug($publishedPost->getSlug());
        self::assertNotNull($found);
        self::assertSame('Clean Architecture in Modern PHP', $found->getTitle());

        $paginated = $this->postRepo->paginate('default', 1, 10, ['status' => 'published']);
        self::assertNotEmpty($paginated);

        $jsonLd = $this->seoService->generateJsonLd($found, 'Manux Forum', 'https://example.com');
        self::assertSame('BlogPosting', $jsonLd['@type']);
        self::assertSame('Clean Architecture in Modern PHP', $jsonLd['headline']);

        $openGraph = $this->seoService->generateOpenGraph($found, 'Manux Forum', 'https://example.com');
        self::assertSame('article', $openGraph['og:type']);

        $commentService = app(BlogCommentService::class);
        $comment = $commentService->addComment(
            (int)$found->getId(),
            ['content' => 'Inspiring read!'],
            1,
            '127.0.0.1'
        );
        self::assertSame(BlogCommentStatus::APPROVED, $comment->getStatus());

        $tree = $commentService->getTreeForPost((int)$found->getId(), 'default', true);
        self::assertNotEmpty($tree);
    }

    public function testPublicBlogListingRendersFilterFormWithActiveBadges(): void
    {
        $controller = app(\App\Plugins\BlogPlugin\HTTP\Controllers\BlogPublicController::class);
        $request = new \App\Http\Psr7Request(
            'GET',
            '/blog?q=Architecture&scope=title&date_from=2026-01-01',
            ['Accept' => 'text/html'],
            '',
            '1.1',
            [],
            [],
            ['q' => 'Architecture', 'scope' => 'title', 'date_from' => '2026-01-01'],
            ['tenant_id' => 'default']
        );

        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('id="blog-filter-toggle"', $body);
        self::assertStringContainsString('id="blog-filter-fields-panel"', $body);
        self::assertStringContainsString('blog-active-filters', $body);
        self::assertStringContainsString('blog-filter-badge', $body);
        self::assertStringContainsString('Architecture', $body);
    }
}

