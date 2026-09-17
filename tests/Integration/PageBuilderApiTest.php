<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\PageBuilderApiController;
use App\Http\Controllers\Api\V1\ThemeCustomizerApiController;
use App\Http\Psr7Request;
use App\View\Components\ComponentRegistry;
use App\View\Components\HeroComponent;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class PageBuilderApiTest extends TestCase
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

    public function testPageBuilderComponentsEndpoint(): void
    {
        $controller = new PageBuilderApiController();
        $request = new Psr7Request('GET', route_path('api.v1.get.builder.components'));
        $response = $controller->components($request);

        $this->assertTrue($response->getStatusCode() === 200);
        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['success'] === true);
        $this->assertTrue(!empty($body['data']));
    }

    public function testSaveAndShowLayoutApi(): void
    {
        $layoutManager = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($this->connection));
        $controller = new PageBuilderApiController($layoutManager);

        $payload = [
            'name' => 'Custom Page',
            'slug' => 'custom-page',
            'layout_data' => ['sections' => []],
        ];

        $request = (new Psr7Request('POST', route_path('api.v1.post.builder.layouts'), [], json_encode($payload)))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default');
        $saveResponse = $controller->saveLayout($request);
        $this->assertTrue($saveResponse->getStatusCode() === 200);

        $showRequest = (new Psr7Request('GET', route_path('api.v1.delete.builder.layouts.slug', ['slug' => 'custom-page'])))->withAttribute('slug', 'custom-page');
        $showResponse = $controller->showLayout($showRequest);
        $this->assertTrue($showResponse->getStatusCode() === 200);
        $body = json_decode((string)$showResponse->getBody(), true);
        $this->assertTrue($body['data']['name'] === 'Custom Page');
    }

    public function testThemeCustomizerApiEndpoints(): void
    {
        $customizer = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($this->connection));
        $themeManager = new ThemeManager('default');
        $controller = new ThemeCustomizerApiController($customizer, $themeManager);

        $request = new Psr7Request('GET', route_path('api.v1.get.theme.available'));
        $response = $controller->availableThemes($request);
        $this->assertTrue($response->getStatusCode() === 200);

        $savePayload = [
            'theme' => 'default',
            'customizations' => [
                'colors' => ['primary' => '#123456'],
            ],
        ];
        $saveReq = new Psr7Request('POST', route_path('api.v1.post.theme.customize'), [], json_encode($savePayload));
        $saveResp = $controller->saveCustomizations($saveReq);
        $this->assertTrue($saveResp->getStatusCode() === 200);

        $getReq = (new Psr7Request('GET', route_path('api.v1.post.theme.customize')))->withAttribute('theme', 'default');
        $getResp = $controller->getCustomizations($getReq);
        $getJson = json_decode((string)$getResp->getBody(), true);
        $this->assertTrue(str_contains($getJson['data']['css'], '--color-primary: #123456;'));
    }
}
