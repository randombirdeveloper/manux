<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class FrontendBundleSizeContractTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = dirname(__DIR__, 2);
    }

    public function testViteConfigurationEnforcesVendorChunkSplitting(): void
    {
        $viteConfigPath = $this->root . '/themes/default/vite.config.mjs';
        self::assertFileExists($viteConfigPath);

        $content = (string)file_get_contents($viteConfigPath);

        self::assertStringContainsString('manualChunks', $content);
        self::assertStringContainsString('vendor-tiptap', $content);
        self::assertStringContainsString('vendor-sortable', $content);
    }

    public function testCoreJavaScriptSourceFilesStayWithinModularityBudgets(): void
    {
        $coreJsDir = $this->root . '/themes/default/assets/js/core';
        self::assertDirectoryExists($coreJsDir);

        $files = glob($coreJsDir . '/*.js');
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $fileSize = filesize($file);
            self::assertLessThanOrEqual(
                60 * 1024,
                $fileSize,
                sprintf('Core JS file %s exceeds the 60KB unbundled modularity budget (%d bytes)', basename($file), $fileSize)
            );
        }
    }

    public function testCompiledManifestIntegrityIfPresent(): void
    {
        $manifestPath = $this->root . '/public/build/.vite/manifest.json';
        if (!file_exists($manifestPath)) {
            $manifestPath = $this->root . '/public/build/manifest.json';
        }

        if (!file_exists($manifestPath)) {
            $this->markTestSkipped('Manifest not yet built in test environment.');
        }

        $manifestContent = (string)file_get_contents($manifestPath);
        $manifest = json_decode($manifestContent, true);

        self::assertIsArray($manifest);
        self::assertNotEmpty($manifest);

        foreach ($manifest as $entryKey => $entryData) {
            self::assertIsArray($entryData);
            self::assertArrayHasKey('file', $entryData);

            $builtFilePath = $this->root . '/public/build/' . $entryData['file'];
            if (file_exists($builtFilePath)) {
                $size = filesize($builtFilePath);
                self::assertLessThanOrEqual(
                    1024 * 1024,
                    $size,
                    sprintf('Built bundle %s exceeds the 1MB max chunk limit (%d bytes)', $entryData['file'], $size)
                );
            }
        }
    }
}
