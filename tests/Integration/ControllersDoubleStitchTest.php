<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\EntityManager;
use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminContactController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminLanguageController;
use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Controllers\Admin\AdminPluginController;
use App\Http\Controllers\Admin\AdminPrivateMessageController;
use App\Http\Controllers\Admin\AdminQueueController;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Cqrs\CommandBus;
use App\I18n\Translator;
use Tests\Fixtures\PrincipalAuthorizationFake;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\AdminSearchController;
use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Http\Responders\AdminResponder;
use App\Search\SearchManager;
use App\View\TemplateEngine;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Http\Controllers\Admin\AdminThemeController;
use App\Http\Controllers\Admin\AdminTopicController;
use App\Http\Controllers\Admin\AdminUiShowcaseController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\ThreadApiController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;
use Tests\Support\AdminCategoryControllerFactory;

class ControllersDoubleStitchTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->em = new EntityManager();
    }

    public function testAdminDashboardControllerStats(): void
    {
        $translator = new Translator();
        $controller = new AdminDashboardController(
            new \App\Application\Admin\Dashboard\DashboardQueryService(
                new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em),
                new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
                new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em),
                new \App\Infrastructure\Persistence\EntityReportRepository($this->em)
            ),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
        $request = new Psr7Request('GET', '/admin/stats');
        $response = $controller->stats($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testAdminMemberControllerRender(): void
    {
        $controller = \Tests\Support\AdminMemberControllerFactory::create($this->em);
        $request = new Psr7Request('GET', route_path('admin.members.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminTopicControllerRender(): void
    {
        $controller = app(AdminTopicController::class);
        $request = new Psr7Request('GET', route_path('admin.topics.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminCategoryControllerRender(): void
    {
        $controller = AdminCategoryControllerFactory::create($this->em);
        $request = new Psr7Request('GET', route_path('admin.categories.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminRoleControllerRender(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('GET', route_path('admin.roles'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminSettingsControllerRender(): void
    {
        $controller = app(AdminSettingsController::class);
        $request = new Psr7Request('GET', route_path('admin.settings.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminLanguageControllerRender(): void
    {
        $controller = app(AdminLanguageController::class);
        $request = new Psr7Request('GET', route_path('admin.languages.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminPluginControllerRender(): void
    {
        $container = \App\Core\Container::getInstance();
        (new \App\Providers\InfrastructureServiceProvider($container))->register();
        $controller = app(AdminPluginController::class);
        $request = new Psr7Request('GET', route_path('admin.plugins.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminThemeControllerRender(): void
    {
        $controller = app(AdminThemeController::class);
        $request = new Psr7Request('GET', route_path('admin.themes.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminLogControllerLogs(): void
    {
        $controller = app(AdminLogController::class);
        $request = new Psr7Request('GET', route_path('admin.logs'));
        $response = $controller->logs($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminQueueControllerStats(): void
    {
        $translator = new Translator();
        $controller = new AdminQueueController(
            new \App\Application\Admin\Queue\QueueAdminService(new EntityFailedJobRepository($this->em)),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
        $request = new Psr7Request('GET', '/admin/queue/stats');
        $response = $controller->stats($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminAuditControllerRender(): void
    {
        $translator = new Translator();
        $controller = new AdminAuditController(
            new \App\Application\Admin\Audit\AuditQueryService(
                new \App\Infrastructure\Persistence\EntityManagerAuditLogRepository($this->em)
            ),
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
        $request = new Psr7Request('GET', route_path('admin.audit'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminContactControllerRender(): void
    {
        $controller = app(AdminContactController::class);
        $request = new Psr7Request('GET', route_path('admin.contact.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminSocialControllerRender(): void
    {
        $controller = app(AdminSocialController::class);
        $request = new Psr7Request('GET', route_path('admin.social.store'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminPrivateMessageControllerRender(): void
    {
        $controller = app(AdminPrivateMessageController::class);
        $request = new Psr7Request('GET', route_path('admin.private_messages'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminUiShowcaseControllerShowcase(): void
    {
        $controller = app(AdminUiShowcaseController::class);
        $request = new Psr7Request('GET', route_path('admin.ui_showcase'));
        $response = $controller->showcase($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminSearchControllerLiveSearch(): void
    {
        $translator = new Translator();
        $provider = new class () implements SpotlightSearchProviderInterface {
            public function search(string $query): array
            {
                return [];
            }
        };
        $searchService = new \App\Application\Admin\Search\AdminSearchService(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em),
            new SearchManager(),
            $provider
        );
        $controller = new AdminSearchController(
            $searchService,
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
        $request = new Psr7Request('GET', route_path('admin.search.live') . '?q=test');
        $response = $controller->liveSearch($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testApiV1ThreadControllerIndex(): void
    {
        $controller = new ThreadApiController(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            app(CommandBus::class),
            new Translator(),
            new PrincipalAuthorizationFake()
        );
        $request = new Psr7Request('GET', route_path('api.v1.post.threads'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testApiV1CategoryControllerIndex(): void
    {
        $controller = new CategoryApiController(new \App\Infrastructure\Persistence\EntityManagerCategoryRepository($this->em));
        $request = new Psr7Request('GET', route_path('api.v1.post.categories'));
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testApiV1NotificationControllerIndex(): void
    {
        $controller = new NotificationApiController(new \App\Infrastructure\Persistence\EntityManagerNotificationRepository($this->em));
        $request = (new Psr7Request('GET', route_path('api.v1.get.notifications')))->withAttribute('auth_user_id', 1);
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testApiV1AuthApiControllerLoginInvalidCredentials(): void
    {
        $controller = new AuthApiController(new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em));
        $request = new Psr7Request('POST', route_path('api.v1.post.auth.login'), [], json_encode(['email' => 'invalid@user.com', 'password' => 'wrongpass']));
        $response = $controller->login($request);

        $this->assertContains($response->getStatusCode(), [400, 401, 422]);
    }
}
