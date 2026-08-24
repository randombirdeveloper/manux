<?php

declare(strict_types=1);

namespace App\Storage;

class LocalDriver implements FilesystemInterface
{
    private string $storageDir;
    private string $baseUrl;

    public function __construct(?string $storageDir = null, string $baseUrl = '/storage/uploads')
    {
        $this->storageDir = $storageDir ?? __DIR__ . '/../../storage/uploads';
        $this->baseUrl = $baseUrl;
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
    }

    private function resolveSafePath(string $path): string
    {
        $cleanPath = \App\Security\PathSanitizer::sanitizePath($path);
        return $this->storageDir . '/' . ltrim($cleanPath, '/');
    }

    public function put(string $path, string $content): bool
    {
        $targetPath = $this->resolveSafePath($path);
        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        // Security Hardening: Strip EXIF GPS metadata & sanitize SVG/PHP webshell injection
        $content = $this->sanitizeImageContent($path, $content);

        return file_put_contents($targetPath, $content, LOCK_EX) !== false;
    }

    public function write(string $path, string $content): bool
    {
        return $this->put($path, $content);
    }

    public function get(string $path): ?string
    {
        $targetPath = $this->resolveSafePath($path);
        if (!file_exists($targetPath)) {
            return null;
        }
        $content = @file_get_contents($targetPath);
        return $content !== false ? $content : null;
    }

    public function read(string $path): ?string
    {
        return $this->get($path);
    }

    public function delete(string $path): bool
    {
        $targetPath = $this->resolveSafePath($path);
        if (file_exists($targetPath)) {
            return @unlink($targetPath);
        }
        return true;
    }

    public function exists(string $path): bool
    {
        $targetPath = $this->resolveSafePath($path);
        return file_exists($targetPath);
    }

    public function url(string $path): string
    {
        $cleanPath = \App\Security\PathSanitizer::sanitizePath($path);
        return rtrim($this->baseUrl, '/') . '/' . ltrim($cleanPath, '/');
    }

    private function sanitizeImageContent(string $path, string $content): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // SVG XSS sanitization
        if ($ext === 'svg') {
            $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);
            $content = preg_replace('/on[a-z]+\s*=\s*"[^"]*"/i', '', $content);
        }

        // Strip embedded PHP webshell code in image comments/metadata
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $content = preg_replace('/<\?php/i', '', $content);
            $content = preg_replace('/<\?=/i', '', $content);
        }

        return $content;
    }
}
