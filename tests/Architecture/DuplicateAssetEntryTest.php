<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class DuplicateAssetEntryTest extends TestCase
{
    public function testAssetManifestHasUniqueAndValidEntries(): void
    {
        $manifestPath = dirname(__DIR__, 2) . '/public/assets/manifest.json';
        self::assertFileExists($manifestPath);

        $json = (string)file_get_contents($manifestPath);
        $manifest = json_decode($json, true);
        self::assertIsArray($manifest);
        self::assertArrayHasKey('assets', $manifest);

        $assets = $manifest['assets'];
        $files = [];

        foreach ($assets as $name => $meta) {
            self::assertArrayHasKey('file', $meta);
            self::assertArrayHasKey('sha256', $meta);
            self::assertArrayHasKey('integrity', $meta);

            $file = $meta['file'];
            self::assertNotContains($file, $files, "Duplicate output file '{$file}' mapped to multiple asset keys.");
            $files[] = $file;
        }
    }

    public function testViteManifestHasValidEntryPoints(): void
    {
        $manifestPath = dirname(__DIR__, 2) . '/public/build/.vite/manifest.json';
        self::assertFileExists($manifestPath);

        $json = (string)file_get_contents($manifestPath);
        $manifest = json_decode($json, true);
        self::assertIsArray($manifest);

        $files = [];
        foreach ($manifest as $key => $entry) {
            if (isset($entry['file'])) {
                $file = $entry['file'];
                self::assertNotContains($file, $files, "Duplicate output file '{$file}' mapped in Vite manifest for '{$key}'.");
                $files[] = $file;
            }
        }
    }
}
