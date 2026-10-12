<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Modules\Migration\Infrastructure\Source\ArchiveExtractor;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZipArchive;

final class ArchiveExtractorSecurityTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporaryDirectory = sys_get_temp_dir() . '/archive_extractor_' . bin2hex(random_bytes(6));
        mkdir($this->temporaryDirectory, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->temporaryDirectory);
        parent::tearDown();
    }

    public function testExtractsNestedZipEntryWithinScratchDirectory(): void
    {
        $zipPath = $this->temporaryDirectory . '/valid.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('nested/value.txt', 'safe-content');
        $zip->close();

        $extractor = new ArchiveExtractor($this->temporaryDirectory . '/scratch');
        $targetPath = $extractor->extractArchive($zipPath, 'valid-run');

        self::assertSame('safe-content', file_get_contents($targetPath . '/nested/value.txt'));
    }

    public function testRejectsZipTraversalEntry(): void
    {
        $zipPath = $this->temporaryDirectory . '/traversal.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('../escape.txt', 'unsafe-content');
        $zip->close();

        $extractor = new ArchiveExtractor($this->temporaryDirectory . '/scratch');

        $this->expectException(RuntimeException::class);
        $extractor->extractArchive($zipPath, 'traversal-run');
    }

    private function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
