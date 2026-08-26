<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;

class AdminRoleManagementTest
{
    public function testIndexRendersRolesTableAndCreateModalButton(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('GET', '/admin/roles');
        $response = $controller->index($request);

        assert($response->getStatusCode() === 200);
        $body = (string)$response->getBody();
        assert(str_contains($body, 'admin/roles/create'));
        assert(str_contains($body, 'admin-roles.css'));
        assert(str_contains($body, 'admin-roles.js'));
    }

    public function testCreateRoleWithValidInput(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/create', [], json_encode(['name' => 'Test Community Moderator', 'description' => 'Handles forum moderation']));
        $response = $controller->create($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_success']));
    }

    public function testCreateRoleWithEmptyNameShowsValidationError(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/create', [], json_encode(['name' => '   ', 'description' => 'Test']));
        $response = $controller->create($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_error']));
    }

    public function testUpdateRoleSuccessfully(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/update', [], json_encode(['role_id' => 3, 'name' => 'Lead Moderator', 'description' => 'Updated desc']));
        $response = $controller->update($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_success']));
    }

    public function testUpdateRoleWithInvalidData(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/update', [], json_encode(['role_id' => 0, 'name' => '']));
        $response = $controller->update($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_error']));
    }

    public function testDeleteCustomRoleSuccessfully(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/delete/999');
        $response = $controller->delete($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_success']));
    }

    public function testDeleteSystemRoleFailsWithProtectionMessage(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/delete/1');
        $response = $controller->delete($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_error']));
    }

    public function testEditPermissionsViewRendersAllPermissionGroups(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('GET', '/admin/roles/edit/2');
        $response = $controller->edit($request);

        assert($response->getStatusCode() === 200);
        $body = (string)$response->getBody();
        assert(str_contains($body, 'permissions-form'));
        assert(str_contains($body, 'data-permission-search'));
        assert(str_contains($body, 'data-action="select-all"'));
        assert(str_contains($body, 'data-action="deselect-all"'));
    }

    public function testStorePermissionsSavesSuccessfully(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/permissions', [], json_encode(['role_id' => 2, 'permissions' => ['thread.view', 'thread.create']]));
        $response = $controller->store($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_success']));
    }

    public function testDeleteGuestSystemRoleFailsWithProtectionMessage(): void
    {
        $controller = new AdminRoleController();
        $request = new Psr7Request('POST', '/admin/roles/delete/7');
        $response = $controller->delete($request);

        assert($response->getStatusCode() === 302);
        assert(isset($_SESSION['flash_error']));
    }

    public function testGuestRolePermissionResolution(): void
    {
        $rbac = new \App\Auth\RbacEngine();
        assert($rbac->getGuestRoleId() === 7 || $rbac->getGuestRoleId() > 0);
    }
}
