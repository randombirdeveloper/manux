<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\AuthController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class WebAuthControllerTest extends TestCase
{
    public function testLoginFormRendering(): void
    {
        $controller = app(AuthController::class);
        $request = new Psr7Request('GET', route_path('login'));
        $response = $controller->loginForm($request);

        $this->assertTrue($response->getStatusCode() === 200);
        $body = (string)$response->getBody();
        $this->assertTrue(str_contains($body, '<form'));
        $this->assertStringContainsString('name="email"', $body);
        $this->assertStringContainsString('name="password"', $body);
    }
}
