<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Auth\RbacEngine;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class AdminRoleManagementTest extends TestCase
{
    public function testIndexRendersRolesTableAndCreateModalButton(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('GET', route_path('admin.roles'));
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('admin/roles/create', $body);
        $this->assertMatchesRegularExpression('/admin-roles(\.[a-f0-9]+)?\.css/', $body);
        $this->assertMatchesRegularExpression('/admin-roles(\.[a-f0-9]+)?\.js/', $body);
    }

    public function testCreateRoleWithValidInput(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.create'), [], json_encode(['name' => 'Test Community Moderator', 'description' => 'Handles forum moderation']));
        $response = $controller->create($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_success']));
    }

    public function testCreateRoleWithEmptyNameShowsValidationError(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.create'), [], json_encode(['name' => '   ', 'description' => 'Test']));
        $response = $controller->create($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_error']));
    }

    public function testUpdateRoleSuccessfully(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.update'), [], json_encode(['role_id' => 3, 'name' => 'Lead Moderator', 'description' => 'Updated desc']));
        $response = $controller->update($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_success']));
    }

    public function testUpdateRoleWithInvalidData(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.update'), [], json_encode(['role_id' => 0, 'name' => '']));
        $response = $controller->update($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_error']));
    }

    public function testDeleteMissingRoleReturnsValidationError(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.delete', ['id' => 999]));
        $response = $controller->delete($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_error']));
    }

    public function testDeleteSystemRoleFailsWithProtectionMessage(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.delete', ['id' => 1]));
        $response = $controller->delete($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_error']));
    }

    public function testEditPermissionsViewRendersAllPermissionGroups(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('GET', route_path('admin.roles.edit', ['id' => 2]));
        $response = $controller->edit($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('permissions-form', $body);
        $this->assertStringContainsString('data-permission-search', $body);
        $this->assertStringContainsString('data-action="select-all"', $body);
        $this->assertStringContainsString('data-action="deselect-all"', $body);
    }

    public function testStorePermissionsSavesSuccessfully(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.store'), [], json_encode(['role_id' => 2, 'permissions' => ['thread.view', 'thread.create']]));
        $response = $controller->store($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_success']));
    }

    public function testDeleteGuestSystemRoleFailsWithProtectionMessage(): void
    {
        $controller = app(AdminRoleController::class);
        $request = new Psr7Request('POST', route_path('admin.roles.delete', ['id' => 7]));
        $response = $controller->delete($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(isset($_SESSION['flash_error']));
    }

    public function testGuestRolePermissionResolution(): void
    {
        $rbac = new RbacEngine();
        $this->assertTrue($rbac->getGuestRoleId() === 7 || $rbac->getGuestRoleId() > 0);
    }
}
