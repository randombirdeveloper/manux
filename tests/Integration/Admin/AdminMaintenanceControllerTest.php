<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Http\Controllers\Admin\AdminMaintenanceController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class AdminMaintenanceControllerTest extends TestCase
{
    private SettingsSchemaManager $settings;
    private DefaultMaintenanceManager $manager;
    private AdminMaintenanceController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = new SettingsSchemaManager();
        $this->manager = new DefaultMaintenanceManager(null, $this->settings);
        $translator = new Translator();
        $responder = new AdminResponder(new TemplateEngine(), $translator);
        $this->controller = new AdminMaintenanceController($this->manager, $responder, $translator);
    }

    public function testIndexReturnsConfigData(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_title', 'Core Upgrades');

        $request = (new Psr7Request('GET', '/admin/maintenance'))->withHeader('Accept', 'application/json');
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertIsArray($data);
        self::assertTrue($data['config']['mode']);
        self::assertSame('Core Upgrades', $data['config']['title']);
        self::assertIsArray($data['posters']);
    }

    public function testToggleMaintenanceUpdatesConfig(): void
    {
        $request = (new Psr7Request('POST', '/admin/maintenance/toggle'))
            ->withParsedBody([
                'maintenance_mode' => '1',
                'maintenance_title' => 'System Maintenance',
                'maintenance_message' => 'Performing planned security updates.',
                'maintenance_allowed_ips' => '127.0.0.1, 10.0.0.1',
                'maintenance_start_at' => '2026-09-20T12:00',
                'maintenance_estimated_end_at' => '2026-09-20T16:00',
                'maintenance_overlay_opacity' => '0.85',
                'maintenance_animation_speed' => 'fast',
                'maintenance_sakura_enabled' => '1',
            ]);

        $response = $this->controller->toggleMaintenance($request);
        self::assertSame(302, $response->getStatusCode());

        $config = $this->manager->getMaintenanceConfig();
        self::assertTrue($config['mode']);
        self::assertSame('System Maintenance', $config['title']);
        self::assertSame('Performing planned security updates.', $config['message']);
        self::assertSame('127.0.0.1, 10.0.0.1', $config['allowed_ips']);
        self::assertSame(0.85, $config['overlay_opacity']);
        self::assertSame('fast', $config['animation_speed']);
        self::assertTrue($config['sakura_enabled']);
    }

    public function testToggleMaintenanceRejectsInvalidDateRange(): void
    {
        $request = (new Psr7Request('POST', '/admin/maintenance/toggle'))
            ->withParsedBody([
                'maintenance_mode' => '1',
                'maintenance_start_at' => '2026-09-20T16:00',
                'maintenance_estimated_end_at' => '2026-09-20T12:00',
            ]);

        $response = $this->controller->toggleMaintenance($request);
        self::assertSame(302, $response->getStatusCode());
    }

    public function testClearCacheAndOptimize(): void
    {
        $request = new Psr7Request('POST', '/admin/maintenance/cache');
        $response = $this->controller->clearCache($request);
        self::assertSame(302, $response->getStatusCode());

        $requestOpt = new Psr7Request('POST', '/admin/maintenance/optimize');
        $responseOpt = $this->controller->optimizeDb($requestOpt);
        self::assertSame(302, $responseOpt->getStatusCode());
    }

    public function testPruneData(): void
    {
        $request = (new Psr7Request('POST', '/admin/maintenance/prune'))
            ->withParsedBody(['type' => 'failed_jobs']);
        $response = $this->controller->pruneData($request);
        self::assertSame(302, $response->getStatusCode());
    }

    public function testResetPosters(): void
    {
        $request = new Psr7Request('POST', '/admin/maintenance/poster/reset');
        $response = $this->controller->resetPosters($request);
        self::assertSame(302, $response->getStatusCode());
    }

    protected function tearDown(): void
    {
        $this->settings->updateSetting('maintenance_mode', '0');
        $this->settings->updateSetting('maintenance_start_at', '');
        $this->settings->updateSetting('maintenance_estimated_end_at', '');
        $this->settings->updateSetting('maintenance_allowed_ips', '');
        SettingsSchemaManager::$dbCache = null;
        parent::tearDown();
    }
}
