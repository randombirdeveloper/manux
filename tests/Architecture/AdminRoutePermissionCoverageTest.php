<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class AdminRoutePermissionCoverageTest extends TestCase
{
    public function testEveryProtectedAdminRouteHasResourcePermissionMetadata(): void
    {
        $routes = \App\Core\FileLoader::load('routes.registry');
        $public = ['admin.login', 'admin.login.post', 'admin.logout', 'admin.password.request', 'admin.password.email'];
        $violations = [];

        foreach ($routes as $route) {
            $name = (string)($route['name'] ?? '');
            if (!str_starts_with($name, 'admin.') || in_array($name, $public, true)) {
                continue;
            }

            $permission = (string)($route['permission'] ?? '');
            if ($permission === '' || str_starts_with($permission, 'admin.')) {
                $violations[] = $name;
            }
        }

        self::assertSame([], $violations);
    }
}
