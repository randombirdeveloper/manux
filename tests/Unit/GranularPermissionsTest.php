<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Auth\RbacEngine;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;

class GranularPermissionsTest extends TestCase
{
    public function testRbacEngineGrantsSuperAdminAllPermissions(): void
    {
        $rbac = new RbacEngine();
        assert($rbac->userHasPermission(1, 'thread.delete_any') === true, 'Admin role 1 should have all permissions');
        assert($rbac->userHasPermission(1, 'settings.edit') === true, 'Admin role 1 should have settings.edit');
        assert($rbac->userHasPermission(1, 'non_existent_perm') === true, 'Admin role 1 has root bypass');
    }

    public function testAdminRoleControllerRendersGranularPermissionsMatrix(): void
    {
        $controller = new AdminRoleController();
        $res = $controller->index(new Psr7Request('GET', '/admin/roles'));

        assert($res->getStatusCode() === 200, 'Role controller status should be 200');
        $body = (string)$res->getBody();

        assert(str_contains($body, 'thread.delete_any') || str_contains($body, 'thread.view'), 'Role view should render granular permissions');
        assert(str_contains($body, 'category.delete') || str_contains($body, 'category.create'), 'Role view should contain category permissions');
    }
}
