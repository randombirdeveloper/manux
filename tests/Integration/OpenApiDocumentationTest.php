<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Routing\Export\OpenApiExporter;
use App\Core\Routing\RouteCatalog;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

class OpenApiDocumentationTest extends TestCase
{
    public function testOpenApiYamlFileExistsAndIsValidYaml(): void
    {
        $file = __DIR__ . '/../../docs/openapi.yaml';
        $this->assertTrue(file_exists($file), 'openapi.yaml file must exist');

        $content = file_get_contents($file);
        $registry = \App\Core\FileLoader::load('routes.registry');
        $translator = new Translator('en');
        $exporter = new OpenApiExporter($translator->trans('api.documentation.title', [], 'en'), '3.0.0');
        $expected = $exporter->toYaml(RouteCatalog::fromRegistry($registry));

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
