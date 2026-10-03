<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class TranslationCatalogParityTest extends TestCase
{
    public function testCoreLocaleCatalogsContainTheSameKeys(): void
    {
        $this->assertLocalesMatch(__DIR__ . '/../../lang');
    }

    public function testModuleLocaleCatalogsContainTheSameKeys(): void
    {
        $dirs = glob(__DIR__ . '/../../app/Modules/*/Resources/lang') ?: [];
        foreach ($dirs as $dir) {
            $this->assertLocalesMatch($dir);
        }
    }

    public function testPluginLocaleCatalogsContainTheSameKeys(): void
    {
        $dirs = glob(__DIR__ . '/../../app/Plugins/*/Resources/lang') ?: [];
        foreach ($dirs as $dir) {
            $this->assertLocalesMatch($dir);
        }
    }

    private function assertLocalesMatch(string $baseDir): void
    {
        $catalogs = [];
        foreach (['en', 'tr', 'de'] as $locale) {
            $catalogs[$locale] = $this->catalogKeys($baseDir . '/' . $locale);
        }

        self::assertSame($catalogs['en'], $catalogs['tr'], "TR mismatch in {$baseDir}");
        self::assertSame($catalogs['en'], $catalogs['de'], "DE mismatch in {$baseDir}");
    }

    private function catalogKeys(string $directory): array
    {
        $keys = [];
        $files = glob($directory . '/*.php') ?: [];

        foreach ($files as $file) {
            $group = pathinfo($file, PATHINFO_FILENAME);
            $values = \App\Core\FileLoader::load($file);
            $this->flatten($values, $group, $keys);
        }

        sort($keys);
        return $keys;
    }

    private function flatten(array $values, string $prefix, array &$keys): void
    {
        foreach ($values as $key => $value) {
            $path = $prefix . '.' . $key;
            if (is_array($value)) {
                $this->flatten($value, $path, $keys);
                continue;
            }

            $keys[] = $path;
        }
    }
}
