<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\PageBuilderApiController;
use App\Http\Controllers\Api\V1\ThemeCustomizerApiController;
use App\Http\Psr7Request;
use App\View\Components\ComponentRegistry;
use App\View\Components\HeroComponent;
use App\View\PageBuilder\LayoutManager;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class PageBuilderApiTest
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
        $request = new Psr7Request('GET', '/api/v1/builder/components');
        $response = $controller->components($request);

        assert($response->getStatusCode() === 200);
        $body = json_decode((string)$response->getBody(), true);
        assert($body['status'] === 'success');
        assert(!empty($body['data']));
    }

    public function testSaveAndShowLayoutApi(): void
    {
        $layoutManager = new LayoutManager($this->connection);
        $controller = new PageBuilderApiController($layoutManager);

        $payload = [
            'name' => 'Custom Page',
            'slug' => 'custom-page',
            'layout_data' => ['sections' => []],
        ];

        $request = new Psr7Request('POST', '/api/v1/builder/layouts', [], [], json_encode($payload));
        $saveResponse = $controller->saveLayout($request);
        assert($saveResponse->getStatusCode() === 200);

        $showRequest = (new Psr7Request('GET', '/api/v1/builder/layouts/custom-page'))->withAttribute('slug', 'custom-page');
        $showResponse = $controller->showLayout($showRequest);
        assert($showResponse->getStatusCode() === 200);
        $body = json_decode((string)$showResponse->getBody(), true);
        assert($body['data']['name'] === 'Custom Page');
    }

    public function testThemeCustomizerApiEndpoints(): void
    {
        $customizer = new ThemeCustomizer($this->connection);
        $themeManager = new ThemeManager('default');
        $controller = new ThemeCustomizerApiController($customizer, $themeManager);

        $request = new Psr7Request('GET', '/api/v1/theme/available');
        $response = $controller->availableThemes($request);
        assert($response->getStatusCode() === 200);

        $savePayload = [
            'theme' => 'default',
            'customizations' => [
                'colors' => ['primary' => '#123456'],
            ],
        ];
        $saveReq = new Psr7Request('POST', '/api/v1/theme/customize', [], [], json_encode($savePayload));
        $saveResp = $controller->saveCustomizations($saveReq);
        assert($saveResp->getStatusCode() === 200);

        $getReq = (new Psr7Request('GET', '/api/v1/theme/customize'))->withAttribute('theme', 'default');
        $getResp = $controller->getCustomizations($getReq);
        $getJson = json_decode((string)$getResp->getBody(), true);
        assert(str_contains($getJson['data']['css'], '--color-primary: #123456;'));
    }
}
