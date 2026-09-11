<?php

declare(strict_types=1);

namespace App\View;

final class AssetManifest
{
    private ?array $manifest = null;

    private readonly string $manifestPath;

    public function __construct(?string $manifestPath = null)
    {
        $this->manifestPath = $manifestPath ?? \App\Core\Path::assetManifest();
    }

    public function url(string $path): string
    {
        $normalized = $this->normalize($path);
        $entry = $this->assets()[$normalized] ?? null;
        $resolved = is_array($entry) && isset($entry['file']) ? (string)$entry['file'] : $normalized;
        return site_url('assets/' . ltrim($resolved, '/'));
    }

    public function integrity(string $path): string
    {
        $entry = $this->assets()[$this->normalize($path)] ?? null;
        return is_array($entry) ? (string)($entry['integrity'] ?? '') : '';
    }

    public function assets(): array
    {
        if ($this->manifest !== null) {
            return $this->manifest;
        }

        if (!is_file($this->manifestPath)) {
            return $this->manifest = [];
        }

        $decoded = json_decode((string)file_get_contents($this->manifestPath), true, 512, JSON_THROW_ON_ERROR);
        return $this->manifest = is_array($decoded['assets'] ?? null) ? $decoded['assets'] : [];
    }

    private function normalize(string $path): string
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($normalized, 'assets/')) {
            $normalized = substr($normalized, 7);
        }
        return $normalized;
    }
}
