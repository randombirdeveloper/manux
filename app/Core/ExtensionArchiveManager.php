<?php

declare(strict_types=1);

namespace App\Core;

use App\Security\PathSanitizer;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use ZipArchive;

final class ExtensionArchiveManager
{
    private const DISALLOWED_EXTENSIONS = ['phar', 'sh', 'bat', 'exe', 'cmd', 'so', 'dll'];

    public function exportDirectoryToZip(string $sourceDirectory, string $outputZipPath): string
    {
        $realSource = realpath($sourceDirectory);
        if ($realSource === false || !is_dir($realSource)) {
            throw new InvalidArgumentException('Extension source directory does not exist.');
        }

        $manifestPath = $realSource . '/extension.json';
        if (!is_file($manifestPath)) {
            throw new InvalidArgumentException('Extension directory must contain an extension.json manifest.');
        }

        $manifest = $this->validateManifestFile($manifestPath);
        $parentDir = dirname($outputZipPath);
        if (!is_dir($parentDir) && !mkdir($parentDir, 0775, true) && !is_dir($parentDir)) {
            throw new RuntimeException('Unable to create output directory for archive.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outputZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to open output ZIP archive for writing.');
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($realSource, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $prefixLen = strlen($realSource) + 1;
        foreach ($iterator as $item) {
            if (!$item instanceof SplFileInfo) {
                continue;
            }
            $fullPath = $item->getRealPath();
            if ($fullPath === false) {
                continue;
            }
            $relativePath = str_replace('\\', '/', substr($fullPath, $prefixLen));
            if ($relativePath === '' || str_starts_with($relativePath, '.git')) {
                continue;
            }
            if ($item->isDir()) {
                $zip->addEmptyDir($relativePath);
            } elseif ($item->isFile()) {
                $zip->addFile($fullPath, $relativePath);
            }
        }

        $zip->setArchiveComment(json_encode([
            'id' => $manifest['id'] ?? ($manifest['slug'] ?? ($manifest['name'] ?? 'extension')),
            'type' => $manifest['type'] ?? 'theme',
            'version' => $manifest['version'] ?? '1.0.0',
        ], JSON_UNESCAPED_UNICODE) ?: '');
        $zip->close();

        return $outputZipPath;
    }

    public function installFromZip(string $zipFilePath, string $targetBaseDirectory, bool $allowPhpFiles = false): array
    {
        if (!is_file($zipFilePath)) {
            throw new InvalidArgumentException('Extension archive file does not exist.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipFilePath) !== true) {
            throw new InvalidArgumentException('Unable to open extension ZIP archive.');
        }

        try {
            $manifestContent = $zip->getFromName('extension.json');
            if (!is_string($manifestContent) || trim($manifestContent) === '') {
                throw new InvalidArgumentException('Archive is missing root extension.json manifest.');
            }

            $manifest = $this->decodeAndValidateManifest($manifestContent);
            $rawSlug = (string)($manifest['slug'] ?? ($manifest['id'] ?? ($manifest['name'] ?? '')));
            if (($manifest['type'] ?? 'theme') === 'theme' && str_starts_with($rawSlug, 'theme_')) {
                $rawSlug = substr($rawSlug, 6);
            }
            $safeSlug = PathSanitizer::sanitizeFilename($rawSlug);
            if ($safeSlug === '') {
                throw new InvalidArgumentException('Extension manifest has an invalid slug or identifier.');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = (string)$zip->getNameIndex($i);
                $this->assertSafeArchiveEntry($entryName, $allowPhpFiles);
            }

            if (!is_dir($targetBaseDirectory) && !mkdir($targetBaseDirectory, 0775, true) && !is_dir($targetBaseDirectory)) {
                throw new RuntimeException('Unable to create target base directory.');
            }

            $installDir = rtrim($targetBaseDirectory, '/\\') . '/' . $safeSlug;
            if (!is_dir($installDir) && !mkdir($installDir, 0775, true) && !is_dir($installDir)) {
                throw new RuntimeException('Unable to create extension installation directory.');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = (string)$zip->getNameIndex($i);
                $normalized = ltrim(str_replace('\\', '/', $entryName), '/');
                if ($normalized === '' || str_ends_with($normalized, '/')) {
                    $dirPath = $installDir . '/' . rtrim($normalized, '/');
                    if ($normalized !== '' && !is_dir($dirPath)) {
                        mkdir($dirPath, 0775, true);
                    }
                    continue;
                }

                $destPath = $installDir . '/' . $normalized;
                $destDir = dirname($destPath);
                if (!is_dir($destDir)) {
                    mkdir($destDir, 0775, true);
                }

                $contents = $zip->getFromIndex($i);
                if (is_string($contents)) {
                    file_put_contents($destPath, $contents);
                }
            }

            return [
                'slug' => $safeSlug,
                'path' => $installDir,
                'manifest' => $manifest,
            ];
        } finally {
            $zip->close();
        }
    }

    public function validateManifestFile(string $manifestPath): array
    {
        $raw = is_file($manifestPath) ? file_get_contents($manifestPath) : false;
        if (!is_string($raw) || trim($raw) === '') {
            throw new InvalidArgumentException('Cannot read extension.json manifest.');
        }
        return $this->decodeAndValidateManifest($raw);
    }

    private function decodeAndValidateManifest(string $rawJson): array
    {
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException('extension.json is not valid JSON.');
        }
        $identifier = (string)($decoded['slug'] ?? ($decoded['id'] ?? ($decoded['name'] ?? '')));
        if (trim($identifier) === '') {
            throw new InvalidArgumentException('extension.json must define slug, id, or name.');
        }
        return $decoded;
    }

    private function assertSafeArchiveEntry(string $entryName, bool $allowPhpFiles): void
    {
        $normalized = str_replace('\\', '/', $entryName);
        if (
            str_contains($normalized, '../')
            || str_contains($normalized, '..\\')
            || str_starts_with($normalized, '/')
            || str_contains($normalized, "\0")
        ) {
            throw new InvalidArgumentException("Unsafe archive path detected: {$entryName}");
        }

        if (str_ends_with($normalized, '/')) {
            return;
        }

        $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (in_array($ext, self::DISALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException("Disallowed file extension in archive: .{$ext}");
        }

        if (!$allowPhpFiles && in_array($ext, ['php', 'phtml', 'php8'], true)) {
            throw new InvalidArgumentException('PHP files are not allowed in theme archives.');
        }
    }

    public function cleanupDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->cleanupDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
