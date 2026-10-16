<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\Extension\ExtensionSecurityPolicy;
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

    #[\PHPUnit\Framework\Attributes\RequiresPhpExtension('zip')]
    public function testInstallerRejectsZipSlipEntries(): void
    {
        $zipPath = $this->workspace . DIRECTORY_SEPARATOR . 'malicious.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('extension.json', (string)json_encode($this->manifest('secure_theme', 'Secure Theme', '1.0.0')));
        $zip->addFromString('../escape.txt', 'escape');
        $zip->close();

        $themesPath = $this->workspace . DIRECTORY_SEPARATOR . 'themes';
        $result = (new ThemePackageInstaller($themesPath, new ExtensionSecurityPolicy(true)))->installFromZip($zipPath);

        self::assertFalse($result['success']);
        self::assertFileDoesNotExist($this->workspace . DIRECTORY_SEPARATOR . 'escape.txt');
        self::assertDirectoryDoesNotExist($themesPath . DIRECTORY_SEPARATOR . 'secure-theme');
    }

    #[\PHPUnit\Framework\Attributes\RequiresPhpExtension('zip')]
    public function testInstallerExtractsValidatedFilesWithinThemeDirectory(): void
    {
        $zipPath = $this->workspace . DIRECTORY_SEPARATOR . 'valid.zip';
        $zip = new ZipArchive();
        self::assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('extension.json', (string)json_encode($this->manifest('validated_theme', 'Validated Theme', '1.2.3')));
        $zip->addFromString('assets/style.css', '.theme{}');
        $zip->addFromString('tokens.json', '{}');
        $zip->close();

        $themesPath = $this->workspace . DIRECTORY_SEPARATOR . 'themes';
        $result = (new ThemePackageInstaller($themesPath, new ExtensionSecurityPolicy(true)))->installFromZip($zipPath);

        self::assertTrue($result['success']);
        self::assertFileExists($themesPath . DIRECTORY_SEPARATOR . 'validated-theme' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'style.css');
    }

    private function manifest(string $id, string $name, string $version): array
    {
        return [
            'id' => 'theme_' . $id,
            'name' => $name,
            'type' => 'theme',
            'version' => $version,
            'contractVersion' => '4.0',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => ['theme_default'], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => ['commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [], 'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => []],
            'capabilities' => [],
            'theme' => [
                'apiVersion' => '5.0',
                'slug' => str_replace('_', '-', $id),
                'parent' => 'theme_default',
                'engine' => 'twig',
                'templates' => 'templates',
                'assets' => 'assets',
                'tokens' => 'tokens.json',
                'supports' => [],
                'regions' => [],
                'defaults' => [],
            ],
        ];
    }
}
