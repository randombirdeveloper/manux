<?php

declare(strict_types=1);

namespace App\View\Theme;

use InvalidArgumentException;
use ZipArchive;

final class ThemePackageInstaller
{
    private const MAX_FILES = 500;
    private const MAX_FILE_BYTES = 10485760;
    private const MAX_TOTAL_BYTES = 52428800;

    private string $themesPath;

    public function __construct(?string $themesPath = null)
    {
        $this->themesPath = $themesPath ?? __DIR__ . '/../../../themes';
    }

    public function validateManifest(array $manifest): bool
    {
        $name = $manifest['name'] ?? null;
        $version = $manifest['version'] ?? null;
        return is_string($name)
            && preg_match('/^[A-Za-z0-9][A-Za-z0-9 _-]{1,79}$/', $name) === 1
            && is_string($version)
            && preg_match('/^\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?$/', $version) === 1;
    }

    public function installFromZip(string $zipPath): array
    {
        if (!is_file($zipPath) || !class_exists(ZipArchive::class)) {
            return $this->invalidPackage();
        }

        $basePath = $this->prepareBasePath();
        $stagingPath = $basePath . DIRECTORY_SEPARATOR . '.install-' . bin2hex(random_bytes(10));
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return $this->invalidPackage();
        }

        try {
            if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_FILES) {
                throw new InvalidArgumentException(__('theme.invalid_package'));
            }

            $manifestContent = $zip->getFromName('theme.json');
            if (!is_string($manifestContent) || strlen($manifestContent) > 65536) {
                throw new InvalidArgumentException(__('theme.invalid_package'));
            }

            $manifest = json_decode($manifestContent, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($manifest) || !$this->validateManifest($manifest)) {
                throw new InvalidArgumentException(__('theme.invalid_package'));
            }

            $themeSlug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9_-]+/', '-', $manifest['name']), '-'));
            if ($themeSlug === '') {
                throw new InvalidArgumentException(__('theme.invalid_package'));
            }

            $targetPath = $basePath . DIRECTORY_SEPARATOR . $themeSlug;
            if (file_exists($targetPath)) {
                return ['success' => false, 'message' => __('theme.already_installed')];
            }

            if (!mkdir($stagingPath, 0755, true) && !is_dir($stagingPath)) {
                throw new InvalidArgumentException(__('theme.invalid_package'));
            }

            $totalBytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                if (!is_array($stat)) {
                    throw new InvalidArgumentException(__('theme.invalid_package'));
                }

                $entryName = $this->safeEntryName((string)$stat['name']);
                $entryBytes = (int)$stat['size'];
                $totalBytes += $entryBytes;
                if ($entryBytes > self::MAX_FILE_BYTES || $totalBytes > self::MAX_TOTAL_BYTES || $this->isSymbolicLink($zip, $index)) {
                    throw new InvalidArgumentException(__('theme.invalid_package'));
                }

                $destination = $stagingPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $entryName);
                if (str_ends_with($entryName, '/')) {
                    $this->createDirectory($destination);
                    continue;
                }

                $this->validateExtension($entryName);
                $this->createDirectory(dirname($destination));
                $source = $zip->getStream((string)$stat['name']);
                $target = fopen($destination, 'wb');
                if (!is_resource($source) || !is_resource($target)) {
                    if (is_resource($source)) {
                        fclose($source);
                    }
                    if (is_resource($target)) {
                        fclose($target);
                    }
                    throw new InvalidArgumentException(__('theme.invalid_package'));
                }

                $copied = stream_copy_to_stream($source, $target, self::MAX_FILE_BYTES + 1);
                fclose($source);
                fclose($target);
                if ($copied === false || $copied !== $entryBytes) {
                    throw new InvalidArgumentException(__('theme.invalid_package'));
                }
            }

            if (!rename($stagingPath, $targetPath)) {
                throw new InvalidArgumentException(__('theme.invalid_package'));
            }

            return [
                'success' => true,
                'theme_slug' => $themeSlug,
                'message' => __('theme.installed_success', ['theme' => $manifest['name']]),
            ];
        } catch (\Throwable $e) {
            app(\App\Logging\Logger::class)->warning($e->getMessage(), ['action' => 'theme_install']);
            $this->removeStagingPath($stagingPath, $basePath);
            return $this->invalidPackage();
        } finally {
            $zip->close();
        }
    }

    private function prepareBasePath(): string
    {
        if (!is_dir($this->themesPath) && !mkdir($this->themesPath, 0755, true) && !is_dir($this->themesPath)) {
            throw new InvalidArgumentException(__('theme.invalid_package'));
        }

        $basePath = realpath($this->themesPath);
        if ($basePath === false) {
            throw new InvalidArgumentException(__('theme.invalid_package'));
        }

        return $basePath;
    }

    private function safeEntryName(string $name): string
    {
        $normalized = str_replace('\\', '/', $name);
        if ($normalized === '' || str_contains($normalized, "\0") || str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:/', $normalized) === 1) {
            throw new InvalidArgumentException(__('theme.invalid_package'));
        }

        $segments = explode('/', rtrim($normalized, '/'));
        foreach ($segments as $segment) {
            if ($segment === '..' || $segment === '') {
                throw new InvalidArgumentException(__('theme.invalid_package'));
            }
        }

        return $normalized;
    }

    private function validateExtension(string $entryName): void
    {
        $extension = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
        $allowed = ['json', 'html', 'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'woff', 'woff2', 'ttf', 'txt', 'md'];
        if (!in_array($extension, $allowed, true)) {
            throw new InvalidArgumentException(__('theme.invalid_package'));
        }
    }

    private function isSymbolicLink(ZipArchive $zip, int $index): bool
    {
        $operationsSystem = 0;
        $attributes = 0;
        if (!$zip->getExternalAttributesIndex($index, $operationsSystem, $attributes)) {
            return false;
        }

        return $operationsSystem === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000;
    }

    private function createDirectory(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
            throw new InvalidArgumentException(__('theme.invalid_package'));
        }
    }

    private function removeStagingPath(string $stagingPath, string $basePath): void
    {
        if (!is_dir($stagingPath) || !str_starts_with($stagingPath, $basePath . DIRECTORY_SEPARATOR . '.install-')) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($stagingPath, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir() && !$item->isLink()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }
        rmdir($stagingPath);
    }

    private function invalidPackage(): array
    {
        return ['success' => false, 'message' => __('theme.invalid_package')];
    }
}
