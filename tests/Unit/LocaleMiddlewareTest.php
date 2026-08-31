<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Http\Middlewares\LocaleMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class DummyHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = new Psr7Response();
        $response->getBody()->write('OK:' . $request->getAttribute('locale', 'none'));
        return $response;
    }
}

class LocaleMiddlewareTest extends TestCase
{
    public function testDetectsLocaleFromQueryParam(): void
    {
        $container = Container::getInstance();
        $translator = new Translator('en', 'en');
        $container->instance(Translator::class, $translator);

        $middleware = new LocaleMiddleware();
        $request = new Psr7Request('GET', '/test?lang=tr', [], '', '1.1', [], ['lang' => 'tr']);

        $response = $middleware->process($request, new DummyHandler());

        $this->assertTrue($response->getHeaderLine('Content-Language') === 'tr', 'Content-Language header should be tr');
        $this->assertTrue($translator->getLocale() === 'tr', 'Translator locale should be set to tr');
    }

    public function testDetectsLocaleFromAcceptLanguageHeader(): void
    {
        $container = Container::getInstance();
        $translator = new Translator('en', 'en');
        $container->instance(Translator::class, $translator);

        $middleware = new LocaleMiddleware();
        $request = (new Psr7Request('GET', '/test'))->withHeader('Accept-Language', 'de-DE,de;q=0.9,en;q=0.8');

        $response = $middleware->process($request, new DummyHandler());

        $this->assertTrue($response->getHeaderLine('Content-Language') === 'de', 'Content-Language header should be de');
        $this->assertTrue($translator->getLocale() === 'de', 'Translator locale should be set to de');
    }
}
