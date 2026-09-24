<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Theme\AdminLoginAppearanceService;
use App\Http\Controllers\Admin\AdminLoginAppearanceController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Infrastructure\Services\AdminLoginPosterStorage;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class AdminLoginAppearanceControllerTest extends TestCase
{
    private AdminLoginAppearanceController $controller;
    private AdminLoginAppearanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $settings = new SettingsSchemaManager();
        $posterStorage = new AdminLoginPosterStorage();
        $this->service = new AdminLoginAppearanceService($settings, $posterStorage);
        $responder = new AdminResponder();
        $translator = new Translator();

        $this->controller = new AdminLoginAppearanceController(
            $this->service,
            $responder,
            $translator
        );
    }

    public function testIndexReturnsHtmlResponse(): void
    {
        $request = new Psr7Request('GET', '/admin/themes/login-appearance');
        $response = $this->controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('login-appearance-form', $body);
        $this->assertStringContainsString('login-preview-iframe', $body);
    }

    public function testUpdateSavesConfigAndReturnsJsonResponse(): void
    {
        $payload = [
            'theme_mode' => 'ocean',
            'theme_accent' => 'cyan',
            'card_width' => 464,
            'card_surface' => 'opaque',
            'card_corners' => 'soft',
            'background_type' => 'auto',
            'overlay_opacity' => 85,
            'animation_speed' => 'fast',
            'sakura_enabled' => true,
        ];

        $request = (new Psr7Request('POST', '/admin/themes/login-appearance'))
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->withParsedBody($payload);

        $response = $this->controller->update($request);
        $this->assertSame(200, $response->getStatusCode());

        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame('ocean', $data['config']['theme_mode']);
        $this->assertSame('cyan', $data['config']['theme_accent']);
        $this->assertSame('auto', $data['config']['background_type']);
        $this->assertTrue($data['config']['sakura_enabled']);
    }

    public function testResetRestoresDefaultConfig(): void
    {
        $request = (new Psr7Request('POST', '/admin/themes/login-appearance/reset'))
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Requested-With', 'XMLHttpRequest');

        $response = $this->controller->reset($request);
        $this->assertSame(200, $response->getStatusCode());

        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame('dark', $data['config']['theme_mode']);
        $this->assertSame('crimson', $data['config']['theme_accent']);
    }

    public function testPreviewRendersLoginView(): void
    {
        $request = new Psr7Request('GET', '/admin/themes/login-appearance/preview');
        $response = $this->controller->preview($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('admin-login', $body);
    }
}
