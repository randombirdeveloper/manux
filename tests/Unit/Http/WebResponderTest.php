<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Responders\WebResponder;
use App\I18n\Translator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class WebResponderTest extends TestCase
{
    public function testRendersHtmlResponse(): void
    {
        $engine = $this->createMock(TemplateEngine::class);
        $engine->method('render')->willReturn('<html><body>Content</body></html>');

        $responder = new WebResponder($engine, new Translator());
        $response = $responder->html('forum/index', ['title' => 'Home']);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/html; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('page', $response->getHeaderLine('X-View-Kind'));
        self::assertSame('<html><body>Content</body></html>', (string)$response->getBody());
    }

    public function testRendersFragmentResponse(): void
    {
        $engine = $this->createMock(TemplateEngine::class);
        $engine->method('render')->with('forum/partial', ['id' => 1], null)->willReturn('<div>Partial</div>');

        $responder = new WebResponder($engine, new Translator());
        $response = $responder->fragment('forum/partial', ['id' => 1]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/html; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('fragment', $response->getHeaderLine('X-View-Kind'));
        self::assertSame('<div>Partial</div>', (string)$response->getBody());
    }

    public function testRendersJsonResponse(): void
    {
        $responder = new WebResponder(new TemplateEngine(), new Translator());
        $response = $responder->json(['status' => 'success', 'code' => 200]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('"status":"success"', (string)$response->getBody());
    }

    public function testRedirectsCorrectly(): void
    {
        $responder = new WebResponder(new TemplateEngine(), new Translator());
        $response = $responder->redirect('/threads/1');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/threads/1', $response->getHeaderLine('Location'));
    }
}
