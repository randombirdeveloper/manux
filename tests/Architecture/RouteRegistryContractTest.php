<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class RouteRegistryContractTest extends TestCase
{
    public function testNamesCallbacksMethodsAndReverseRoutingAreCanonical(): void
    {
        $registry = \App\Core\FileLoader::load('routes.registry');
        $allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

        foreach ($registry as $name => $definition) {
            self::assertSame($name, $definition['name']);
            self::assertNotEmpty($definition['methods']);
            self::assertSame([], array_diff($definition['methods'], $allowedMethods));
            self::assertIsArray($definition['callback']);
            self::assertTrue(class_exists($definition['callback'][0]), 'Missing route callback class: ' . $definition['callback'][0] . ' for route ' . $name);
            self::assertTrue(method_exists($definition['callback'][0], $definition['callback'][1]), 'Missing route callback method: ' . $definition['callback'][0] . '::' . $definition['callback'][1]);

            $templateUrl = route($name, [], 'en');
            preg_match_all('/\{([A-Za-z0-9_]+)(?::[^}]+)?\}/', $templateUrl, $matches);
            $params = array_fill_keys($matches[1], 'sample-value');
            $url = route($name, $params, 'en');

            self::assertStringNotContainsString('{', $url);
            self::assertStringNotContainsString('}', $url);
        }
    }

    public function testLocalizedMethodAndPathPairsDoNotCollide(): void
    {
        $registry = \App\Core\FileLoader::load('routes.registry');
        foreach (['en', 'tr', 'de'] as $locale) {
            $seen = [];
            foreach ($registry as $name => $definition) {
                $url = (string)parse_url(route($name, [], $locale), PHP_URL_PATH);
                foreach ($definition['methods'] as $method) {
                    $key = $method . ' ' . $url;
                    self::assertArrayNotHasKey($key, $seen, $locale . ':' . $key);
                    $seen[$key] = $name;
                }
            }
        }
    }

    public function testUnknownNamedRouteFailsExplicitly(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        route('missing.route.contract');
    }
}
