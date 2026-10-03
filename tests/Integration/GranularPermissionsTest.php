<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Auth\RbacEngine;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Psr7Request;
use App\Database\EntityManager;
use App\Domain\Entities\Role;

class GranularPermissionsTest extends TestCase
{
    public function testRbacEngineGrantsSuperAdminAllPermissions(): void
    {
        $rbac = new RbacEngine();
        $em = new EntityManager();
        $role = $em->findOneBy(Role::class, ['code' => 'super_admin'])
            ?? $em->findOneBy(Role::class, ['slug' => 'super_admin'])
            ?? $em->find(Role::class, 1);
        $roleId = (int)($role?->id ?? 1);
        $this->assertTrue($rbac->roleHasPermission($roleId, 'thread.delete_any'));
        $this->assertTrue($rbac->roleHasPermission($roleId, 'settings.edit'));

        $memberRole = (new EntityManager())->findOneBy(Role::class, ['code' => 'member']);
        $memberRoleId = (int)($memberRole?->id ?? 4);
        $this->assertFalse($rbac->roleHasPermission($memberRoleId, 'non_existent_perm'));
    }

    public function testAdminRoleControllerRendersGranularPermissionsMatrix(): void
    {
        $controller = app(AdminRoleController::class);
        $res = $controller->edit(new Psr7Request('GET', route_path('admin.roles.edit', ['id' => 1])));

        $this->assertTrue($res->getStatusCode() === 200, 'Role controller status should be 200');
        $body = (string)$res->getBody();

        $this->assertTrue(str_contains($body, 'thread.delete_any') || str_contains($body, 'thread.view'), 'Role view should render granular permissions');
        $this->assertTrue(str_contains($body, 'category.delete') || str_contains($body, 'category.create'), 'Role view should contain category permissions');
    }
}
