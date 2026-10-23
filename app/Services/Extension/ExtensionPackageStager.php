<?php

declare(strict_types=1);

namespace App\Services\Extension;

use Framework\Engine\ExtensionAutoloader;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

final class ExtensionPackageStager
{
    public function __construct(
        private readonly string $pluginsDir = '',
        private readonly string $stagingDir = '',
        private readonly string $backupsDir = '',
        private readonly string $configDir = '',
        private readonly ?ExtensionZipValidator $zipValidator = null,
        private readonly string $themesDir = ''
    ) {
    }

    public function resolveThemesDir(): string
    {
        if ($this->themesDir !== '') {
            return $this->themesDir;
        }
        $dir = \App\Core\Path::themes();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function resolvePluginsDir(): string
    {
        if ($this->pluginsDir !== '') {
            return $this->pluginsDir;
        }
        $dir = \App\Core\Path::base('extensions/installed');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function resolveStagingDir(): string
    {
        if ($this->stagingDir !== '') {
            return $this->stagingDir;
        }
        $dir = \App\Core\Path::storage('framework/extensions/staging');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function resolveBackupsDir(): string
    {
        if ($this->backupsDir !== '') {
            return $this->backupsDir;
        }
        $dir = \App\Core\Path::storage('backups/extensions');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function resolveConfigDir(): string
    {
        if ($this->configDir !== '') {
            return $this->configDir;
        }
        $dir = \App\Core\Path::storage('framework/extensions/config');
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        return $dir;
    }

    public function resolveManifestDirectory(string $extractedPath): string
    {
        if (file_exists($extractedPath . DIRECTORY_SEPARATOR . 'extension.json')) {
            return $extractedPath;
        }

        $items = scandir($extractedPath) ?: [];
        $directories = [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $extractedPath . DIRECTORY_SEPARATOR . $item;
            if (is_dir($full)) {
                $directories[] = $full;
            }
        }

        if (count($directories) === 1 && file_exists($directories[0] . DIRECTORY_SEPARATOR . 'extension.json')) {
            return $directories[0];
        }

        return $extractedPath;
    }

    public function computeDirectoryHash(string $dir, string $algo): string
    {
        $hashes = [];
        $realDir = realpath($dir) ?: $dir;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($realDir) + 1);
                $hashes[$relativePath] = hash_file($algo, $filePath);
            }
        }

        ksort($hashes);
        return hash($algo, serialize($hashes));
    }

    public function recursiveCopy(string $source, string $dest): void
    {
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }

        $realSource = realpath($source) ?: $source;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $subPath = substr($item->getRealPath(), strlen($realSource) + 1);
            $target = $dest . DIRECTORY_SEPARATOR . $subPath;
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    mkdir($target, 0755, true);
                }
            } else {
                copy($item->getRealPath(), $target);
            }
        }
    }

    public function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }

    public function backupExisting(string $extensionId, string $targetDir): ?string
    {
        if (!is_dir($targetDir)) {
            return null;
        }

        $backupBase = $this->resolveBackupsDir();
        $timestamp = date('Ymd_His');
        $backupPath = $backupBase . DIRECTORY_SEPARATOR . $extensionId . '_' . $timestamp . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $realTargetDir = realpath($targetDir) ?: $targetDir;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($targetDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($realTargetDir) + 1);
                $zip->addFile($filePath, $relativePath);
            }
        }

        $zip->close();
        return $backupPath;
    }

    public function rollback(string $extensionId, string $backupPath, string $targetDir): bool
    {
        if (!is_file($backupPath)) {
            return false;
        }

        $validator = $this->zipValidator ?? new ExtensionZipValidator();
        if (!$validator->validateZipArchive($backupPath)['valid']) {
            return false;
        }

        if (is_dir($targetDir)) {
            $this->recursiveDelete($targetDir);
        }

        if (!$validator->extractValidatedArchive($backupPath, $targetDir)) {
            return false;
        }

        ExtensionAutoloader::getInstance()->clearCache();
        return true;
    }

    public function uninstall(string $extensionId, bool $purgeData = false): bool
    {
        $targetDir = $this->resolveInstalledExtensionDirectory($extensionId);
        if (is_dir($targetDir)) {
            $this->recursiveDelete($targetDir);
        }

        if ($purgeData) {
            $configFile = $this->resolveConfigDir() . DIRECTORY_SEPARATOR . $extensionId . '.enc';
            if (file_exists($configFile)) {
                @unlink($configFile);
            }
        }

        ExtensionAutoloader::getInstance()->clearCache();
        return true;
    }

    private function resolveInstalledExtensionDirectory(string $extensionId): string
    {
        $installRoot = $this->resolvePluginsDir();
        $directPath = $installRoot . DIRECTORY_SEPARATOR . $extensionId;
        if (is_dir($directPath)) {
            return $directPath;
        }

        $entries = scandir($installRoot) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $candidate = $installRoot . DIRECTORY_SEPARATOR . $entry;
            $manifestPath = $candidate . DIRECTORY_SEPARATOR . 'extension.json';
            if (!is_dir($candidate) || !is_file($manifestPath)) {
                continue;
            }

            $manifest = json_decode((string)file_get_contents($manifestPath), true);
            if (is_array($manifest) && ($manifest['id'] ?? null) === $extensionId) {
                return $candidate;
            }
        }

        return $directPath;
    }
}
