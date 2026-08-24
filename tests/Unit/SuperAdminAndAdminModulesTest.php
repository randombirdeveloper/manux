<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Psr7Request;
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
}
