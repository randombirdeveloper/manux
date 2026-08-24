<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Psr7Request;
use App\Http\Router;
use App\Http\Controllers\Admin\AdminCategoryController;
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

        $this->assertArrayHasKey('registration_open', $schema);
        $this->assertArrayHasKey('threads_per_page', $schema);

        $manager->updateSetting('threads_per_page', 25);
        $updatedSchema = $manager->getSchema();
        $this->assertEquals(25, $updatedSchema['threads_per_page']['value']);
    }

    public function testAdminModuleControllersRespond200(): void
    {
        $request = new Psr7Request('GET', '/admin');

        $showcaseController = new AdminUiShowcaseController();
        $this->assertEquals(200, $showcaseController->showcase($request)->getStatusCode());

        $pluginController = new AdminPluginController();
        $this->assertEquals(200, $pluginController->index($request)->getStatusCode());

        $themeController = new AdminThemeController();
        $this->assertEquals(200, $themeController->index($request)->getStatusCode());

        $langController = new AdminLanguageController();
        $this->assertEquals(200, $langController->index($request)->getStatusCode());

        $catController = new AdminCategoryController();
        $this->assertEquals(200, $catController->index($request)->getStatusCode());

        $topicController = new AdminTopicController();
        $this->assertEquals(200, $topicController->index($request)->getStatusCode());

        $memberController = new AdminMemberController();
        $this->assertEquals(200, $memberController->index($request)->getStatusCode());

        $roleController = new AdminRoleController();
        $this->assertEquals(200, $roleController->index($request)->getStatusCode());

        $contactController = new AdminContactController();
        $this->assertEquals(200, $contactController->index($request)->getStatusCode());

        $socialController = new AdminSocialController();
        $this->assertEquals(200, $socialController->index($request)->getStatusCode());

        $pmController = new AdminPrivateMessageController();
        $this->assertEquals(200, $pmController->index($request)->getStatusCode());

        $settingsController = new AdminSettingsController();
        $this->assertEquals(200, $settingsController->index($request)->getStatusCode());
    }

    public function testLocalizedAdminRoutesResolvableInRouter(): void
    {
        $router = new Router();
        require __DIR__ . '/../../routes/web.php';

        $englishReq = new Psr7Request('GET', '/admin/members');
        $trReq = new Psr7Request('GET', '/admin/uyeler');
        $deReq = new Psr7Request('GET', '/admin/mitglieder');

        $resEng = $router->dispatch($englishReq);
        $resTr = $router->dispatch($trReq);
        $resDe = $router->dispatch($deReq);

        $this->assertEquals(200, $resEng->getStatusCode());
        $this->assertEquals(200, $resTr->getStatusCode());
        $this->assertEquals(200, $resDe->getStatusCode());
    }

    public function testAdminTranslationsCompleteness(): void
    {
        $en = require __DIR__ . '/../../lang/en/admin.php';
        $tr = require __DIR__ . '/../../lang/tr/admin.php';
        $de = require __DIR__ . '/../../lang/de/admin.php';

        $this->assertArrayHasKey('nav', $en);
        $this->assertArrayHasKey('nav', $tr);
        $this->assertArrayHasKey('nav', $de);

        $this->assertArrayHasKey('routes', $en);
        $this->assertArrayHasKey('routes', $tr);
        $this->assertArrayHasKey('routes', $de);

        $this->assertEquals('uyeler', $tr['routes']['members']);
        $this->assertEquals('mitglieder', $de['routes']['members']);
    }
}
