<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Http\Controllers\Api\V1\MaintenanceApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class MaintenanceApiControllerTest extends TestCase
{
    private SettingsSchemaManager $settings;
    private MaintenanceApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = new SettingsSchemaManager();
        $manager = new DefaultMaintenanceManager(null, $this->settings);
        $this->controller = new MaintenanceApiController($manager);
    }

    public function testStatusEndpointReturnsPublicData(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_title', 'Scheduled Upgrade');
        $this->settings->updateSetting('maintenance_message', 'Updating database');
        $this->settings->updateSetting('maintenance_start_at', '2026-09-20T10:00:00Z');
        $this->settings->updateSetting('maintenance_estimated_end_at', '2026-09-20T14:00:00Z');
        $this->settings->updateSetting('maintenance_allowed_ips', '127.0.0.1, 10.0.0.1');

        $request = new Psr7Request('GET', '/api/v1/maintenance/status');
        $response = $this->controller->status($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);

        self::assertIsArray($body);
        $data = $body['data'] ?? $body;
        self::assertSame('active', $data['status']);
        self::assertSame('Scheduled Upgrade', $data['title']);
        self::assertSame('Updating database', $data['message']);
        self::assertSame('2026-09-20T10:00:00Z', $data['start_at']);
        self::assertSame('2026-09-20T14:00:00Z', $data['estimated_end_at']);
        self::assertArrayHasKey('server_time', $data);
        self::assertArrayNotHasKey('allowed_ips', $data);
        self::assertArrayNotHasKey('overlay_opacity', $data);
    }
}
