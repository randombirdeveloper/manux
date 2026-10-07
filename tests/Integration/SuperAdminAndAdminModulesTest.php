<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Core\Container;
use App\Database\EntityManager;
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use App\Http\Psr7Request;
use App\Http\Router;
use App\Http\Controllers\Admin\AdminContactController;
use App\Http\Controllers\Admin\AdminLanguageController;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Controllers\Admin\AdminPluginController;
use App\Http\Controllers\Admin\AdminPrivateMessageController;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Http\Controllers\Admin\AdminThemeController;
use App\Http\Controllers\Admin\AdminTopicController;
use App\Http\Controllers\Admin\AdminUiShowcaseController;
use App\Security\SuperAdminGuard;
use App\Settings\SettingsSchemaManager;
use App\View\Components\DataTableComponent;
use PHPUnit\Framework\TestCase;
use Tests\Support\AdminCategoryControllerFactory;

class SuperAdminAndAdminModulesTest extends TestCase
{
    public function testSuperAdminGuardCentralFunction(): void
    {
        $this->assertTrue(SuperAdminGuard::isSuperAdmin(1));
        $this->assertTrue(SuperAdminGuard::isSuperAdmin('1'));
        $this->assertFalse(SuperAdminGuard::isSuperAdmin(999));
    }

    public function testDataTableComponentRendersTableSkeleton(): void
    {
        $dt = new DataTableComponent();
        $columns = [
            ['key' => 'name', 'label' => 'Name'],
        ];
        $items = [
            ['name' => 'Test Item'],
        ];
        $actions = [
            ['label' => 'Edit', 'type' => 'secondary', 'url' => '#'],
        ];

        $html = $dt->render($columns, $items, $actions);
        $this->assertStringContainsString('<table class="table">', $html);
        $this->assertStringContainsString('Test Item', $html);
    }

    public function testDataTableComponentPaginationAndFormatter(): void
    {
        $dt = new DataTableComponent();
        $columns = [
            [
                'key' => 'status',
                'label' => 'Status',
                'formatter' => function ($val) {
                    return "<span>" . strtoupper($val) . "</span>";
                }
            ],
        ];
        $items = [
            ['status' => 'active'],
        ];
        $pagination = [
            'current_page' => 1,
            'total_pages' => 3,
        ];

        $html = $dt->render($columns, $items, [], $pagination);
        $this->assertStringContainsString('<span>ACTIVE</span>', $html);
        $this->assertStringContainsString('?page=2', $html);
        $this->assertStringContainsString('?page=3', $html);
    }

    public function testSettingsSchemaManagerGetSchemaAndUpdates(): void
    {
        $manager = new SettingsSchemaManager();
        $schema = $manager->getSchema();

        $this->assertTrue(isset($schema['registration_open']));
        $this->assertTrue(isset($schema['threads_per_page']));

        $manager->updateSetting('threads_per_page', 25);
        $updatedSchema = $manager->getSchema();
        $this->assertEquals(25, $updatedSchema['threads_per_page']['value']);
    }

    public function testAdminModuleControllersRespond200(): void
    {
        $entityManager = new EntityManager();
        $permissions = new RbacEngine(
            new \App\Infrastructure\Persistence\EntityManagerRoleRepository($entityManager),
            new \App\Infrastructure\Persistence\EntityManagerPermissionRepository($entityManager),
            new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository($entityManager)
        );
        $authorization = new EntityManagerPrincipalAuthorization($entityManager, $permissions);
        $container = Container::getInstance();
        (new \App\Providers\InfrastructureServiceProvider($container))->register();
        $container->instance(EntityStoreInterface::class, $entityManager);
        $container->instance(PermissionCheckerInterface::class, $permissions);
        $request = (new Psr7Request('GET', route_path('admin.dashboard')))
            ->withAttribute('user_id', 1)
            ->withAttribute('role_id', 1)
            ->withAttribute('auth_user_id', 1);

        $showcaseController = app(AdminUiShowcaseController::class);
        $this->assertEquals(200, $showcaseController->showcase($request)->getStatusCode());

        $pluginController = app(AdminPluginController::class);
        $this->assertEquals(200, $pluginController->index($request)->getStatusCode());

        $themeController = app(AdminThemeController::class);
        $this->assertEquals(200, $themeController->index($request)->getStatusCode());

        $langController = app(AdminLanguageController::class);
        $this->assertEquals(200, $langController->index($request)->getStatusCode());

        $catController = app(\App\Http\Controllers\Admin\AdminCategoryController::class);
        $this->assertEquals(200, $catController->index($request)->getStatusCode());

        $tokenController = app(\App\Http\Controllers\Admin\AdminTokenController::class);
        $this->assertEquals(200, $tokenController->index($request)->getStatusCode());

        $backupController = app(\App\Http\Controllers\Admin\AdminBackupController::class);
        $this->assertEquals(200, $backupController->index($request)->getStatusCode());

        $topicController = app(AdminTopicController::class);
        $this->assertEquals(200, $topicController->index($request)->getStatusCode());

        $memberController = \Tests\Support\AdminMemberControllerFactory::create($entityManager);
        $this->assertEquals(200, $memberController->index($request)->getStatusCode());

        $roleController = app(AdminRoleController::class);
        $this->assertEquals(200, $roleController->index($request)->getStatusCode());

        $contactController = app(AdminContactController::class);
        $this->assertEquals(200, $contactController->index($request)->getStatusCode());

        $socialController = app(AdminSocialController::class);
        $this->assertEquals(200, $socialController->index($request)->getStatusCode());

        $pmController = app(AdminPrivateMessageController::class);
        $this->assertEquals(200, $pmController->index($request)->getStatusCode());

        $settingsController = app(AdminSettingsController::class);
        $this->assertEquals(200, $settingsController->index($request)->getStatusCode());
    }

    public function testLocalizedAdminRoutesResolvableInRouter(): void
    {
        $entityManager = new \App\Database\EntityManager();
        $role = $entityManager->findOneBy(\App\Domain\Entities\Role::class, ['code' => 'super_admin']);
        $user = $entityManager->findOneBy(\App\Domain\Entities\User::class, ['username' => 'admin']);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = ['admin_authenticated' => true, 'user_id' => $user?->id, 'role_id' => $role?->id];
        $container = \App\Core\Container::getInstance();
        $permissions = new \App\Auth\RbacEngine(
            new \App\Infrastructure\Persistence\EntityManagerRoleRepository($entityManager),
            new \App\Infrastructure\Persistence\EntityManagerPermissionRepository($entityManager),
            new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository($entityManager)
        );
        $authorization = new \App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization($entityManager, $permissions);
        $container->instance(\App\Auth\Contracts\PermissionCheckerInterface::class, $permissions);
        $container->instance(\App\Application\Contracts\PrincipalAuthorizationInterface::class, $authorization);
        $app = \App\Core\FileLoader::load('bootstrap.app');
        $router = $app->getRouter();

        $englishReq = new Psr7Request('GET', route_path('admin.members.store'));
        $trReq = new Psr7Request('GET', route_path('admin.members', [], 'tr'));
        $deReq = new Psr7Request('GET', route_path('admin.members', [], 'de'));

        $resEng = $router->handle($englishReq);
        $resTr = $router->handle($trReq);
        $resDe = $router->handle($deReq);

        $this->assertEquals(200, $resEng->getStatusCode());
        $this->assertEquals(200, $resTr->getStatusCode());
        $this->assertEquals(200, $resDe->getStatusCode());
    }

    public function testAdminTranslationsCompleteness(): void
    {
        $en = \App\Core\FileLoader::load('lang/en/admin.php');
        $tr = \App\Core\FileLoader::load('lang/tr/admin.php');
        $de = \App\Core\FileLoader::load('lang/de/admin.php');

        $this->assertTrue(isset($en['nav']));
        $this->assertTrue(isset($tr['nav']));
        $this->assertTrue(isset($de['nav']));

        $this->assertTrue(isset($en['routes']));
        $this->assertTrue(isset($tr['routes']));
        $this->assertTrue(isset($de['routes']));

        $this->assertEquals('uyeler', $tr['routes']['members']);
        $this->assertEquals('mitglieder', $de['routes']['members']);
    }
}
