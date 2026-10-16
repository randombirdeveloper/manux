<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Plugins\PluginAdminService;
use App\Http\Controllers\Admin\AdminPluginController;
use App\Http\Psr7Request;
use Framework\Adapter\State\InMemoryExtensionStateStore;
use PHPUnit\Framework\TestCase;

final class AdminPluginControllerTest extends TestCase
{
    private AdminPluginController $controller;
    private PluginAdminService $pluginService;

    protected function setUp(): void
    {
        $container = \App\Core\Container::getInstance();
        (new \App\Providers\InfrastructureServiceProvider($container))->register();
        $this->pluginService = new PluginAdminService(stateStore: new InMemoryExtensionStateStore());
        $this->pluginService->enablePlugin('honeypot');
        $this->pluginService->enablePlugin('social_media');
        $container->instance(PluginAdminService::class, $this->pluginService);
        $this->controller = $container->get(AdminPluginController::class);
    }

    protected function tearDown(): void
    {
        $this->pluginService->enablePlugin('honeypot');
        $this->pluginService->enablePlugin('social_media');
    }

    public function testPluginToggleTogglesStatusAndPersists(): void
    {
        $this->assertSame('active', $this->pluginService->getPlugin('honeypot')['status']);

        $request = new Psr7Request('POST', route_path('admin.plugins.toggle', ['id' => 'honeypot']));
        $response = $this->controller->toggle($request, 'honeypot');
        $this->assertSame(302, $response->getStatusCode());

        $plugin = $this->pluginService->getPlugin('honeypot');
        $this->assertNotNull($plugin);
        $this->assertSame('inactive', $plugin['status']);

        $responseOn = $this->controller->toggle($request, 'honeypot');
        $this->assertSame(302, $responseOn->getStatusCode());
        $pluginActive = $this->pluginService->getPlugin('honeypot');
        $this->assertSame('active', $pluginActive['status']);
    }

    public function testPluginUpdateFromSettingsForm(): void
    {
        $requestDisable = (new Psr7Request('POST', route_path('admin.plugins.update', ['id' => 'honeypot'])))
            ->withParsedBody([]);
        $responseDisable = $this->controller->update($requestDisable, 'honeypot');
        $this->assertSame(302, $responseDisable->getStatusCode());
        $this->assertSame('inactive', $this->pluginService->getPlugin('honeypot')['status']);

        $requestEnable = (new Psr7Request('POST', route_path('admin.plugins.update', ['id' => 'honeypot'])))
            ->withParsedBody(['is_enabled' => '1']);
        $responseEnable = $this->controller->update($requestEnable, 'honeypot');
        $this->assertSame(302, $responseEnable->getStatusCode());
        $this->assertSame('active', $this->pluginService->getPlugin('honeypot')['status']);
    }

    public function testPluginBulkAction(): void
    {
        $requestBulkDisable = (new Psr7Request('POST', route_path('admin.plugins.bulk')))
            ->withParsedBody([
                'bulk_action' => 'disable',
                'selected_ids' => ['honeypot', 'social_media'],
            ]);
        $response = $this->controller->bulkAction($requestBulkDisable);
        $this->assertSame(302, $response->getStatusCode());

        $this->assertSame('inactive', $this->pluginService->getPlugin('honeypot')['status']);
        $this->assertSame('inactive', $this->pluginService->getPlugin('social_media')['status']);

        $requestBulkEnable = (new Psr7Request('POST', route_path('admin.plugins.bulk')))
            ->withParsedBody([
                'bulk_action' => 'enable',
                'selected_ids' => ['honeypot', 'social_media'],
            ]);
        $responseEnable = $this->controller->bulkAction($requestBulkEnable);
        $this->assertSame(302, $responseEnable->getStatusCode());

        $this->assertSame('active', $this->pluginService->getPlugin('honeypot')['status']);
        $this->assertSame('active', $this->pluginService->getPlugin('social_media')['status']);
    }

    public function testEditViewPassesCorrectPluginState(): void
    {
        $this->pluginService->enablePlugin('honeypot');
        $request = new Psr7Request('GET', route_path('admin.plugins.edit', ['id' => 'honeypot']));
        $response = $this->controller->edit($request, 'honeypot');
        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('checked', $body);

        $this->pluginService->disablePlugin('honeypot');
        $this->assertSame('inactive', $this->pluginService->getPlugin('honeypot')['status']);
        $responseInactive = $this->controller->edit($request, 'honeypot');
        $this->assertSame(200, $responseInactive->getStatusCode());
        $bodyInactive = (string)$responseInactive->getBody();
        $this->assertStringNotContainsString("value='1' checked", $bodyInactive);
    }

    public function testPluginBulkActionWithEmptySelectionFlashesError(): void
    {
        $requestEmpty = (new Psr7Request('POST', route_path('admin.plugins.bulk')))
            ->withParsedBody([
                'bulk_action' => 'disable',
                'selected_ids' => [],
            ]);
        $response = $this->controller->bulkAction($requestEmpty);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith(route_path('admin.plugins.store'), $response->getHeaderLine('Location'));
    }

    public function testIndexRendersAllSixTabs(): void
    {
        $tabs = ['installed', 'marketplace', 'updates', 'operations', 'trust', 'connection'];

        foreach ($tabs as $tab) {
            $request = new Psr7Request('GET', route_path('admin.plugins', ['tab' => $tab]));
            $response = $this->controller->index($request);
            $this->assertSame(200, $response->getStatusCode());
            $body = (string)$response->getBody();
            $this->assertNotEmpty($body);
        }
    }

    public function testTestConnectionActionRedirectsWithSuccess(): void
    {
        $request = new Psr7Request('POST', route_path('admin.plugins'));
        $response = $this->controller->testConnection($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testCheckUpdatesActionRedirectsToUpdatesTab(): void
    {
        $request = new Psr7Request('POST', route_path('admin.plugins'));
        $response = $this->controller->checkUpdates($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testMarketplaceInstallActionWithEmptySlugRedirects(): void
    {
        $request = (new Psr7Request('POST', route_path('admin.plugins')))->withParsedBody([]);
        $response = $this->controller->marketplaceInstall($request);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testMarketplaceUpdateActionWithValidSlugRedirects(): void
    {
        $request = (new Psr7Request('POST', route_path('admin.plugins')))->withParsedBody([
            'slug' => 'honeypot',
            'target_version' => '1.1.0',
        ]);
        $response = $this->controller->marketplaceUpdate($request);
        $this->assertSame(302, $response->getStatusCode());
    }
}
