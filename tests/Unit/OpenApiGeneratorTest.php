<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\OpenApiGenerator;
use PHPUnit\Framework\TestCase;

class OpenApiGeneratorTest extends TestCase
{
    private OpenApiGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new OpenApiGenerator('Test API', '1.0.0');
    }

    public function testSpecArrayStructure(): void
    {
        $spec = $this->generator->generateSpecArray();

        $this->assertEquals('3.0.3', $spec['openapi']);
        $this->assertEquals('Test API', $spec['info']['title']);
        $this->assertEquals('1.0.0', $spec['info']['version']);
        $this->assertArrayHasKey('paths', $spec);
    }

    public function testJsonGeneration(): void
    {
        $json = $this->generator->generateJson();

        $this->assertJson($json);
        $this->assertStringContainsString('3.0.3', $json);
        $this->assertStringContainsString('Test API', $json);
    }
}
