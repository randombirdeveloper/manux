<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Console\Kernel;
use App\Core\Container;
use App\Http\Controllers\Api\V1\ApiController;
use App\I18n\Translator;

class DummyApiController extends ApiController
{
    public function renderSuccess(): string
    {
        $response = $this->jsonResponse(['item' => 'test']);
        return $response->getHeaderLine('Content-Language');
    }

    public function renderError(): array
    {
        $response = $this->jsonError('messages.error.not_found', 404, [], [], []);
        return [
            'body' => (string)$response->getBody(),
            'lang' => $response->getHeaderLine('Content-Language'),
        ];
    }
}

class LocalizedApiAndCliTest extends TestCase
{
    public function testLocalizedApiResponseHeadersAndMessage(): void
    {
        $container = Container::getInstance();
        $translator = new Translator('tr', 'en');
        $container->instance(Translator::class, $translator);

        $controller = new DummyApiController();

        $this->assertTrue($controller->renderSuccess() === 'tr', 'API Response should carry Content-Language header tr');

        $errorResult = $controller->renderError();
        $this->assertTrue($errorResult['lang'] === 'tr', 'API Error response header should be tr');
        $this->assertTrue(str_contains($errorResult['body'], 'Kaynak bulunamadı'), 'API Error response body should be localized in Turkish');
    }

    public function testCliKernelHandlesLangFlagInGerman(): void
    {
        $translator = new Translator('en', 'en');
        $kernel = new Kernel(null, $translator);

        ob_start();
        $kernel->handle(['bin/console', '--lang=de', 'help']);
        $output = ob_get_clean();

        $this->assertTrue(str_contains($output, 'Befehl ausgeführt'), "Expected German CLI output 'Befehl ausgeführt', got: $output");
    }
}
