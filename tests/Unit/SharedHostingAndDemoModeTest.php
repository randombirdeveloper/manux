<?php

declare(strict_types=1);

namespace Tests\Unit;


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

        assert(file_exists($rootHtaccess), 'Root .htaccess file must exist for cPanel/shared hosting');
        assert(file_exists($publicHtaccess), 'Public .htaccess file must exist for Apache mod_rewrite');

        $rootContent = file_get_contents($rootHtaccess);
        assert(str_contains($rootContent, 'RewriteRule'), 'Root .htaccess must contain rewrite rules');
    }

    public function testDemoModeMiddlewareBlocksMutations(): void
    {
        $settingsMgr = new SettingsSchemaManager();
        $settingsMgr->updateSetting('demo_mode', true);

        $middleware = new DemoModeMiddleware($settingsMgr);

        $getReq = new Psr7Request('GET', '/admin/categories');
        $postReq = new Psr7Request('POST', '/admin/categories', [], 'json', '1.1', [], [], ['Accept' => 'application/json']);

        $dummyHandler = new class implements \Psr\Http\Server\RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $getRes = $middleware->process($getReq, $dummyHandler);
        assert($getRes->getStatusCode() === 200, 'GET requests must be allowed in demo mode');

        $postRes = $middleware->process($postReq, $dummyHandler);
        assert($postRes->getStatusCode() === 403, 'POST mutations must be blocked with 403 in demo mode');

        // Reset demo mode
        $settingsMgr->updateSetting('demo_mode', false);
    }

    public function testCustom404PageRendering(): void
    {
        $settingsMgr = new SettingsSchemaManager();
        $settingsMgr->updateSetting('custom_404_title', 'Özel Sayfa Bulunamadı');
        $settingsMgr->updateSetting('custom_404_content', 'Aradığınız içerik kaldırılmıştır.');

        $router = new Router();
        require __DIR__ . '/../../routes/web.php';

        $req = new Psr7Request('GET', '/non-existent-route-999');
        $res = $router->handle($req);

        assert($res->getStatusCode() === 404, 'Status code must be 404');
        $body = (string)$res->getBody();
        assert(str_contains($body, 'Özel Sayfa Bulunamadı'), '404 response must render custom title');
    }

    public function testSuperAdminGuardOnSettingsStore(): void
    {
        $controller = new AdminSettingsController();

        // Non-superadmin user (ID 999)
        $req = new Psr7Request('POST', '/admin/settings', [], 'php://input', '1.1', [], [], [], ['site_name' => 'Hacked Name']);
        $req = $req->withAttribute('user_id', 999);

        $res = $controller->store($req);
        assert($res->getStatusCode() === 403, 'Non-superadmin must get 403 when storing settings');
    }
}
