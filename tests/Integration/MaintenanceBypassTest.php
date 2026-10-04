<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Http\Controllers\Api\V1\MaintenanceApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class MaintenanceBypassTest extends TestCase
{
    private SettingsSchemaManager $settings;
    private MaintenanceApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = new SettingsSchemaManager();
        $manager = new DefaultMaintenanceManager(null, $this->settings);
        $this->controller = new MaintenanceApiController($manager);

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        unset($_SESSION['maintenance_bypass'], $_SESSION['user_id']);
    }

    protected function tearDown(): void
    {
        $this->settings->updateSetting('maintenance_mode', '0');
        $this->settings->updateSetting('maintenance_allowed_ips', '');
        SettingsSchemaManager::$dbCache = null;
        unset($_SESSION['maintenance_bypass'], $_SESSION['user_id']);
        parent::tearDown();
    }

    public function testBypassAllowedForWhitelistedIpWithRememberOption(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_allowed_ips', '192.168.1.50, 10.0.0.1');

        $request = (new Psr7Request('POST', '/api/v1/maintenance/bypass'))
            ->withServerParams(['REMOTE_ADDR' => '192.168.1.50'])
            ->withParsedBody(['remember' => true]);

        $response = $this->controller->bypass($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);
        $data = $body['data'] ?? $body;
        self::assertTrue($data['bypassed']);
        self::assertTrue($data['remember']);
        self::assertSame('/', $data['redirect']);
        self::assertTrue($_SESSION['maintenance_bypass']);

        $cookieHeader = $response->getHeaderLine('Set-Cookie');
        self::assertStringContainsString('maintenance_bypass=always', $cookieHeader);
    }

    public function testBypassAllowedForWhitelistedIpWithoutRemember(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_allowed_ips', '192.168.1.50');

        $request = (new Psr7Request('POST', '/api/v1/maintenance/bypass'))
            ->withServerParams(['REMOTE_ADDR' => '192.168.1.50'])
            ->withParsedBody(['remember' => false]);

        $response = $this->controller->bypass($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $data = $body['data'] ?? $body;
        self::assertTrue($data['bypassed']);
        self::assertFalse($data['remember']);

        $cookieHeader = $response->getHeaderLine('Set-Cookie');
        self::assertStringContainsString('maintenance_bypass=session', $cookieHeader);
    }

    public function testBypassRejectedForNonExemptIp(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_allowed_ips', '192.168.1.50');

        $request = (new Psr7Request('POST', '/api/v1/maintenance/bypass'))
            ->withServerParams(['REMOTE_ADDR' => '8.8.8.8'])
            ->withParsedBody(['remember' => true]);

        $response = $this->controller->bypass($request);

        self::assertSame(403, $response->getStatusCode());
        self::assertArrayNotHasKey('maintenance_bypass', $_SESSION);
    }

    public function testBypassAllowedForAdminUserRegardlessOfIp(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_allowed_ips', '192.168.1.50');

        $_SESSION['user_id'] = 1;

        $request = (new Psr7Request('POST', '/api/v1/maintenance/bypass'))
            ->withServerParams(['REMOTE_ADDR' => '8.8.8.8'])
            ->withParsedBody(['remember' => true]);

        $response = $this->controller->bypass($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $data = $body['data'] ?? $body;
        self::assertTrue($data['bypassed']);
    }
}
