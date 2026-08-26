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
        $controller = new AuthController();
        $request = new Psr7Request('GET', '/login');
        $response = $controller->loginForm($request);

        assert($response->getStatusCode() === 200);
        $body = (string)$response->getBody();
        assert(str_contains($body, '<form'));
        assert(str_contains($body, 'name=\'email\''));
        assert(str_contains($body, 'name=\'password\''));
    }
}
