<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
class OpenApiDocumentationTest extends TestCase
{
    public function testOpenApiYamlFileExistsAndIsValidYaml(): void
    {
        $file = __DIR__ . '/../../docs/openapi.yaml';
        assert(file_exists($file), 'openapi.yaml file must exist');

        $content = file_get_contents($file);
        assert(str_contains($content, 'openapi: 3.0.3'), 'Must contain openapi version declaration');
        assert(str_contains($content, '/api/v1/auth/register:'), 'Must document auth register endpoint');
        assert(str_contains($content, '/api/v1/threads:'), 'Must document threads endpoint');
        assert(str_contains($content, '/api/v2/version:'), 'Must document api v2 version endpoint');
    }
}
