<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Infrastructure\Documentation\OpenApiGenerator;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
class OpenApiDocumentationTest extends TestCase
{
    public function testOpenApiYamlFileExistsAndIsValidYaml(): void
    {
        $file = __DIR__ . '/../../docs/openapi.yaml';
        $this->assertTrue(file_exists($file), 'openapi.yaml file must exist');

        $content = file_get_contents($file);
        $registry = require __DIR__ . '/../../routes/route_registry.php';
        $expected = (new OpenApiGenerator(new Translator('en')))->generate($registry);

        $this->assertSame($expected, $content);
        $this->assertFileDoesNotExist(__DIR__ . '/../../openapi.yaml');

        foreach ($registry as $route) {
            if (($route['scope'] ?? 'web') !== 'api') {
                continue;
            }

            $this->assertStringContainsString('operationId: ' . $route['name'], $content);
            if (($route['authenticated'] ?? false) === true) {
                $this->assertStringContainsString('BearerAuth: []', $content);
            }
            foreach (array_merge($route['responses']['success'], $route['responses']['errors']) as $status) {
                $this->assertStringContainsString("        '{$status}':", $content);
            }
        }
    }
}
