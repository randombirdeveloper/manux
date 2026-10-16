<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Themes\ThemeAdminService;
use App\Application\Services\ForumLayoutSettingsService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Repositories\ThemeRepositoryInterface;
use App\Domain\ValueObjects\ForumLayoutMode;
use App\Http\Controllers\Admin\AdminThemeController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Infrastructure\Persistence\PdoForumLayoutSettingsRepository;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;

final class AdminThemeLayoutControllerTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;
    private ForumLayoutSettingsService $layoutService;
    private AdminThemeController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);

        $repo = new PdoForumLayoutSettingsRepository($this->entityManager);
        $this->layoutService = new ForumLayoutSettingsService($repo);

        $themeManager = new ThemeManager('default');
        $themeAdminService = new ThemeAdminService($themeManager);

        $translator = new Translator();
        $responder = new AdminResponder();

        $pageBuilderRenderer = new \App\View\PageBuilder\PageBuilderRenderer();
        $revisionRepo = new \App\Infrastructure\Persistence\PdoForumLayoutRevisionRepository($this->entityManager);

        $this->controller = new AdminThemeController(
            themeService: $themeAdminService,
            responder: $responder,
            translator: $translator,
            layoutSettingsService: $this->layoutService,
            themeManager: $themeManager,
            pageBuilderRenderer: $pageBuilderRenderer,
            revisionRepo: $revisionRepo,
            themeDefaultsService: new \App\Modules\Experience\Application\Service\ThemeDefaultsService(),
            packageInstaller: new \App\Services\Extension\ExtensionPackageInstaller()
        );
    }

    public function testLayoutGetReturnsHtmlResponse(): void
    {
        $request = new Psr7Request('GET', route_path('admin.themes.layout.update'));
        $response = $this->controller->layout($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('name="mode"', $body);
    }

    public function testLayoutUpdateChangesLayoutMode(): void
    {
        $request = (new Psr7Request('POST', route_path('admin.themes.layout.update')))
            ->withParsedBody([
                'mode' => 'sidebar',
                'expected_version' => 1,
            ]);

        $response = $this->controller->updateLayout($request);
        $this->assertSame(303, $response->getStatusCode());

        $mode = $this->layoutService->getMode('default', 'default');
        $this->assertSame(ForumLayoutMode::Sidebar, $mode);
    }

    public function testLayoutUpdateHandlesOptimisticLockConflict(): void
    {
        $this->layoutService->saveMode('default', 'default', ForumLayoutMode::Sidebar, 1);

        $request = (new Psr7Request('POST', route_path('admin.themes.layout.update')))
            ->withParsedBody([
                'mode' => 'classic',
                'expected_version' => 999,
            ]);

        $response = $this->controller->updateLayout($request);
        $this->assertSame(409, $response->getStatusCode());

        $mode = $this->layoutService->getMode('default', 'default');
        $this->assertSame(ForumLayoutMode::Sidebar, $mode);
    }

    public function testLayoutUpdateRejectsInvalidMode(): void
    {
        $request = (new Psr7Request('POST', route_path('admin.themes.layout.update')))
            ->withParsedBody([
                'mode' => 'invalid_mode',
                'expected_version' => 1,
            ]);

        $response = $this->controller->updateLayout($request);
        $this->assertSame(302, $response->getStatusCode());

        $mode = $this->layoutService->getMode('default', 'default');
        $this->assertSame(ForumLayoutMode::Classic, $mode);
    }

    public function testLayoutPreviewRedirectsToLivePreview(): void
    {
        $request = (new Psr7Request('GET', route_path('admin.themes.layout.preview')))
            ->withQueryParams(['mode' => 'sidebar']);

        $response = $this->controller->previewLayout($request);
        $this->assertSame(303, $response->getStatusCode());
        $this->assertSame('/?preview_layout=sidebar', $response->getHeaderLine('Location'));
        $this->assertSame('sidebar', $_SESSION['forum_layout_preview'] ?? null);

        $exitRequest = (new Psr7Request('GET', route_path('admin.themes.layout.preview')))
            ->withQueryParams(['action' => 'exit']);
        $exitResponse = $this->controller->previewLayout($exitRequest);
        $this->assertArrayNotHasKey('forum_layout_preview', $_SESSION);
    }

    public function testLayoutPreviewReturnsJsonResponseWhenAcceptHeaderPresent(): void
    {
        $request = (new Psr7Request('POST', route_path('admin.themes.layout.preview')))
            ->withHeader('Accept', 'application/json')
            ->withParsedBody(['mode' => 'sidebar']);

        $response = $this->controller->previewLayout($request);
        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('preview_url', $body);
    }

    public function testLayoutGetPassesCurrentModeAndVersion(): void
    {
        $this->layoutService->saveMode('default', 'default', ForumLayoutMode::Sidebar, 1);

        $request = new Psr7Request('GET', route_path('admin.themes.layout.update'));
        $response = $this->controller->layout($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('expected_version', $body);
    }
}
