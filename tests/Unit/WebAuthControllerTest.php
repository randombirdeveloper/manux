<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Web\Auth\LoginWebController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class WebAuthControllerTest extends TestCase
{
    public function testLoginFormRendering(): void
    {
        $controller = new LoginWebController(
            new \App\I18n\Translator(),
            new \App\View\TemplateEngine(),
            new \App\Cqrs\CommandBus(),
            $this->createMock(\App\Application\Contracts\SessionAuthenticatorInterface::class),
            new \App\Application\Auth\AuthenticationFlowService(),
            new \App\Application\Auth\RememberLoginService()
        );
        $request = new Psr7Request('GET', route_path('login'));
        $response = $controller->showLogin($request);

        $this->assertTrue($response->getStatusCode() === 200);
        $body = (string)$response->getBody();
        $this->assertTrue(str_contains($body, '<form'));
        $this->assertStringContainsString('name="email"', $body);
        $this->assertStringContainsString('name="password"', $body);
    }
}
