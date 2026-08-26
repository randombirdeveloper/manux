<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Http\Psr7Request;
use App\Http\Router;
use App\View\TemplateEngine;

class NotFoundPagesTest extends TestCase
{
    public function testPublicNotFoundPageRendersStyledView(): void
    {
        $view = new TemplateEngine();
        $html = $view->render('errors/404', [
            'pageTitle' => __('messages.not_found_404'),
        ], null);

        $this->assertStringContainsString('404', $html, 'Public 404 page must render 404 badge');
        $this->assertStringContainsString('MANUX', $html, 'Public 404 page must render MANUX brand title');
    }

    public function testAdminNotFoundPageRendersDedicatedAdminView(): void
    {
        $view = new TemplateEngine();
        $html = $view->render('admin/errors/404', [
            'pageTitle' => __('admin.login.not_found_title'),
        ], null);

        $this->assertStringContainsString('404', $html, 'Admin 404 page must render 404 badge');
        $this->assertStringContainsString('MANUX', $html, 'Admin 404 page must render MANUX brand title');
        $this->assertNotEmpty($html);
    }

    public function testRouterReturnsAdminNotFoundPageForAdminRoutes(): void
    {
        $router = new Router();
        $request = new Psr7Request('GET', '/admin/non-existent-module');
        $response = $router->handle($request);

        $this->assertEquals(404, $response->getStatusCode(), 'Non-existent admin route must return 404 status');
        $body = (string)$response->getBody();
        $this->assertStringContainsString('MANUX', $body, 'Router 404 must render MANUX brand');
    }
}
