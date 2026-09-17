<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Http\Psr7Request;
use App\Http\Router;

class ArrayMultilingualRouteTest extends TestCase
{
    public function testRouteRegistryStructureAndTypes(): void
    {
        $registry = \App\Core\FileLoader::load('routes.registry');
        $this->assertTrue(is_array($registry), 'Route registry must return an array');
        $this->assertTrue(isset($registry['admin.dashboard']), 'Route admin.dashboard must exist');

        $adminDashboard = $registry['admin.dashboard'];
        $this->assertTrue($adminDashboard['name'] === 'admin.dashboard', 'Route name must match key');
        $this->assertTrue($adminDashboard['permission'] === 'system.admin_access', 'Route permission must be admin.access');
        $this->assertTrue(isset($adminDashboard['href']), 'Route href must exist');
        $this->assertTrue(isset($adminDashboard['slug']), 'Route slug must exist');
    }

    public function testRouteHelperGeneratesLocalizedUrls(): void
    {
        $enUrl = route('admin.settings', [], 'en');
        $this->assertTrue(str_contains($enUrl, route_path('admin.settings.store')), "English settings route should contain /admin/settings: {$enUrl}");

        $trUrl = route('admin.settings', [], 'tr');
        $this->assertTrue(str_contains($trUrl, route_path('admin.settings.store', [], 'tr')), "Turkish settings route should contain /admin/ayarlar: {$trUrl}");

        $deUrl = route('admin.settings', [], 'de');
        $this->assertTrue(str_contains($deUrl, route_path('admin.settings.store', [], 'de')), "German settings route should contain /admin/einstellungen: {$deUrl}");

        $paramUrl = route('admin.builder', ['slug' => 'main_layout'], 'tr');
        $this->assertTrue(str_contains($paramUrl, route_path('admin.builder', ['slug' => 'main_layout'], 'tr')), "Parameter interpolation in route helper failed: {$paramUrl}");
    }

    public function testWebRoutesRegisterInRouter(): void
    {
        $entityManager = new \App\Database\EntityManager();
        $role = $entityManager->findOneBy(\App\Domain\Entities\Role::class, ['code' => 'super_admin']);
        $user = $entityManager->findOneBy(\App\Domain\Entities\User::class, ['username' => 'admin']);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = ['admin_authenticated' => true, 'user_id' => $user?->id, 'role_id' => $role?->id];
        $router = new Router();
        \App\Core\FileLoader::load('routes.web', ['router' => $router]);

        $resEng = $router->handle(new Psr7Request('GET', route_path('admin.settings.store')));
        $resTr = $router->handle(new Psr7Request('GET', route_path('admin.settings.store', [], 'tr')));
        $resDe = $router->handle(new Psr7Request('GET', route_path('admin.settings.store', [], 'de')));

        $this->assertTrue($resEng->getStatusCode() === 200, 'EN settings route status should be 200');
        $this->assertTrue($resTr->getStatusCode() === 200, 'TR settings route status should be 200');
        $this->assertTrue($resDe->getStatusCode() === 200, 'DE settings route status should be 200');
    }
}
