<?php

declare(strict_types=1);

namespace App\Storage;

class LocalDriver implements FilesystemInterface
{
    private string $storageDir;
    private string $baseUrl;

    public function __construct(?string $storageDir = null, string $baseUrl = '/storage/uploads')
    {
        $this->storageDir = $storageDir ?? \App\Core\Path::storage('uploads');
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
        if (is_file($targetPath)) {
            try {
                return unlink($targetPath);
            } catch (\Throwable $e) {
                error_log((string)__('errors.internal_error') . ': ' . $targetPath . ' - ' . $e->getMessage());
                return false;
            }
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

    public function temporaryUrl(string $path, int $expiresInSeconds = 3600): string
    {
        $cleanPath = \App\Security\PathSanitizer::sanitizePath($path);
        $expires = time() + $expiresInSeconds;
        $signingKey = \App\Security\Encryption::deriveKey('storage:signed-url:v1');
        $signature = hash_hmac('sha256', "{$cleanPath}:{$expires}", $signingKey);
        return $this->url($path) . "?expires={$expires}&signature={$signature}";
    }

    public function verifyTemporaryUrl(string $path, int $expires, string $signature): bool
    {
        if (time() > $expires) {
            return false;
        }

        $cleanPath = \App\Security\PathSanitizer::sanitizePath($path);
        $signingKey = \App\Security\Encryption::deriveKey('storage:signed-url:v1');
        $expected = hash_hmac('sha256', "{$cleanPath}:{$expires}", $signingKey);
        return hash_equals($expected, $signature);
    }

    private function sanitizeImageContent(string $path, string $content): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($ext === 'svg') {
            $content = (string)preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);
            $content = (string)preg_replace('/on[a-z]+\s*=\s*"[^"]*"/i', '', $content);
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $content = (string)preg_replace('/<\?php/i', '', $content);
            $content = (string)preg_replace('/<\?=/i', '', $content);
        }

        return $content;
    }
}
