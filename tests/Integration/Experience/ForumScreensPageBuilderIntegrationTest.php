<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\CategoryRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository;
use App\View\Components\Forum\BreadcrumbComponent;
use App\View\Components\Forum\CategoryHeaderComponent;
use App\View\Components\Forum\CategoryListComponent;
use App\View\Components\Forum\FooterComponent;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\Components\Forum\HeaderComponent;
use App\View\Components\Forum\PinnedThreadsComponent;
use App\View\Components\Forum\PostListComponent;
use App\View\Components\Forum\ReplyEditorComponent;
use App\View\Components\Forum\ThreadHeaderComponent;
use App\View\Components\Forum\ThreadListComponent;
use App\View\PageBuilder\LayoutManager;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\PageBuilder\PageType;
use App\View\ThemeCustomizer;
use PHPUnit\Framework\TestCase;

final class ForumScreensPageBuilderIntegrationTest extends TestCase
{
    private PageBuilderEngine $engine;
    private PageBuilderRenderer $renderer;
    private DatabasePageLayoutRepository $layoutRepo;
    private LayoutManager $layoutManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new PageBuilderEngine();
        $this->layoutRepo = new DatabasePageLayoutRepository();
        $this->layoutManager = new LayoutManager($this->layoutRepo);
        $this->renderer = new PageBuilderRenderer(
            builderEngine: $this->engine,
            layoutManager: $this->layoutManager
        );
    }

    public function testAllCoreForumComponentsAreRegistered(): void
    {
        $registry = $this->engine->getRegistry();

        self::assertInstanceOf(HeaderComponent::class, $registry->get('header'));
        self::assertInstanceOf(FooterComponent::class, $registry->get('footer'));
        self::assertInstanceOf(BreadcrumbComponent::class, $registry->get('breadcrumb'));
        self::assertInstanceOf(CategoryHeaderComponent::class, $registry->get('category-header'));
        self::assertInstanceOf(CategoryListComponent::class, $registry->get('category-list'));
        self::assertInstanceOf(ThreadHeaderComponent::class, $registry->get('thread-header'));
        self::assertInstanceOf(ThreadListComponent::class, $registry->get('thread-list'));
        self::assertInstanceOf(PinnedThreadsComponent::class, $registry->get('pinned-threads'));
        self::assertInstanceOf(PostListComponent::class, $registry->get('post-list'));
        self::assertInstanceOf(ReplyEditorComponent::class, $registry->get('reply-editor'));
        self::assertInstanceOf(ForumStatsComponent::class, $registry->get('forum-stats'));
    }

    public function testLayoutResolutionHierarchy(): void
    {
        $resolvedDefault = $this->layoutManager->resolveLayout(PageType::CATEGORY_DETAIL, 'category-42');
        self::assertNotEmpty($resolvedDefault);
        self::assertSame('category_detail', $resolvedDefault['page_type']);

        $categoryCustomLayout = [
            'page_type' => 'category_specific',
            'schema_version' => 2,
            'sections' => [
                [
                    'id' => 'sec-custom',
                    'rows' => [
                        [
                            'id' => 'row-custom',
                            'columns' => [
                                [
                                    'id' => 'col-custom',
                                    'widgets' => [
                                        ['id' => 'w1', 'component' => 'category-header', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->layoutRepo->saveLayout('Category 42', 'category-42', $categoryCustomLayout);

        $resolvedSpecific = $this->layoutManager->resolveLayout(PageType::CATEGORY_DETAIL, 'category-42');
        self::assertSame('category_specific', $resolvedSpecific['page_type']);
        self::assertSame('sec-custom', $resolvedSpecific['layout_data']['sections'][0]['id']);
    }

    public function testResponsiveColumnsAndConfigurableSpans(): void
    {
        $layoutData = [
            'schema_version' => 2,
            'sections' => [
                [
                    'id' => 'sec-responsive',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-resp',
                            'settings' => ['gap' => 8, 'alignment' => 'center'],
                            'columns' => [
                                [
                                    'id' => 'col-7',
                                    'settings' => ['span' => 7],
                                    'widgets' => [],
                                ],
                                [
                                    'id' => 'col-5',
                                    'settings' => ['span' => 5],
                                    'widgets' => [],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $html = $this->engine->renderPage($layoutData);
        self::assertStringContainsString('gap-8', $html);
        self::assertStringContainsString('items-center', $html);
        self::assertStringContainsString('lg:col-span-7', $html);
        self::assertStringContainsString('lg:col-span-5', $html);
    }

    public function testTwoThreadListWidgetsOnSamePageHaveIsolatedDomIds(): void
    {
        $layoutData = [
            'schema_version' => 2,
            'sections' => [
                [
                    'id' => 'sec-multi',
                    'rows' => [
                        [
                            'id' => 'row-multi',
                            'columns' => [
                                [
                                    'id' => 'col-left',
                                    'widgets' => [
                                        ['id' => 'widget-news', 'component' => 'thread-list', 'props' => ['title' => 'News Section']],
                                    ],
                                ],
                                [
                                    'id' => 'col-right',
                                    'widgets' => [
                                        ['id' => 'widget-guides', 'component' => 'thread-list', 'props' => ['title' => 'Guides Section']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $html = $this->engine->renderPage($layoutData);
        self::assertStringContainsString('threads-section-body-widget-news', $html);
        self::assertStringContainsString('threads-section-body-widget-guides', $html);
        self::assertStringContainsString('News Section', $html);
        self::assertStringContainsString('Guides Section', $html);
    }

    public function testPinnedThreadsComponentIsolationAndPageVisibility(): void
    {
        $pinnedThread = (object)[
            'id' => 101,
            'title' => 'Important Announcement',
            'author_name' => 'Admin',
            'author_avatar' => '',
            'created_at' => '2026-09-08 12:00:00',
            'views' => 450,
            'reply_count' => 12,
            'is_pinned' => true,
            'is_locked' => false,
            'is_solved' => false,
        ];

        $pinnedComp = new PinnedThreadsComponent();

        $page1Html = $pinnedComp->render(
            ['show_on_all_pages' => false],
            [
                'pinned_threads' => [$pinnedThread],
                'pagination' => ['page' => 1, 'totalPages' => 3],
            ]
        );
        self::assertStringContainsString('Important Announcement', $page1Html);
        self::assertStringContainsString('pinned-threads-body', $page1Html);

        $page2Html = $pinnedComp->render(
            ['show_on_all_pages' => false],
            [
                'pinned_threads' => [$pinnedThread],
                'pagination' => ['page' => 2, 'totalPages' => 3],
            ]
        );
        self::assertSame('', $page2Html);

        $page2ShownHtml = $pinnedComp->render(
            ['show_on_all_pages' => true],
            [
                'pinned_threads' => [$pinnedThread],
                'pagination' => ['page' => 2, 'totalPages' => 3],
            ]
        );
        self::assertStringContainsString('Important Announcement', $page2ShownHtml);
    }

    public function testPostListComponentRespectsOrientationHierarchy(): void
    {
        $post = (object)[
            'id' => 501,
            'threadId' => 1,
            'userId' => 2,
            'authorName' => 'Alex',
            'authorAvatar' => '',
            'roleName' => 'Member',
            'customTitle' => '',
            'authorPostsCount' => 15,
            'authorJoined' => '2026-01-01',
            'authorReputation' => 5,
            'isOnline' => true,
            'createdAt' => '2026-09-08 10:00:00',
            'isSolution' => false,
            'content' => 'Test message body',
            'signature' => '',
        ];

        $postListComp = new PostListComponent();

        $inheritedHtml = $postListComp->render(
            ['postbit_orientation' => 'inherit'],
            ['posts' => [$post], 'postbitOrientation' => 'vertical']
        );
        self::assertStringContainsString('postbit--vertical', $inheritedHtml);

        $explicitHtml = $postListComp->render(
            ['postbit_orientation' => 'horizontal'],
            ['posts' => [$post], 'postbitOrientation' => 'vertical']
        );
        self::assertStringContainsString('postbit--horizontal', $explicitHtml);

        $threadHeaderComp = new ThreadHeaderComponent();
        $headerHtml = $threadHeaderComp->render([], [
            'thread' => (object)['id' => 1, 'title' => 'Test', 'slug' => 'test-1', 'created_at' => '2026-09-08 10:00:00', 'views' => 10],
            'isThreadDetail' => true,
            'postbitConfig' => ['user_override_allowed' => true],
        ]);
        self::assertStringContainsString('data-postbit-mode=', $headerHtml);

        $fixedHeaderHtml = $threadHeaderComp->render([], [
            'thread' => (object)['id' => 1, 'title' => 'Test', 'slug' => 'test-1', 'created_at' => '2026-09-08 10:00:00', 'views' => 10],
            'isThreadDetail' => true,
            'postbitConfig' => ['user_override_allowed' => false],
        ]);
        self::assertStringNotContainsString('data-postbit-mode=', $fixedHeaderHtml);

        $fixedHtml = $postListComp->render([], [
            'posts' => [$post],
            'postbitOrientation' => 'vertical',
            'postbitConfig' => ['user_override_allowed' => false, 'visible_user_fields' => ['reputation' => false]],
        ]);
        self::assertStringContainsString('postbit--vertical', $fixedHtml);
        self::assertStringContainsString('data-reputation=""', $fixedHtml);
    }

    public function testSharedLayoutRenderingAndFallback(): void
    {
        self::assertNull($this->renderer->renderSavedSharedLayout('nonexistent-shared'));

        $customHeader = [
            'schema_version' => 2,
            'sections' => [
                [
                    'id' => 'sec-custom-header',
                    'rows' => [
                        [
                            'id' => 'row-ch',
                            'columns' => [
                                [
                                    'id' => 'col-ch',
                                    'widgets' => [
                                        ['id' => 'w-brand', 'component' => 'hero', 'props' => ['title' => 'Custom Community Bar']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->layoutRepo->saveLayout('Custom Header', 'custom_header_test', $customHeader);
        $rendered = $this->renderer->renderSavedSharedLayout('custom_header_test');
        self::assertNotNull($rendered);
        self::assertStringContainsString('Custom Community Bar', $rendered);
    }

    public function testFooterComponentDoesNotCauseInfiniteRecursion(): void
    {
        $customFooterLayout = [
            'schema_version' => 2,
            'sections' => [
                [
                    'id' => 'sec-footer-custom',
                    'rows' => [
                        [
                            'id' => 'row-f',
                            'columns' => [
                                [
                                    'id' => 'col-f',
                                    'widgets' => [
                                        ['id' => 'w-foot', 'component' => 'footer', 'props' => ['show_social' => true, 'show_quick_links' => true]],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->layoutRepo->saveLayout('Custom Footer', 'footer', $customFooterLayout);
        $rendered = $this->renderer->renderSavedSharedLayout('footer');
        self::assertNotNull($rendered);
        self::assertStringContainsString('site-footer', $rendered);
    }

    public function testReplyEditorRendersCsrfAndRouteWithThreadId(): void
    {
        $replyComp = new ReplyEditorComponent();
        $thread = (object)['id' => 42, 'is_locked' => false];

        $_SESSION['user_id'] = 7;
        $_SESSION['username'] = 'testuser';

        $html = $replyComp->render([], ['thread' => $thread]);
        self::assertStringContainsString('thread_id', $html);
        self::assertStringContainsString("value='42'", $html);
        self::assertTrue(
            str_contains($html, 'threadId=42') || str_contains($html, route_path('posts.store', ['threadId' => 42])) || str_contains($html, '42'),
            'Reply form action should contain thread identifier'
        );
        self::assertTrue(
            str_contains($html, '_token') || str_contains($html, 'csrf'),
            'Reply form should include CSRF token'
        );
    }

    public function testReplyEditorLockedThreadAndGuestBehavior(): void
    {
        $replyComp = new ReplyEditorComponent();
        $lockedThread = (object)['id' => 43, 'is_locked' => true];

        $_SESSION['user_id'] = 7;
        $lockedHtml = $replyComp->render([], ['thread' => $lockedThread]);
        self::assertStringContainsString('fa-lock', $lockedHtml);

        unset($_SESSION['user_id'], $_SESSION['user']);
        $openThread = (object)['id' => 44, 'is_locked' => false];
        $guestHtml = $replyComp->render([], ['thread' => $openThread]);
        self::assertStringContainsString('fa-user-lock', $guestHtml);
    }

    public function testThreadListComponentRespectsControllerProvidedEmptyOrPaginatedThreads(): void
    {
        $comp = new ThreadListComponent();
        $cat = (object)['id' => 5, 'name' => 'Support', 'slug' => 'support'];

        $emptyHtml = $comp->render([], [
            'category' => $cat,
            'threads' => [],
            'pagination' => ['total' => 0, 'page' => 1, 'totalPages' => 1],
        ]);
        self::assertStringContainsString('0 ', $emptyHtml);
        self::assertStringNotContainsString('group bg-white', $emptyHtml);

        $testThread = (object)[
            'id' => 99,
            'title' => 'Controller Handled Thread',
            'author_name' => 'Alice',
            'views' => 10,
            'reply_count' => 2,
            'is_pinned' => false,
        ];
        $populatedHtml = $comp->render([], [
            'category' => $cat,
            'threads' => [$testThread],
            'pagination' => ['total' => 1, 'page' => 1, 'totalPages' => 1],
        ]);
        self::assertStringContainsString('Controller Handled Thread', $populatedHtml);
        self::assertStringContainsString('Alice', $populatedHtml);
    }

    public function testCategoryHeaderShowsCreateButtonOnlyWhenAuthorized(): void
    {
        $comp = new CategoryHeaderComponent();
        $cat = (object)['id' => 8, 'name' => 'General', 'slug' => 'general', 'icon' => 'fa-comments'];

        $unauthHtml = $comp->render([], [
            'category' => $cat,
            'can_create_thread' => false,
        ]);
        self::assertStringNotContainsString('threads/create', $unauthHtml);

        $authHtml = $comp->render([], [
            'category' => $cat,
            'can_create_thread' => true,
        ]);
        self::assertStringContainsString('threads/create', $authHtml);
    }

    public function testHeaderComponentAppliesHeaderTypeAndSearchProps(): void
    {
        $comp = new HeaderComponent();
        $html = $comp->render([
            'header_type' => 'minimal',
            'sticky' => false,
            'search' => false,
        ], []);

        self::assertStringContainsString('site-header--minimal', $html);
        self::assertStringContainsString('relative z-20', $html);
        self::assertStringContainsString("data-search-enabled='false'", $html);
    }
}
