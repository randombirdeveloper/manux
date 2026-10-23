<?php

declare(strict_types=1);

namespace App\Security;

use InvalidArgumentException;

class PathSanitizer
{
    public static function sanitizePath(string $path, ?string $baseDir = null): string
    {

        $path = str_replace("\0", '', $path);

        if (preg_match('/^(?:php|phar|data|expect|zip|glob|compress\.zlib|compress\.bzip2|http|https|ftp|file):\/\//i', $path)) {
            throw new InvalidArgumentException("Remote file inclusion or stream wrapper attempt detected: {$path}");
        }

        $path = str_replace('\\', '/', $path);

        if (str_contains($path, '../') || str_ends_with($path, '/..') || str_contains($path, '..')) {

            $parts = explode('/', $path);
            $safeParts = [];
            foreach ($parts as $part) {
                if ($part === '' || $part === '.' || $part === '..') {
                    continue;
                }
                $cleanedPart = (string)preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $part);
                $cleanedPart = trim($cleanedPart, '.');
                if ($cleanedPart === '') {
                    continue;
                }
                $safeParts[] = $cleanedPart;
            }
            $path = implode('/', $safeParts);
        }

        if ($baseDir !== null) {
            $baseDir = rtrim(str_replace('\\', '/', $baseDir), '/');
            $fullPath = $baseDir . '/' . ltrim($path, '/');

            $realBase = realpath($baseDir);
            $realPath = realpath($fullPath);

            if ($realBase !== false) {
                $realBasePrefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                if ($realPath !== false) {
                    if ($realPath !== $realBase && !str_starts_with($realPath, $realBasePrefix)) {
                        throw new InvalidArgumentException("Path traversal attempt detected: {$path}");
                    }
                } else {
                    $parentReal = realpath(dirname($fullPath));
                    if ($parentReal !== false && $parentReal !== $realBase && !str_starts_with($parentReal . DIRECTORY_SEPARATOR, $realBasePrefix)) {
                        throw new InvalidArgumentException("Path traversal attempt detected: {$path}");
                    }
                }
            }
        }

        return $path;
    }

    public static function sanitizeFilename(string $filename): string
    {
        $filename = str_replace("\0", '', $filename);
        $filename = basename($filename);

        $clean = (string)preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        return ltrim($clean, '.');
    }
}
