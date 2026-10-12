<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\BlogPlugin;
use App\Plugins\BlogPlugin\BlogPluginServiceProvider;
use App\Plugins\BlogPlugin\Components\BlogSliderComponent;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Migrations\AddAiGeneratedColumnToBlogRevisionsMigration;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use App\Plugins\PluginManager;
use App\View\Components\ComponentRegistry;
use App\View\PageBuilder\PageBuilderEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class BlogHeroAndAiBadgeTest extends TestCase
{
    private PDO $pdo;
    private BlogPostRepositoryInterface $postRepo;
    private BlogPostRevisionRepositoryInterface $revisionRepo;
    private BlogPostService $postService;
    private BlogStatsService $statsService;
    private BlogSettingsService $settingsService;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new BlogPluginServiceProvider();
        $provider->register($container);

        $conn = app(Connection::class);
        $this->pdo = $conn->getPdo();

        (new CreateBlogTablesMigration())->up($this->pdo);
        (new AddAiGeneratedColumnToBlogRevisionsMigration())->up($this->pdo);

        $this->pdo->exec("DELETE FROM blog_post_daily_stats");
        $this->pdo->exec("DELETE FROM blog_post_revisions");
        $this->pdo->exec("DELETE FROM blog_posts");

        $this->postRepo = app(BlogPostRepositoryInterface::class);
        $this->revisionRepo = app(BlogPostRevisionRepositoryInterface::class);
        $this->postService = app(BlogPostService::class);
        $this->statsService = app(BlogStatsService::class);
        $this->statsService->invalidateCache();
        $this->settingsService = app(BlogSettingsService::class);
    }

    protected function tearDown(): void
    {
        try {
            $this->pdo->exec("DELETE FROM blog_post_daily_stats");
            $this->pdo->exec("DELETE FROM blog_post_revisions");
            $this->pdo->exec("DELETE FROM blog_posts");
        } catch (\Throwable) {}
    }

    public function testAiBadgeRevisionFlowAndPublicVisibility(): void
    {
        $post = $this->postService->createPost([
            'title' => 'Article Title',
            'content' => 'Article body generated originally by human',
            'is_ai_generated' => false,
        ], 1);

        $this->postService->publishRevision((int)$post->getId(), (int)$post->getCurrentRevisionId(), 1, 'default');
        $reloadedPost = $this->postRepo->findById((int)$post->getId());
        self::assertNotNull($reloadedPost);
        self::assertFalse($reloadedPost->isAiGenerated());

        $draftRevision = $this->postService->updateDraft((int)$post->getId(), [
            'title' => 'Updated Article With AI',
            'content' => 'Content updated with AI tools',
            'is_ai_generated' => true,
            'version' => 1,
        ], 1);

        self::assertTrue($draftRevision->isAiGenerated());
        $liveViewPost = $this->postRepo->findById((int)$post->getId());
        self::assertFalse($liveViewPost->isAiGenerated());

        $this->postService->publishRevision((int)$post->getId(), (int)$draftRevision->getId(), 1, 'default');
        $approvedPost = $this->postRepo->findById((int)$post->getId());
        self::assertNotNull($approvedPost);
        self::assertTrue($approvedPost->isAiGenerated());

        $component = new BlogSliderComponent($this->statsService, $this->settingsService);
        $html = $component->render(['enabled' => true, 'limit' => 5]);

        self::assertStringContainsString('blog-ai-badge', $html);
    }

    public function testAdminCanOverrideAiFlagOnPublish(): void
    {
        $post = $this->postService->createPost([
            'title' => 'Human Article',
            'content' => 'Initially human written',
            'is_ai_generated' => false,
        ], 1);

        $revision = $this->revisionRepo->findById((int)$post->getCurrentRevisionId());
        self::assertNotNull($revision);
        self::assertFalse($revision->isAiGenerated());

        $this->postService->publishRevision((int)$post->getId(), (int)$revision->getId(), 1, 'default', true);

        $publishedRevision = $this->revisionRepo->findById((int)$revision->getId());
        self::assertNotNull($publishedRevision);
        self::assertTrue($publishedRevision->isAiGenerated());

        $reloadedPost = $this->postRepo->findById((int)$post->getId());
        self::assertNotNull($reloadedPost);
        self::assertTrue($reloadedPost->isAiGenerated());
    }

    public function testPopularityQueryPeriodFallbackZeroAndDeterministicOrder(): void
    {
        $post1 = $this->postService->createPost([
            'title' => 'Post Old Popular',
            'content' => 'Content 1',
        ], 1);
        $this->postService->publishRevision((int)$post1->getId(), (int)$post1->getCurrentRevisionId(), 1, 'default');

        $post2 = $this->postService->createPost([
            'title' => 'Post Recent Trending',
            'content' => 'Content 2',
        ], 1);
        $this->postService->publishRevision((int)$post2->getId(), (int)$post2->getCurrentRevisionId(), 1, 'default');

        $this->pdo->exec("UPDATE blog_posts SET view_count = 1000 WHERE id = " . (int)$post1->getId());
        $this->pdo->exec("UPDATE blog_posts SET view_count = 50 WHERE id = " . (int)$post2->getId());

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("INSERT INTO blog_post_daily_stats (tenant_id, post_id, stat_date, views_count, unique_ips, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['default', (int)$post2->getId(), $today, 50, 40, $now, $now]);

        $popular7d = $this->statsService->getPopularPosts('default', 10, '7d');
        self::assertNotEmpty($popular7d);

        self::assertSame((int)$post2->getId(), (int)$popular7d[0]->getId());
        self::assertSame(50, $popular7d[0]->getPeriodViews());

        $oldPostFound = null;
        foreach ($popular7d as $p) {
            if ($p->getId() === $post1->getId()) {
                $oldPostFound = $p;
                break;
            }
        }
        self::assertNotNull($oldPostFound);
        self::assertSame(0, $oldPostFound->getPeriodViews());

        $popularAll = $this->statsService->getPopularPosts('default', 10, 'all');
        self::assertSame((int)$post1->getId(), (int)$popularAll[0]->getId());
        self::assertSame(1000, $popularAll[0]->getPeriodViews());
    }

    public function testBlogSliderComponentRendersControlsAndA11y(): void
    {
        $post = $this->postService->createPost([
            'title' => 'Swiper Hero Article',
            'content' => 'Testing hero carousel layout',
            'is_ai_generated' => true,
        ], 1);
        $this->postService->publishRevision((int)$post->getId(), (int)$post->getCurrentRevisionId(), 1, 'default');

        $component = new BlogSliderComponent($this->statsService, $this->settingsService);
        $html = $component->render([
            'enabled' => true,
            'autoplay' => true,
            'period' => '30d',
            'limit' => 5,
        ]);

        self::assertStringContainsString('data-blog-hero="true"', $html);
        self::assertStringContainsString('data-blog-slider="true"', $html);
        self::assertStringContainsString('data-autoplay="true"', $html);
        self::assertStringContainsString('swiper blog-hero-swiper', $html);
        self::assertStringContainsString('blog-ai-badge', $html);
        self::assertStringContainsString('blog-hero-btn--prev', $html);
        self::assertStringContainsString('blog-hero-btn--next', $html);
        self::assertStringContainsString('data-slider-prev="true"', $html);
        self::assertStringContainsString('data-slider-next="true"', $html);
        self::assertStringNotContainsString('swiper-button-prev', $html);
        self::assertStringNotContainsString('swiper-button-next', $html);
        self::assertSame(1, substr_count($html, 'fa-chevron-left'));
        self::assertSame(1, substr_count($html, 'fa-chevron-right'));
        self::assertStringContainsString('data-hero-autoplay-toggle="true"', $html);
    }

    public function testBlogSliderComponentReturnsEmptyWhenDisabled(): void
    {
        $component = new BlogSliderComponent($this->statsService, $this->settingsService);
        $html = $component->render(['enabled' => false]);
        self::assertSame('', $html);
    }

    public function testPageBuilderEngineSuppressesEmptyWrapperWhenSliderDisabled(): void
    {
        $component = new BlogSliderComponent($this->statsService, $this->settingsService);
        ComponentRegistry::getInstance()->register($component, 'blog');

        $engine = new PageBuilderEngine(ComponentRegistry::getInstance());

        $layout = [
            'sections' => [
                [
                    'id' => 'sec-blog-slider',
                    'rows' => [
                        [
                            'id' => 'row-blog-slider',
                            'columns' => [
                                [
                                    'id' => 'col-blog-slider',
                                    'widgets' => [
                                        [
                                            'id' => 'w-slider',
                                            'component' => 'blog_slider',
                                            'props' => ['enabled' => false],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $rendered = $engine->renderPage($layout);
        self::assertSame('', trim($rendered));
    }

    public function testPluginDetachRemovesComponentAndSuppressesEmptyMarkup(): void
    {
        $plugin = new BlogPlugin();
        $container = Container::getInstance();
        $plugin->attach($container);

        self::assertNotNull(ComponentRegistry::getInstance()->get('blog_slider'));

        $plugin->detach();

        self::assertNull(ComponentRegistry::getInstance()->get('blog_slider'));

        $engine = new PageBuilderEngine(ComponentRegistry::getInstance());
        $layout = [
            'sections' => [
                [
                    'id' => 'sec-blog-slider',
                    'rows' => [
                        [
                            'id' => 'row-blog-slider',
                            'columns' => [
                                [
                                    'id' => 'col-blog-slider',
                                    'widgets' => [
                                        [
                                            'id' => 'w-slider',
                                            'component' => 'blog_slider',
                                            'props' => ['enabled' => true],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $rendered = $engine->renderPage($layout);
        self::assertSame('', trim($rendered));

        $plugin->attach($container);
        self::assertNotNull(ComponentRegistry::getInstance()->get('blog_slider'));
    }
}
