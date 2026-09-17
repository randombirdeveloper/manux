<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class TranslationCatalogParityTest extends TestCase
{
    public function testLocaleCatalogsContainTheSameKeys(): void
    {
        $catalogs = [];

        foreach (['en', 'tr', 'de'] as $locale) {
            $catalogs[$locale] = $this->catalogKeys(__DIR__ . '/../../lang/' . $locale);
        }

        self::assertSame($catalogs['en'], $catalogs['tr']);
        self::assertSame($catalogs['en'], $catalogs['de']);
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
