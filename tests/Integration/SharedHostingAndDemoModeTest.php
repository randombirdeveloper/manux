<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Middlewares\DemoModeMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Router;
use App\Settings\SettingsSchemaManager;

class SharedHostingAndDemoModeTest extends TestCase
{
    public function testApacheHtaccessFilesExist(): void
    {
        $rootHtaccess = __DIR__ . '/../../.htaccess';
        $publicHtaccess = __DIR__ . '/../../public/.htaccess';

        $this->assertTrue(file_exists($rootHtaccess), 'Root .htaccess file must exist for cPanel/shared hosting');
        $this->assertTrue(file_exists($publicHtaccess), 'Public .htaccess file must exist for Apache mod_rewrite');

        $rootContent = file_get_contents($rootHtaccess);
        $this->assertTrue(str_contains($rootContent, 'RewriteRule'), 'Root .htaccess must contain rewrite rules');
    }

    public function testDemoModeMiddlewareBlocksMutations(): void
    {
        $settingsMgr = new SettingsSchemaManager();
        $settingsMgr->updateSetting('demo_mode', true);

        $middleware = new DemoModeMiddleware($settingsMgr);

        $getReq = new Psr7Request('GET', route_path('admin.categories.store'));
        $postReq = new Psr7Request('POST', route_path('admin.categories.store'), [], 'json', '1.1', [], [], ['Accept' => 'application/json']);

        $dummyHandler = new class implements \Psr\Http\Server\RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $getRes = $middleware->process($getReq, $dummyHandler);
        $this->assertTrue($getRes->getStatusCode() === 200, 'GET requests must be allowed in demo mode');

        $postRes = $middleware->process($postReq, $dummyHandler);
        $this->assertTrue($postRes->getStatusCode() === 403, 'POST mutations must be blocked with 403 in demo mode');

        
        $settingsMgr->updateSetting('demo_mode', false);
    }

    public function testCustom404PageRendering(): void
    {
        $settingsMgr = new SettingsSchemaManager();
        $settingsMgr->updateSetting('custom_404_title', 'Ã–zel Sayfa BulunamadÄ±');
        $settingsMgr->updateSetting('custom_404_content', 'AradÄ±ÄŸÄ±nÄ±z iÃ§erik kaldÄ±rÄ±lmÄ±ÅŸtÄ±r.');

        $router = new Router();
        \App\Core\FileLoader::load('routes.web', ['router' => $router]);

        $req = new Psr7Request('GET', '/non-existent-route-999');
        $res = $router->handle($req);

        $this->assertTrue($res->getStatusCode() === 404, 'Status code must be 404');
        $body = (string)$res->getBody();
        $this->assertTrue(str_contains($body, 'Ã–zel Sayfa BulunamadÄ±'), '404 response must render custom title');
    }

    public function testSuperAdminGuardOnSettingsStore(): void
    {
        $controller = app(AdminSettingsController::class);

        
        $req = new Psr7Request('POST', route_path('admin.settings.store'), [], 'php://input', '1.1', [], [], [], ['site_name' => 'Hacked Name']);
        $req = $req->withAttribute('user_id', 999);

        $res = $controller->store($req);
        $this->assertTrue($res->getStatusCode() === 403, 'Non-superadmin must get 403 when storing settings');
    }
}
