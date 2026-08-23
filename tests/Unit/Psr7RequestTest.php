<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Http\Psr7Request;

class Psr7RequestTest extends TestCase
{
    public function testFromGlobalsAndMethodAccessors(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET = ['page' => '1'];
        $_POST = ['title' => 'Test Thread'];

        $request = Psr7Request::fromGlobals();

        $this->assertEquals('POST', $request->getMethod());
        $this->assertEquals(['page' => '1'], $request->getQueryParams());
        $this->assertEquals(['title' => 'Test Thread'], $request->getParsedBody());
    }

    public function testImmutableMethodAndQueryMutators(): void
    {
        $request = new Psr7Request();
        $modified = $request->withMethod('PUT')->withQueryParams(['search' => 'php']);

        $this->assertEquals('PUT', $modified->getMethod());
        $this->assertEquals(['search' => 'php'], $modified->getQueryParams());
    }

    public function testHeaderManagement(): void
    {
        $request = new Psr7Request();
        $requestWithHeader = $request->withHeader('Content-Type', 'application/json');

        $this->assertTrue($requestWithHeader->hasHeader('Content-Type'));
        $this->assertEquals(['application/json'], $requestWithHeader->getHeader('Content-Type'));
        $this->assertEquals('application/json', $requestWithHeader->getHeaderLine('Content-Type'));
    }
}
