<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\View\Theme\ThemePackageInstaller;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class ThemePackageInstallerSecurityTest extends TestCase
{
    private string $workspace;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'theme-installer-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->workspace, 0755, true));
    }

    protected function tearDown(): void
    {
        $resolved = realpath($this->workspace);
        if ($resolved === false || !str_starts_with($resolved, realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR . 'theme-installer-')) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($resolved, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($resolved);
    }

    public function testInstallerRejectsZipSlipEntries(): void
    {
        if (!class_exists(ZipArchive::class)) {
            $this->markTestSkipped();
        }

        $zipPath = $this->workspace . DIRECTORY_SEPARATOR . 'malicious.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('theme.json', (string)json_encode(['name' => 'Secure Theme', 'version' => '1.0.0']));
        $zip->addFromString('../escape.txt', 'escape');
        $zip->close();

        $themesPath = $this->workspace . DIRECTORY_SEPARATOR . 'themes';
        $result = (new ThemePackageInstaller($themesPath))->installFromZip($zipPath);

        self::assertFalse($result['success']);
        self::assertFileDoesNotExist($this->workspace . DIRECTORY_SEPARATOR . 'escape.txt');
        self::assertDirectoryDoesNotExist($themesPath . DIRECTORY_SEPARATOR . 'secure-theme');
    }

    public function testInstallerExtractsValidatedFilesWithinThemeDirectory(): void
    {
        if (!class_exists(ZipArchive::class)) {
            $this->markTestSkipped();
        }

        $zipPath = $this->workspace . DIRECTORY_SEPARATOR . 'valid.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('theme.json', (string)json_encode(['name' => 'Validated Theme', 'version' => '1.2.3']));
        $zip->addFromString('assets/style.css', '.theme{}');
        $zip->close();

        $themesPath = $this->workspace . DIRECTORY_SEPARATOR . 'themes';
        $result = (new ThemePackageInstaller($themesPath))->installFromZip($zipPath);

        self::assertTrue($result['success']);
        self::assertFileExists($themesPath . DIRECTORY_SEPARATOR . 'validated-theme' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'style.css');
    }
}
