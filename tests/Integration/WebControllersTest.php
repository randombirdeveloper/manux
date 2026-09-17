<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Http\Controllers\Web\AdminBuilderWebController;
use App\Http\Controllers\Web\ForumController;
use App\Http\Psr7Request;
use App\View\Components\ComponentRegistry;
use App\View\Components\HeroComponent;

class WebControllersTest extends TestCase
{
    private Connection $connection;

    public function setUp(): void
    {
        $this->connection = new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $registry = ComponentRegistry::getInstance();
        $registry->register(new HeroComponent());
    }

    public function testForumIndexControllerResponse(): void
    {
        $controller = new ForumController();
        $request = new Psr7Request('GET', '/');
        $response = $controller->index($request);

        $this->assertTrue($response->getStatusCode() === 200);
        $html = (string)$response->getBody();
        $this->assertTrue(str_contains($html, 'navbar'));
    }

    public function testAdminDashboardAndBuilderController(): void
    {
        $controller = new AdminBuilderWebController();

        $dashReq = new Psr7Request('GET', route_path('admin.dashboard'));
        $dashResp = $controller->dashboard($dashReq);
        $this->assertTrue($dashResp->getStatusCode() === 200);

        $buildReq = (new Psr7Request('GET', route_path('admin.builder', ['slug' => 'home'])))->withAttribute('slug', 'home');
        $buildResp = $controller->builder($buildReq);
        $this->assertTrue($buildResp->getStatusCode() === 200);

        $custReq = new Psr7Request('GET', route_path('admin.themes.customize'));
        $custResp = $controller->customizer($custReq);
        $this->assertTrue($custResp->getStatusCode() === 200);
    }
}
