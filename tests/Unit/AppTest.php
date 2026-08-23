<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\App;
use App\Core\Container;
use App\Http\Psr7Request;
use App\I18n\Translator;

class AppTest extends TestCase
{
    public function testAppInitializationAndContainerAccess(): void
    {
        $container = new Container();
        $app = new App($container);

        $this->assertSame($container, $app->getContainer());
        $this->assertInstanceOf(Translator::class, $app->getTranslator());
    }

    public function testAppHandlesRequestAndReturnsLocalizedResponseInEnglish(): void
    {
        $container = new Container();
        $translator = new Translator('en', 'en', __DIR__ . '/../../lang');
        $app = new App($container, $translator);

        $request = new Psr7Request();
        $response = $app->handle($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Enterprise Forum Framework Active', (string)$response->getBody());
    }

    public function testAppHandlesRequestAndReturnsLocalizedResponseInTurkish(): void
    {
        $container = new Container();
        $translator = new Translator('tr', 'en', __DIR__ . '/../../lang');
        $app = new App($container, $translator);

        $request = new Psr7Request();
        $response = $app->handle($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Kurumsal Forum Framework Aktif', (string)$response->getBody());
    }
}
