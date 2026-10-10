<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\SnapshotCacheService;
use PHPUnit\Framework\TestCase;

final class SnapshotCacheServiceTest extends TestCase
{
    private string $tempDir;
    private string $cacheFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/snapshot_cache_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0777, true);
        $this->cacheFile = $this->tempDir . '/snapshot.php';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->cacheFile)) {
            @unlink($this->cacheFile);
        }
        if (is_dir($this->tempDir)) {
            @rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    public function testSaveAndLoadSnapshot(): void
    {
        $service = new SnapshotCacheService($this->cacheFile, new ManifestHydrator());
        $manifest = new ExtensionManifest(
            id: 'test_module',
            type: 'module',
            version: '1.0.0',
            name: 'Test Module',
            basePath: $this->tempDir
        );

        $snapshot = new ExtensionRuntimeSnapshot(
            revision: 5,
            activeIds: ['test_module'],
            manifests: [$manifest],
            timestamp: time(),
            fingerprint: 'fp-1234',
            scope: ExtensionScope::global()
        );

        $saved = $service->saveSnapshot($snapshot, 'cat-fp', '2.0.0');
        self::assertTrue($saved);
        self::assertFileExists($this->cacheFile);

        self::assertTrue($service->hasValidCache(5, 'cat-fp', 'global', '2.0.0'));
        self::assertFalse($service->hasValidCache(4, 'cat-fp', 'global', '2.0.0'));

        $loaded = $service->getCachedSnapshot();
        self::assertNotNull($loaded);
        self::assertSame(5, $loaded->getRevision());
        self::assertSame(['test_module'], $loaded->getActiveIds());

        $cleared = $service->clearCache();
        self::assertTrue($cleared);
        self::assertFileDoesNotExist($this->cacheFile);
    }

    public function testGracefulFailureWhenDirectoryIsUnwritable(): void
    {
        $unwritableFile = '/proc/sys/fs/nonexistent_dir_should_fail/snapshot.php';
        $service = new SnapshotCacheService($unwritableFile, new ManifestHydrator());

        $snapshot = new ExtensionRuntimeSnapshot(
            revision: 1,
            activeIds: [],
            manifests: [],
            timestamp: time(),
            fingerprint: 'fp-err',
            scope: ExtensionScope::global()
        );

        $result = $service->saveSnapshot($snapshot, '', '');
        self::assertFalse($result);
    }
}
