<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Http\Psr7Request;
use App\Http\Router;

class ArrayMultilingualRouteTest extends TestCase
{
    public function testRouteRegistryStructureAndTypes(): void
    {
        $registry = require __DIR__ . '/../../routes/route_registry.php';
        assert(is_array($registry), 'Route registry must return an array');
        assert(isset($registry['admin.dashboard']), 'Route admin.dashboard must exist');

        $adminDashboard = $registry['admin.dashboard'];
        assert($adminDashboard['name'] === 'admin.dashboard', 'Route name must match key');
        assert($adminDashboard['permission'] === 'admin.access', 'Route permission must be admin.access');
        assert(isset($adminDashboard['href']), 'Route href must exist');
        assert(isset($adminDashboard['slug']), 'Route slug must exist');
    }

    public function testRouteHelperGeneratesLocalizedUrls(): void
    {
        $enUrl = route('admin.settings.index', [], 'en');
        assert(str_contains($enUrl, '/admin/settings'), "English settings route should contain /admin/settings: {$enUrl}");

        $trUrl = route('admin.settings.index', [], 'tr');
        assert(str_contains($trUrl, '/admin/ayarlar'), "Turkish settings route should contain /admin/ayarlar: {$trUrl}");

        $deUrl = route('admin.settings.index', [], 'de');
        assert(str_contains($deUrl, '/admin/einstellungen'), "German settings route should contain /admin/einstellungen: {$deUrl}");

        $paramUrl = route('admin.builder', ['slug' => 'main_layout'], 'tr');
        assert(str_contains($paramUrl, '/admin/tasarlayici/main_layout'), "Parameter interpolation in route helper failed: {$paramUrl}");
    }

    public function testWebRoutesRegisterInRouter(): void
    {
        $router = new Router();
        require __DIR__ . '/../../routes/web.php';

        $resEng = $router->handle(new Psr7Request('GET', '/admin/settings'));
        $resTr = $router->handle(new Psr7Request('GET', '/admin/ayarlar'));
        $resDe = $router->handle(new Psr7Request('GET', '/admin/einstellungen'));

        assert($resEng->getStatusCode() === 200, 'EN settings route status should be 200');
        assert($resTr->getStatusCode() === 200, 'TR settings route status should be 200');
        assert($resDe->getStatusCode() === 200, 'DE settings route status should be 200');
    }
}
