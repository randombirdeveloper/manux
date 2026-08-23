<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Http\Psr7Response;

class Psr7ResponseTest extends TestCase
{
    public function testDefaultStatusCodeAndBody(): void
    {
        $response = new Psr7Response();

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('OK', $response->getReasonPhrase());
    }

    public function testStatusMutation(): void
    {
        $response = (new Psr7Response())->withStatus(404, 'Not Found');

        $this->assertEquals(404, $response->getStatusCode());
        $this->assertEquals('Not Found', $response->getReasonPhrase());
    }

    public function testBodyStreamWritingAndReading(): void
    {
        $response = new Psr7Response();
        $response->getBody()->write("Hello World");

        $this->assertEquals("Hello World", (string)$response->getBody());
        $this->assertEquals(11, $response->getBody()->getSize());
    }

    public function testHeaderHandling(): void
    {
        $response = (new Psr7Response())->withHeader('X-Frame-Options', 'DENY');

        $this->assertTrue($response->hasHeader('X-Frame-Options'));
        $this->assertEquals(['DENY'], $response->getHeader('X-Frame-Options'));
    }
}
