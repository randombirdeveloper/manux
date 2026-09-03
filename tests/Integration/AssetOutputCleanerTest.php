<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Assets\AssetOutputCleaner;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class AssetOutputCleanerTest extends TestCase
{
    private string $workspace;
    private string $assetsRoot;
    private string $quarantineRoot;
    private string $manifestPath;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/asset-cleaner-' . bin2hex(random_bytes(8));
        $this->assetsRoot = $this->workspace . '/assets';
        $this->quarantineRoot = $this->workspace . '/quarantine';
        $this->manifestPath = $this->assetsRoot . '/manifest.json';
        mkdir($this->assetsRoot . '/dist/css', 0775, true);
        mkdir($this->assetsRoot . '/dist/js', 0775, true);
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->workspace)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->workspace, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->workspace);
    }

    public function testPreviewOnlyReturnsAllowlistedManifestOrphans(): void
    {
        $active = 'css/admin.111111111111.css';
        $stale = 'js/admin.222222222222.js';
        file_put_contents($this->assetsRoot . '/dist/' . $active, 'active');
        file_put_contents($this->assetsRoot . '/dist/' . $stale, 'stale');
        file_put_contents($this->assetsRoot . '/dist/notes.txt', 'preserve');
        $this->writeManifest(['file' => 'dist/' . $active]);

        $cleaner = new AssetOutputCleaner($this->assetsRoot, $this->quarantineRoot);

        self::assertSame([$stale], $cleaner->preview($this->manifestPath));
        self::assertFileExists($this->assetsRoot . '/dist/notes.txt');
    }

    public function testQuarantineCanBeRestoredWithoutOverwriting(): void
    {
        $stale = 'js/admin.333333333333.js';
        file_put_contents($this->assetsRoot . '/dist/' . $stale, 'stale');
        $this->writeManifest(null);
        $cleaner = new AssetOutputCleaner($this->assetsRoot, $this->quarantineRoot);

        $quarantined = $cleaner->quarantine($this->manifestPath);
        self::assertIsString($quarantined['run_id']);
        self::assertSame([$stale], $quarantined['files']);
        self::assertFileDoesNotExist($this->assetsRoot . '/dist/' . $stale);

        $restored = $cleaner->restore($quarantined['run_id']);
        self::assertSame([$stale], $restored['restored']);
        self::assertSame([], $restored['conflicts']);
        self::assertFileExists($this->assetsRoot . '/dist/' . $stale);
    }

    private function writeManifest(?array $entry): void
    {
        $assets = $entry === null ? [] : ['asset' => $entry];
        file_put_contents(
            $this->manifestPath,
            json_encode(['version' => 1, 'assets' => $assets], JSON_THROW_ON_ERROR)
        );
    }
}
