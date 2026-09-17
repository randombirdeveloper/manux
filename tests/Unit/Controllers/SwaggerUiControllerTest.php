<?php

declare(strict_types=1);

namespace Tests\Unit\Controllers;

use PHPUnit\Framework\TestCase;
use App\Http\Controllers\SwaggerUiController;
use App\Http\Psr7Request;

class SwaggerUiControllerTest extends TestCase
{
    public function testSwaggerUiIndexAndSpecResponse(): void
    {
        $controller = new SwaggerUiController();

        $indexReq = new Psr7Request('GET', route_path('docs.index'));
        $indexRes = $controller->index($indexReq);

        $this->assertEquals(200, $indexRes->getStatusCode());
        $this->assertStringContainsString('text/html', $indexRes->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('swagger-ui', (string)$indexRes->getBody());

        $specReq = new Psr7Request('GET', route_path('docs.spec'));
        $specRes = $controller->spec($specReq);

        $this->assertEquals(200, $specRes->getStatusCode());
        $this->assertStringContainsString('text/yaml', $specRes->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('openapi: 3.0.3', (string)$specRes->getBody());
    }
}
