<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Services\ForumLayoutSettingsService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\ValueObjects\ForumLayoutContext;
use App\Domain\ValueObjects\ForumLayoutMode;
use App\Exceptions\OptimisticLockException;
use App\Infrastructure\Persistence\PdoForumLayoutSettingsRepository;
use App\Services\ThemeResolutionService;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class ForumLayoutSettingsTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;
    private PdoForumLayoutSettingsRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);
        $this->repository = new PdoForumLayoutSettingsRepository($this->entityManager);
    }

    public function testForumLayoutModeEnumBehaviors(): void
    {
        $classic = ForumLayoutMode::Classic;
        $sidebar = ForumLayoutMode::Sidebar;

        $this->assertTrue($classic->isClassic());
        $this->assertFalse($classic->isSidebar());
        $this->assertTrue($sidebar->isSidebar());
        $this->assertFalse($sidebar->isClassic());

        $this->assertSame(ForumLayoutMode::Classic, ForumLayoutMode::fromOrDefault('classic'));
        $this->assertSame(ForumLayoutMode::Sidebar, ForumLayoutMode::fromOrDefault('sidebar'));
        $this->assertSame(ForumLayoutMode::Classic, ForumLayoutMode::fromOrDefault('invalid'));
        $this->assertSame(ForumLayoutMode::Sidebar, ForumLayoutMode::fromOrDefault(null, ForumLayoutMode::Sidebar));
    }

    public function testForumLayoutContextImmutability(): void
    {
        $context = new ForumLayoutContext('tenant_1', 'default', ForumLayoutMode::Classic, 1);

        $this->assertSame('tenant_1', $context->tenantId);
        $this->assertSame('default', $context->themeName);
        $this->assertTrue($context->isClassic());
        $this->assertFalse($context->isSidebar());
        $this->assertSame(1, $context->version);

        $withSidebar = $context->withMode(ForumLayoutMode::Sidebar);
        $this->assertTrue($withSidebar->isSidebar());
        $this->assertFalse($withSidebar->isClassic());
        $this->assertSame($context->tenantId, $withSidebar->tenantId);

        $withVersion = $context->withVersion(2);
        $this->assertSame(2, $withVersion->version);
    }

    public function testRepositoryReturnsNullWhenNoSettingsExist(): void
    {
        $settings = $this->repository->getLayout('default', 'tenant_test');
        $this->assertNull($settings);
    }

    public function testServiceSavesAndResolvesLayoutMode(): void
    {
        $service = new ForumLayoutSettingsService($this->repository);

        $mode = $service->getMode('default', 'tenant_alpha');
        $this->assertSame(ForumLayoutMode::Classic, $mode);

        $newVersion = $service->saveMode('default', 'tenant_alpha', ForumLayoutMode::Sidebar, 1);
        $this->assertSame(1, $newVersion);

        $serviceWithCleanCache = new ForumLayoutSettingsService($this->repository);
        $resolvedMode = $serviceWithCleanCache->getMode('default', 'tenant_alpha');
        $this->assertSame(ForumLayoutMode::Sidebar, $resolvedMode);

        $context = $serviceWithCleanCache->getContext('default', 'tenant_alpha');
        $this->assertSame('tenant_alpha', $context->tenantId);
        $this->assertSame(ForumLayoutMode::Sidebar, $context->layout);
        $this->assertSame(1, $context->version);
    }

    public function testServiceThrowsOptimisticLockExceptionOnVersionConflict(): void
    {
        $service = new ForumLayoutSettingsService($this->repository);
        $service->saveMode('default', 'tenant_beta', ForumLayoutMode::Sidebar, 1);

        $this->expectException(OptimisticLockException::class);
        $service->saveMode('default', 'tenant_beta', ForumLayoutMode::Classic, 999);
    }

    public function testRepositoryThrowsOptimisticLockExceptionOnStaleVersion(): void
    {
        $this->repository->saveLayout('default', 'tenant_gamma', ForumLayoutMode::Sidebar, 1);

        $this->expectException(OptimisticLockException::class);
        $this->repository->saveLayout('default', 'tenant_gamma', ForumLayoutMode::Classic, 999);
    }

    public function testThemeResolutionServiceUsesForumLayoutService(): void
    {
        $layoutService = new ForumLayoutSettingsService($this->repository);
        $layoutService->saveMode('default', 'default', ForumLayoutMode::Sidebar, 1);

        $themeManager = new ThemeManager('default');
        $resolutionService = new ThemeResolutionService(
            themeManager: $themeManager,
            layoutSettingsService: $layoutService
        );

        $mode = $resolutionService->resolveLayout();
        $this->assertSame(ForumLayoutMode::Sidebar, $mode);

        $context = $resolutionService->resolveLayoutContext();
        $this->assertTrue($context->isSidebar());
    }

    public function testNavigationSidebarRendersIsolatedActiveSortLinks(): void
    {
        $oldUri = $_SERVER['REQUEST_URI'] ?? null;
        try {
            $threadsUrl = function_exists('route') ? route('threads.index') : route_path('threads.index');
            $threadsPath = (string)parse_url($threadsUrl, PHP_URL_PATH);
            $recentSeparator = str_contains($threadsPath, '?') ? '&' : '?';

            $_SERVER['REQUEST_URI'] = $threadsPath . $recentSeparator . 'sort=recent';
            ob_start();
            \App\Core\FileLoader::include('theme.default.navigation_sidebar', get_defined_vars());
            $htmlRecent = (string)ob_get_clean();

            $this->assertSame(1, preg_match('/<a [^>]*sort=recent[^>]*class="[^"]*sidebar-nav__link--active[^"]*"/', $htmlRecent));
            $this->assertSame(0, preg_match('/<a [^>]*sort=popular[^>]*class="[^"]*sidebar-nav__link--active[^"]*"/', $htmlRecent));

            $_SERVER['REQUEST_URI'] = $threadsPath . $recentSeparator . 'sort=popular';
            ob_start();
            \App\Core\FileLoader::include('theme.default.navigation_sidebar', get_defined_vars());
            $htmlPopular = (string)ob_get_clean();

            $this->assertSame(1, preg_match('/<a [^>]*sort=popular[^>]*class="[^"]*sidebar-nav__link--active[^"]*"/', $htmlPopular));
            $this->assertSame(0, preg_match('/<a [^>]*sort=recent[^>]*class="[^"]*sidebar-nav__link--active[^"]*"/', $htmlPopular));

            $_SERVER['REQUEST_URI'] = $threadsPath;
            ob_start();
            \App\Core\FileLoader::include('theme.default.navigation_sidebar', get_defined_vars());
            $htmlDefault = (string)ob_get_clean();

            $this->assertSame(1, preg_match('/<a [^>]*sort=recent[^>]*class="[^"]*sidebar-nav__link--active[^"]*"/', $htmlDefault));
            $this->assertSame(0, preg_match('/<a [^>]*sort=popular[^>]*class="[^"]*sidebar-nav__link--active[^"]*"/', $htmlDefault));
        } finally {
            if ($oldUri !== null) {
                $_SERVER['REQUEST_URI'] = $oldUri;
            } else {
                unset($_SERVER['REQUEST_URI']);
            }
        }
    }

    public function testThemeResolutionServiceRespectsPreviewMode(): void
    {
        $layoutService = new ForumLayoutSettingsService($this->repository);
        $layoutService->saveMode('default', 'default', ForumLayoutMode::Sidebar, 1);

        $themeManager = new ThemeManager('default');
        $resolutionService = new ThemeResolutionService(
            themeManager: $themeManager,
            layoutSettingsService: $layoutService
        );

        $this->assertFalse($resolutionService->isPreviewMode());
        $this->assertNull($resolutionService->getPreviewMode());
        $this->assertSame(ForumLayoutMode::Sidebar, $resolutionService->resolveLayout());

        $_SESSION['forum_layout_preview'] = 'classic';
        try {
            $this->assertTrue($resolutionService->isPreviewMode());
            $this->assertSame(ForumLayoutMode::Classic, $resolutionService->getPreviewMode());
            $this->assertSame(ForumLayoutMode::Classic, $resolutionService->resolveLayout());

            $context = $resolutionService->resolveLayoutContext();
            $this->assertTrue($context->isClassic());
        } finally {
            unset($_SESSION['forum_layout_preview']);
        }
    }

    public function testSidebarStateCookieRendersInitialStateCorrectly(): void
    {
        $origCookie = $_COOKIE['sidebar_state'] ?? null;
        try {
            $_COOKIE['sidebar_state'] = 'icons';
            ob_start();
            \App\Core\FileLoader::include('theme.default.navigation_sidebar', get_defined_vars());
            $htmlIcons = (string)ob_get_clean();
            $this->assertStringContainsString('data-sidebar-state="icons"', $htmlIcons);

            $_COOKIE['sidebar_state'] = 'closed';
            ob_start();
            \App\Core\FileLoader::include('theme.default.navigation_sidebar', get_defined_vars());
            $htmlClosed = (string)ob_get_clean();
            $this->assertStringContainsString('data-sidebar-state="closed"', $htmlClosed);

            unset($_COOKIE['sidebar_state']);
            ob_start();
            \App\Core\FileLoader::include('theme.default.navigation_sidebar', get_defined_vars());
            $htmlDefault = (string)ob_get_clean();
            $this->assertStringContainsString('data-sidebar-state="full"', $htmlDefault);
        } finally {
            if ($origCookie !== null) {
                $_COOKIE['sidebar_state'] = $origCookie;
            } else {
                unset($_COOKIE['sidebar_state']);
            }
        }
    }

    public function testThemeResolutionServiceRespectsCookieLayoutPreferenceAndFiltersSafely(): void
    {
        $origLayoutCookie = $_COOKIE['forum_layout_mode'] ?? null;
        $origAltCookie = $_COOKIE['layout_mode'] ?? null;
        $origThemeModeCookie = $_COOKIE['theme_mode'] ?? null;
        $origSessionPreview = $_SESSION['forum_layout_preview'] ?? null;

        try {
            $themeManager = new ThemeManager('default');
            $resolutionService = new ThemeResolutionService(themeManager: $themeManager);

            $_COOKIE['forum_layout_mode'] = 'sidebar';
            $this->assertSame(ForumLayoutMode::Sidebar, $resolutionService->resolveLayout());

            $_COOKIE['forum_layout_mode'] = 'classic';
            $this->assertSame(ForumLayoutMode::Classic, $resolutionService->resolveLayout());

            $_COOKIE['forum_layout_mode'] = 'unknown';
            $this->assertSame(ForumLayoutMode::Classic, $resolutionService->resolveLayout());

            unset($_COOKIE['forum_layout_mode']);
            $_COOKIE['layout_mode'] = 'sidebar';
            $this->assertSame(ForumLayoutMode::Sidebar, $resolutionService->resolveLayout());

            $_COOKIE['layout_mode'] = '<script>alert("xss")</script>';
            $this->assertSame(ForumLayoutMode::Classic, $resolutionService->resolveLayout());

            $_COOKIE['layout_mode'] = '../../etc/passwd';
            $this->assertSame(ForumLayoutMode::Classic, $resolutionService->resolveLayout());

            $_COOKIE['forum_layout_mode'] = 'sidebar';
            $_SESSION['forum_layout_preview'] = 'classic';
            $this->assertSame(ForumLayoutMode::Classic, $resolutionService->resolveLayout());
            unset($_SESSION['forum_layout_preview']);

            $_COOKIE['theme_mode'] = 'light';
            $this->assertSame('light', $resolutionService->resolveMode());

            $_COOKIE['theme_mode'] = 'dark';
            $this->assertSame('dark', $resolutionService->resolveMode());

            $_COOKIE['theme_mode'] = '"><img src=x onerror=alert(1)>';
            $this->assertSame('dark', $resolutionService->resolveMode());
        } finally {
            if ($origLayoutCookie !== null) {
                $_COOKIE['forum_layout_mode'] = $origLayoutCookie;
            } else {
                unset($_COOKIE['forum_layout_mode']);
            }

            if ($origAltCookie !== null) {
                $_COOKIE['layout_mode'] = $origAltCookie;
            } else {
                unset($_COOKIE['layout_mode']);
            }

            if ($origThemeModeCookie !== null) {
                $_COOKIE['theme_mode'] = $origThemeModeCookie;
            } else {
                unset($_COOKIE['theme_mode']);
            }

            if ($origSessionPreview !== null) {
                $_SESSION['forum_layout_preview'] = $origSessionPreview;
            } else {
                unset($_SESSION['forum_layout_preview']);
            }
        }
    }

    public function testSiteUrlAndUrlHelpersDoNotDuplicateAbsoluteUrls(): void
    {
        $this->assertSame('http://localhost:8080/threads', site_url('http://localhost:8080/threads'));
        $this->assertSame('https://example.com/categories', site_url('https://example.com/categories'));
        $this->assertSame('//cdn.example.com/logo.png', site_url('//cdn.example.com/logo.png'));
        $this->assertSame('#', site_url('#'));
        $this->assertSame('http://localhost:8080/threads', url('http://localhost:8080/threads'));
    }
}
