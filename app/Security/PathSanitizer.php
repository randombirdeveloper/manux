<?php

declare(strict_types=1);

namespace App\Security;

use InvalidArgumentException;

class PathSanitizer
{
    /**
     * Sanitize a relative or absolute path to prevent Directory Traversal / LFI attacks.
     * Ensures the resolved path resides within the target base directory.
     */
    public static function sanitizePath(string $path, ?string $baseDir = null): string
    {
        // Strip null bytes
        $path = str_replace("\0", '', $path);

        // Detect and reject stream wrappers and RFI URL schemes
        if (preg_match('/^(?:php|phar|data|expect|zip|glob|compress\.zlib|compress\.bzip2|http|https|ftp|file):\/\//i', $path)) {
            throw new InvalidArgumentException("Remote file inclusion or stream wrapper attempt detected: {$path}");
        }

        // Normalize path separators
        $path = str_replace('\\', '/', $path);

        // Disallow dangerous traversal sequences
        if (str_contains($path, '../') || str_contains($path, '..\\') || $path === '..') {
            // Strip out relative directory traversal elements
            $parts = explode('/', $path);
            $safeParts = [];
            foreach ($parts as $part) {
                if ($part === '' || $part === '.' || $part === '..') {
                    continue;
                }
                $safeParts[] = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $part);
            }
            $path = implode('/', $safeParts);
        }

        if ($baseDir !== null) {
            $baseDir = rtrim(str_replace('\\', '/', $baseDir), '/');
            $fullPath = $baseDir . '/' . ltrim($path, '/');

            // If file/directory exists, check realpath prefix
            $realBase = realpath($baseDir);
            $realPath = realpath($fullPath);

            if ($realBase !== false && $realPath !== false) {
                if (!str_starts_with($realPath, $realBase)) {
                    throw new InvalidArgumentException("Path traversal attempt detected: {$path}");
                }
            }
        }

        return $path;
    }

    /**
     * Clean a filename by removing path separators and dangerous characters.
     */
    public static function sanitizeFilename(string $filename): string
    {
        $filename = str_replace("\0", '', $filename);
        $filename = basename($filename);
        // Replace non-alphanumeric (except dots, underscores, dashes) with underscores
        $clean = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        return ltrim($clean, '.');
    }
}
