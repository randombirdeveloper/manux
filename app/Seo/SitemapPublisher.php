<?php

declare(strict_types=1);

namespace App\Seo;

final class SitemapPublisher
{
    private string $baseStorageDir;

    public function __construct(?string $baseStorageDir = null)
    {
        $this->baseStorageDir = $baseStorageDir ?? \App\Core\Path::storage('seo/sitemaps');
    }

    public function publish(int $tenantId, string $filename, string $content): void
    {
        $dir = $this->getDirectory($tenantId);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $cleanFilename = basename($filename);
        $finalPath = $dir . '/' . $cleanFilename;
        $tempPath = $dir . '/' . $cleanFilename . '.' . bin2hex(random_bytes(6)) . '.tmp';

        file_put_contents($tempPath, $content, LOCK_EX);
        rename($tempPath, $finalPath);
    }

    public function get(int $tenantId, string $filename = 'sitemap.xml'): ?string
    {
        $path = $this->getFilePath($tenantId, $filename);
        if (!file_exists($path)) {
            return null;
        }

        $content = file_get_contents($path);
        return $content !== false ? $content : null;
    }

    public function exists(int $tenantId, string $filename = 'sitemap.xml'): bool
    {
        return file_exists($this->getFilePath($tenantId, $filename));
    }

    public function getDirectory(int $tenantId): string
    {
        return $this->baseStorageDir . '/' . $tenantId;
    }

    public function getFilePath(int $tenantId, string $filename = 'sitemap.xml'): string
    {
        return $this->getDirectory($tenantId) . '/' . basename($filename);
    }
}
